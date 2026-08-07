<?php

declare(strict_types=1);

namespace MohamedSamy902\AdvancedFileUpload\Services;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FileUsageScanner
{
    public function __construct(protected ModelScanner $modelScanner)
    {
    }

    /**
     * Get a flattened array of all file paths used across the entire database.
     * Memory safe (uses DB::cursor).
     *
     * @return array<string>
     */
    public function getAllUsedPaths(): array
    {
        $usedPaths = [];
        $models = $this->modelScanner->getModelsWithUploads(app_path('Models'));

        foreach ($models as $class) {
            $instance = new $class;
            $uploadableFiles = $instance->uploadableFiles();

            $columns = [];
            foreach ($uploadableFiles as $key => $value) {
                if ($key === 'tables') continue;
                
                if (is_int($key) && is_string($value)) {
                    // Indexed array: ['image'] -> 'image' => ''
                    $columns[$value] = '';
                } else {
                    $columns[$key] = $value;
                }
            }
            
            if (!empty($columns)) {
                $query = $class::query();
                // Optionally include soft deleted if configured (skipped here for simplicity, can be added via config)

                foreach ($query->cursor() as $row) {
                    foreach ($columns as $column => $resolver) {
                        $value = $row->{$column};
                        if (empty($value)) {
                            continue;
                        }

                        // Resolve path
                        $path = $this->resolvePath($value, $row, $resolver);
                        if ($path) {
                            $usedPaths[] = $path;
                        }
                    }
                }
            }

            // Extract raw pivot tables defined in this model
            if (isset($uploadableFiles['tables']) && is_array($uploadableFiles['tables'])) {
                foreach ($uploadableFiles['tables'] as $table => $tableConfig) {
                    foreach ($tableConfig as $column => $resolver) {
                        foreach (DB::table($table)->cursor() as $row) {
                            $value = $row->{$column};
                            if (empty($value)) {
                                continue;
                            }
                            $path = $this->resolvePath($value, $row, $resolver);
                            if ($path) {
                                $usedPaths[] = $path;
                            }
                        }
                    }
                }
            }
        }

        return array_unique($usedPaths);
    }

    protected function resolvePath(mixed $value, mixed $row, mixed $resolver): ?string
    {
        if (is_array($value)) {
            // Handle JSON arrays later if needed, returning null for now
            return null;
        }

        if ($resolver instanceof Closure) {
            return $resolver($value, $row);
        }

        if (is_string($resolver)) {
            // Prefix
            return ltrim($resolver . $value, '/');
        }

        // Empty prefix (full path already stored)
        return ltrim((string) $value, '/');
    }
}
