<?php

declare(strict_types=1);

namespace MohamedSamy902\AdvancedFileUpload\Console\Commands;

use Illuminate\Console\Command;
use MohamedSamy902\AdvancedFileUpload\Models\UploadSession;

class PruneExpiredSessions extends Command
{
    protected $signature = 'file-upload:prune-sessions';
    protected $description = 'Prune expired upload sessions and their associated temporary chunks.';

    public function handle(): int
    {
        $expiredSessions = UploadSession::where('expires_at', '<', now())
            ->whereIn('status', ['pending', 'failed'])
            ->get();

        $count = $expiredSessions->count();

        if ($count === 0) {
            $this->info("No expired upload sessions found.");
            return self::SUCCESS;
        }

        $this->info("Cleaning up {$count} expired sessions...");

        $deleted = 0;
        foreach ($expiredSessions as $session) {
            // Delete temporary chunks directory
            $dir = sys_get_temp_dir() . '/chunks_' . $session->session_id;
            
            if (\Illuminate\Support\Facades\File::isDirectory($dir)) {
                \Illuminate\Support\Facades\File::deleteDirectory($dir);
            }

            // Delete the session record
            $session->delete();
            $deleted++;
        }

        $this->info("Successfully cleaned up {$deleted} expired sessions.");
        return self::SUCCESS;
    }
}
