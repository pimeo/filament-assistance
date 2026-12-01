<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Pimeo\FilamentAssistance\Enums\SupportAttachmentKind;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportAttachment;
use Pimeo\FilamentAssistance\Models\SupportMessage;
use Pimeo\FilamentAssistance\Models\SupportTicket;

class SupportTicketCreator
{
    public function __construct(
        private readonly AutoAssignAgent $autoAssign,
        private readonly SupportNotifier $notifier,
    ) {}

    /**
     * @param  array{
     *     title: string,
     *     description?: string|null,
     *     page_url?: string|null,
     *     user_agent?: string|null,
     *     app_version?: string|null,
     *     attachment?: UploadedFile|null,
     *     attachment_kind?: SupportAttachmentKind|null,
     * }  $data
     */
    public function create(Authenticatable $creator, array $data): SupportTicket
    {
        $attachment = $data['attachment'] ?? null;
        if ($attachment instanceof UploadedFile) {
            $this->assertAcceptable($attachment);
        }

        $ticket = DB::transaction(function () use ($creator, $data, $attachment): SupportTicket {
            $ticket = SupportTicket::query()->create([
                'created_by' => $creator->getAuthIdentifier(),
                'assignee_id' => $this->autoAssign->soleAgentId(),
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'status' => SupportTicketStatus::Open,
                'page_url' => isset($data['page_url']) ? mb_substr((string) $data['page_url'], 0, 2048) : null,
                'user_agent' => $data['user_agent'] ?? null,
                'app_version' => $data['app_version'] ?? (string) config('filament-assistance.app_version'),
            ]);

            $message = SupportMessage::query()->create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $creator->getAuthIdentifier(),
                'body' => filled($data['description'] ?? null) ? (string) $data['description'] : $data['title'],
                'is_internal' => false,
            ]);

            if ($attachment instanceof UploadedFile) {
                $this->storeAttachment($message, $attachment, $data['attachment_kind'] ?? SupportAttachmentKind::Upload);
            }

            return $ticket->fresh(['messages.attachments', 'creator', 'assignee']) ?? $ticket;
        });

        $this->notifier->ticketCreated($ticket);

        return $ticket;
    }

    public function addReply(
        SupportTicket $ticket,
        Authenticatable $author,
        string $body,
        bool $isInternal = false,
        ?UploadedFile $attachment = null,
        SupportAttachmentKind $kind = SupportAttachmentKind::Upload,
    ): SupportMessage {
        if ($isInternal && ! FilamentAssistance::access()->isAgent($author)) {
            throw new InvalidArgumentException('Only support agents can write internal notes.');
        }

        if ($attachment instanceof UploadedFile) {
            $this->assertAcceptable($attachment);
        }

        $message = DB::transaction(function () use ($ticket, $author, $body, $isInternal, $attachment, $kind): SupportMessage {
            $message = SupportMessage::query()->create([
                'support_ticket_id' => $ticket->id,
                'user_id' => $author->getAuthIdentifier(),
                'body' => $body,
                'is_internal' => $isInternal,
            ]);

            if ($attachment instanceof UploadedFile) {
                $this->storeAttachment($message, $attachment, $kind);
            }

            $ticket->touch();

            return $message->fresh(['attachments']) ?? $message;
        });

        $this->notifier->messageCreated($message, $author);

        return $message;
    }

    private function storeAttachment(SupportMessage $message, UploadedFile $file, SupportAttachmentKind $kind): SupportAttachment
    {
        $disk = FilamentAssistance::attachmentsDisk();
        $directory = trim((string) config('filament-assistance.attachments.directory', 'support'), '/');
        $path = $file->store($directory.'/'.$message->support_ticket_id, $disk);

        if ($path === false) {
            throw new \RuntimeException('Unable to store support attachment.');
        }

        return SupportAttachment::query()->create([
            'support_message_id' => $message->id,
            'disk' => $disk,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => $this->detectedMime($file),
            'size_bytes' => $file->getSize() ?: 0,
            'kind' => $kind,
            'recorded_at' => $kind->isRecording() ? now() : null,
        ]);
    }

    private function assertAcceptable(UploadedFile $file): void
    {
        if (($file->getSize() ?: 0) > FilamentAssistance::maxUploadKb() * 1024) {
            throw new InvalidArgumentException(__('filament-assistance::assistance.errors.file_too_large', [
                'max' => (int) round(FilamentAssistance::maxUploadKb() / 1024),
            ]));
        }

        $accepted = (array) config('filament-assistance.attachments.accepted_mimes', []);
        if ($accepted !== [] && ! in_array($this->detectedMime($file), $accepted, true)) {
            throw new InvalidArgumentException(__('filament-assistance::assistance.errors.file_type'));
        }
    }

    /** Server-side detection; the client-provided type is never trusted. */
    private function detectedMime(UploadedFile $file): string
    {
        return strtolower(trim(explode(';', (string) ($file->getMimeType() ?: 'application/octet-stream'))[0]));
    }
}
