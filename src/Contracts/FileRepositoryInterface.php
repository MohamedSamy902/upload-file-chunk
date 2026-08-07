<?php

declare(strict_types=1);

namespace MohamedSamy902\AdvancedFileUpload\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;

interface FileRepositoryInterface
{
    /**
     * Get a paginated list of all files.
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function paginate(int $perPage = 20): LengthAwarePaginator;

    /**
     * Get a paginated list of files based on filters.
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getFilteredFiles(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    /**
     * Delete a file from the repository.
     *
     * @param string $path
     * @param bool $force If true, permanently deletes the file. Otherwise moves it to trash.
     * @return bool
     */
    public function delete(string $path, bool $force = false): bool;

    /**
     * Restore a previously deleted file (from trash).
     *
     * @param string $path
     * @return bool
     */
    public function restore(string $path): bool;

    /**
     * Get a paginated list of files that are on disk but not used in the database.
     *
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getOrphanedFiles(int $perPage = 20): LengthAwarePaginator;

    /**
     * Get duplicate files grouped by their content hash.
     *
     * @return array
     */
    public function getDuplicateFiles(): array;

    /**
     * Get repository statistics for the dashboard.
     *
     * @param array $filters
     * @return array
     */
    public function getStats(array $filters = []): array;
}
