<?php

declare(strict_types=1);

namespace MohamedSamy902\AdvancedFileUpload\Repositories;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use MohamedSamy902\AdvancedFileUpload\Contracts\FileRepositoryInterface;
use MohamedSamy902\AdvancedFileUpload\DTOs\FileDto;
use MohamedSamy902\AdvancedFileUpload\Services\FileUsageScanner;
use Symfony\Component\Finder\SplFileInfo;

class DiskFileRepository implements FileRepositoryInterface
{
    public function __construct(protected FileUsageScanner $scanner)
    {
    }

    /**
     * @return \Illuminate\Filesystem\FilesystemAdapter
     */
    protected function getDisk()
    {
        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk(config('file-upload.storage.disk', 'public'));
        return $disk;
    }

    protected function getBasePath(): string
    {
        return config('file-upload.storage.path', 'uploads');
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return $this->getFilteredFiles([], $perPage);
    }

    public function getFilteredFiles(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $disk = $this->getDisk();
        $files = $disk->allFiles($this->getBasePath());
        
        // Filter out .trash
        $files = array_filter($files, fn($path) => !str_contains($path, '.trash/'));

        $currentPage = (int) request()->input('page', 1);
        $offset = ($currentPage - 1) * $perPage;
        
        $items = array_slice($files, $offset, $perPage);
        $dtos = array_map(fn($path) => $this->toDto($path, true), $items);

        return new LengthAwarePaginator(
            $dtos,
            count($files),
            $perPage,
            $currentPage,
            ['path' => request()->url()]
        );
    }

    public function delete(string $path, bool $force = false): bool
    {
        $disk = $this->getDisk();
        if (!$disk->exists($path)) {
            return false;
        }

        if ($force) {
            $deleted = $disk->delete($path);
            if ($deleted) {
                event(new \MohamedSamy902\AdvancedFileUpload\Events\FileDeletedEvent($path, true));
            }
            return $deleted;
        }

        // Soft delete -> move to trash
        $trashPath = $this->getBasePath() . '/.trash/' . basename($path);
        
        // Ensure trash dir exists
        if (!$disk->exists(dirname($trashPath))) {
            $disk->makeDirectory(dirname($trashPath));
        }

        $moved = $disk->move($path, $trashPath);
        if ($moved) {
            event(new \MohamedSamy902\AdvancedFileUpload\Events\FileDeletedEvent($path, false));
        }
        return $moved;
    }

    public function restore(string $path): bool
    {
        // Path is the original path. We look for it in trash.
        $disk = $this->getDisk();
        $trashPath = $this->getBasePath() . '/.trash/' . basename($path);

        if (!$disk->exists($trashPath)) {
            return false;
        }

        $restored = $disk->move($trashPath, $path);
        if ($restored) {
            event(new \MohamedSamy902\AdvancedFileUpload\Events\FileRestoredEvent($path));
        }
        return $restored;
    }

    public function getOrphanedFiles(int $perPage = 20): LengthAwarePaginator
    {
        // Ideally this comes from Cache populated by an Artisan command.
        $orphanedPaths = Cache::remember('file-upload:orphans', 3600, function () {
            $usedPathsMap = [];
            foreach ($this->scanner->getAllUsedPaths() as $path) {
                $usedPathsMap[$path] = true;
            }
            
            $allFiles = $this->getDisk()->allFiles($this->getBasePath());
            
            $orphans = [];
            foreach ($allFiles as $path) {
                if (!str_contains($path, '.trash/') && !isset($usedPathsMap[$path])) {
                    $orphans[] = $path;
                }
            }

            return $orphans;
        });

        $currentPage = (int) request()->input('page', 1);
        $offset = ($currentPage - 1) * $perPage;
        
        $items = array_slice($orphanedPaths, $offset, $perPage);
        $dtos = array_map(fn($path) => $this->toDto($path, false), $items);

        return new LengthAwarePaginator(
            $dtos,
            count($orphanedPaths),
            $perPage,
            $currentPage,
            ['path' => request()->url()]
        );
    }

    public function getDuplicateFiles(): array
    {
        return Cache::remember('file-upload:duplicates', 3600, function () {
            $disk = $this->getDisk();
            $allFiles = $disk->allFiles($this->getBasePath());
            
            // 1. Group by size first (Smart Detection)
            $sizeGroups = [];
            foreach ($allFiles as $path) {
                if (str_contains($path, '.trash/')) continue;
                $size = $disk->size($path);
                $sizeGroups[$size][] = $path;
            }

            // 2. Hash only files that share the exact same size
            $duplicates = [];
            foreach ($sizeGroups as $size => $paths) {
                if (count($paths) > 1) {
                    $hashGroups = [];
                    foreach ($paths as $path) {
                        $hash = md5($disk->get($path));
                        $hashGroups[$hash][] = $path;
                    }
                    
                    foreach ($hashGroups as $hash => $hashPaths) {
                        if (count($hashPaths) > 1) {
                            $duplicates[] = array_map(fn($p) => $this->toDto($p, true), $hashPaths);
                        }
                    }
                }
            }

            return $duplicates;
        });
    }

    public function getStats(array $filters = []): array
    {
        $disk = $this->getDisk();
        $files = $disk->allFiles($this->getBasePath());
        
        $totalSize = 0;
        $images = 0;
        $videos = 0;
        $documents = 0;
        $other = 0;

        foreach ($files as $path) {
            if (str_contains($path, '.trash/')) continue;
            
            $totalSize += $disk->size($path);
            $mime = $disk->mimeType($path);

            if (str_starts_with((string)$mime, 'image/')) {
                $images++;
            } elseif (str_starts_with((string)$mime, 'video/')) {
                $videos++;
            } elseif (str_contains((string)$mime, 'pdf') || str_contains((string)$mime, 'word')) {
                $documents++;
            } else {
                $other++;
            }
        }

        // Ideally orphans count is read from Cache, otherwise we just return 0 to avoid scanning on dashboard load
        $orphansCount = count(Cache::get('file-upload:orphans', []));
        $totalFiles = count($files);

        return [
            'total_files' => $totalFiles,
            'total_size' => $totalSize,
            'used_files' => $totalFiles - $orphansCount,
            'unused_files' => $orphansCount,
            'images' => $images,
            'videos' => $videos,
            'documents' => $documents,
            'other' => $other,
        ];
    }

    protected function toDto(string $path, bool $isUsed = true): FileDto
    {
        $disk = $this->getDisk();
        return new FileDto(
            path: $path,
            name: basename($path),
            mimeType: $disk->mimeType($path) ?: 'application/octet-stream',
            size: $disk->size($path),
            lastModified: date('c', $disk->lastModified($path)),
            isUsed: $isUsed,
            url: $disk->url($path),
            disk: config('file-upload.storage.disk', 'public')
        );
    }
}
