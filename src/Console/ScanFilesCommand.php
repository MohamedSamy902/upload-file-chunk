<?php

declare(strict_types=1);

namespace MohamedSamy902\AdvancedFileUpload\Console;

use Illuminate\Console\Command;
use MohamedSamy902\AdvancedFileUpload\Contracts\FileRepositoryInterface;
use MohamedSamy902\AdvancedFileUpload\Repositories\DiskFileRepository;

class ScanFilesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'file-upload:scan';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scans files on disk to find orphans and duplicates, caching the results for the UI.';

    /**
     * Execute the console command.
     */
    public function handle(FileRepositoryInterface $repository)
    {
        if (!($repository instanceof DiskFileRepository) && !($repository instanceof \MohamedSamy902\AdvancedFileUpload\Repositories\MultiSourceFileRepository)) {
            $this->warn('This command is only useful when using Disk or Multi-Source repositories.');
            return;
        }

        $this->info('Starting background file scan...');
        
        // Clearing cache to force the repository to recompute
        app('cache')->forget('file-upload:orphans');
        app('cache')->forget('file-upload:duplicates');

        // Triggering the methods will automatically compute and cache
        $this->info('Scanning for orphans (this might take a while)...');
        $orphans = $repository->getOrphanedFiles(1); // 1 per page just to trigger cache

        $this->info('Scanning for duplicates (grouping by size first)...');
        $duplicates = $repository->getDuplicateFiles();

        $this->info('Scan complete! The UI cache has been updated.');
    }
}
