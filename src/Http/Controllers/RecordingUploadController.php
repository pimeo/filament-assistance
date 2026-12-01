<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Pimeo\FilamentAssistance\FilamentAssistance;

class RecordingUploadController extends Controller
{
    /**
     * Store a hub screen/mic recording in Livewire's temporary upload disk and
     * return a signed path the AssistanceHub binds as a TemporaryUploadedFile.
     *
     * Plain HTTP on purpose: $wire.upload() from the Alpine island and Livewire
     * action return values proved unreliable for large blobs.
     */
    public function store(Request $request): JsonResponse
    {
        abort_unless(FilamentAssistance::access()->canUseAssistance($request->user()), 403);

        $request->validate([
            'file' => [
                'required',
                'file',
                'max:'.FilamentAssistance::maxUploadKb(),
                'mimetypes:video/webm,audio/webm,video/mp4,audio/mp4,audio/ogg,video/ogg,video/x-matroska,application/octet-stream',
            ],
        ]);

        $file = $request->file('file');
        abort_if($file === null, 422);

        $stored = FileUploadConfiguration::storeTemporaryFile($file, FileUploadConfiguration::disk());
        // storeAs returns "livewire-tmp/hash.ext"; TemporaryUploadedFile expects the basename only.
        $signed = TemporaryUploadedFile::signPath(basename($stored));

        return response()->json(['path' => $signed]);
    }
}
