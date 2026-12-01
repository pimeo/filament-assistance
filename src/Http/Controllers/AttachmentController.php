<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Pimeo\FilamentAssistance\FilamentAssistance;
use Pimeo\FilamentAssistance\Models\SupportAttachment;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

class AttachmentController extends Controller
{
    public function show(Request $request, SupportAttachment $attachment): Response
    {
        $this->authorizeAttachment($request, $attachment);

        // Only well-known media types are rendered inline; everything else downloads.
        return $this->stream($attachment, asDownload: ! $attachment->isInlineSafe());
    }

    public function download(Request $request, SupportAttachment $attachment): Response
    {
        $this->authorizeAttachment($request, $attachment);

        return $this->stream($attachment, asDownload: true);
    }

    private function authorizeAttachment(Request $request, SupportAttachment $attachment): void
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $attachment->loadMissing('message.ticket');
        $message = $attachment->message;
        abort_unless($message !== null && $message->ticket !== null, 404);

        if ($message->is_internal && ! FilamentAssistance::access()->isAgent($user)) {
            abort(403);
        }

        Gate::forUser($user)->authorize('view', $message->ticket);
    }

    private function stream(SupportAttachment $attachment, bool $asDownload): Response
    {
        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        $mime = $attachment->isInlineSafe() ? $attachment->baseMime() : 'application/octet-stream';
        $fallbackName = preg_replace('/[^\x20-\x7E]|[\/\\\\%"]/', '_', $attachment->original_name) ?: 'attachment';

        return $disk->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $mime,
            'Content-Disposition' => HeaderUtils::makeDisposition(
                $asDownload ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
                $attachment->original_name,
                $fallbackName,
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=0, no-store',
        ]);
    }
}
