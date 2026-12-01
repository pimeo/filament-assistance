<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Enums;

enum SupportAttachmentKind: string
{
    case RecordingVideo = 'recording_video';
    case RecordingAudio = 'recording_audio';
    case Upload = 'upload';

    public function isRecording(): bool
    {
        return $this !== self::Upload;
    }
}
