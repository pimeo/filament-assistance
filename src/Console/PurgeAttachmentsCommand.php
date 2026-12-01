<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Console;

use Illuminate\Console\Command;
use Pimeo\FilamentAssistance\Models\SupportAttachment;

class PurgeAttachmentsCommand extends Command
{
    protected $signature = 'assistance:purge-attachments {--days= : Age in days before purge (default: config retention_days)}';

    protected $aliases = ['support:purge-attachments'];

    protected $description = 'Delete support attachments older than the retention window';

    public function handle(): int
    {
        $days = max(1, (int) ($this->option('days') ?? config('filament-assistance.attachments.retention_days', 365)));
        $cutoff = now()->subDays($days);
        $count = 0;

        SupportAttachment::query()
            ->where('created_at', '<', $cutoff)
            ->chunkById(100, function ($attachments) use (&$count): void {
                foreach ($attachments as $attachment) {
                    /** @var SupportAttachment $attachment */
                    $attachment->deleteFile();
                    $attachment->delete();
                    $count++;
                }
            });

        $this->info(trans_choice('filament-assistance::assistance.purged', $count, ['count' => $count]));

        return self::SUCCESS;
    }
}
