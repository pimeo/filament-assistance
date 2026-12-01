<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Pimeo\FilamentAssistance\Http\Controllers\AttachmentController;
use Pimeo\FilamentAssistance\Http\Controllers\RecordingUploadController;

Route::middleware(config('filament-assistance.routes.middleware', ['web', 'auth']))
    ->prefix(config('filament-assistance.routes.prefix', 'assistance'))
    ->name(config('filament-assistance.routes.name', 'assistance.'))
    ->group(function (): void {
        Route::post('recordings', [RecordingUploadController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('recordings.store');
        Route::get('attachments/{attachment}', [AttachmentController::class, 'show'])
            ->name('attachments.show');
        Route::get('attachments/{attachment}/download', [AttachmentController::class, 'download'])
            ->name('attachments.download');
    });
