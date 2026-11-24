<?php

namespace App\Console\Commands;

use App\Models\IdentityDocument;
use App\Services\IdentityDocumentStorage;
use Illuminate\Console\Command;

class MigrateIdentityDocumentsToCloud extends Command
{
    protected $signature = 'identity:cloud-migrate {--apply : Copy and verify the files} {--confirm-private-upload : Consent to uploading existing KTPs to the configured Cloudinary account}';
    protected $description = 'Inspect local KTP count, or copy to authenticated Cloudinary storage while preserving local originals';

    public function handle(IdentityDocumentStorage $storage): int
    {
        $query = IdentityDocument::where('ktp_disk', 'local');
        $this->info('Local documents: '.$query->count());
        if (! $this->option('apply')) {
            $this->line('Inspection only. No files uploaded. Review the destination, obtain consent and take a backup before --apply --confirm-private-upload.');
            return self::SUCCESS;
        }
        if (! $this->option('confirm-private-upload')) {
            $this->error('Explicit consent to transfer private identity documents is required.');
            return self::FAILURE;
        }
        $copied = 0;
        try {
            foreach ($query->lazyById() as $document) if ($storage->copyLocalToCloud($document)) $copied++;
        } catch (\Throwable) {
            $this->error('Copy stopped. Verified copies: '.$copied.'. Unverified documents still use local storage. Local originals were preserved.');
            return self::FAILURE;
        }
        $this->info('Verified cloud copies: '.$copied.'. Local originals preserved.');
        return self::SUCCESS;
    }
}
