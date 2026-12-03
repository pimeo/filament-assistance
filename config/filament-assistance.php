<?php

declare(strict_types=1);

use Pimeo\FilamentAssistance\Access\RoleAttributeAccess;

return [

    /*
    |--------------------------------------------------------------------------
    | User model
    |--------------------------------------------------------------------------
    |
    | Model used for ticket creators, assignees and message authors.
    | Defaults to the "users" auth provider model.
    |
    */

    'user_model' => null,

    /*
    |--------------------------------------------------------------------------
    | Access
    |--------------------------------------------------------------------------
    |
    | Class implementing Pimeo\FilamentAssistance\Contracts\AssistanceAccess.
    | It decides who may use the hub, who is a support agent (sees every
    | ticket, writes internal notes, gets assigned) and who manages FAQ /
    | release notes. Swap it for your own (Spatie permissions, policies…).
    |
    | The default implementation reads a single attribute on the user model.
    |
    */

    'access' => RoleAttributeAccess::class,

    'roles' => [
        'attribute' => 'role',
        'users' => ['staff', 'owner', 'developer'],
        'agents' => ['developer'],
        'managers' => ['owner', 'developer'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Panel
    |--------------------------------------------------------------------------
    |
    | Fallback panel id used to build ticket URLs outside a panel request
    | (mails, queued jobs, public pages). The plugin sets it automatically
    | when registered; only set it if you need to force a value.
    |
    */

    'panel' => null,

    /*
    |--------------------------------------------------------------------------
    | Attachments
    |--------------------------------------------------------------------------
    */

    'attachments' => [
        // Must be a PRIVATE disk: files are streamed through an authorized route.
        'disk' => 'local',
        'directory' => 'support',
        'max_size_kb' => 15 * 1024,
        'accepted_mimes' => [
            'image/jpeg', 'image/png', 'image/webp', 'image/gif',
            'application/pdf',
            'video/mp4', 'video/webm', 'video/quicktime',
            'audio/webm', 'audio/mpeg', 'audio/mp4', 'audio/ogg', 'audio/wav',
            'text/plain',
        ],
        'retention_days' => 365,
    ],

    'recordings' => [
        'max_seconds' => 120,
    ],

    /*
    |--------------------------------------------------------------------------
    | Ticket tags
    |--------------------------------------------------------------------------
    |
    | key => Filament color. Labels come from the translation key
    | "filament-assistance::assistance.tags.{key}" (falls back to the key).
    | Add your own keys here and their labels in published translations.
    |
    */

    'tags' => [
        'evolution' => 'info',
        'improvement' => 'success',
        'bug' => 'danger',
        'discussion' => 'gray',
        'review' => 'warning',
    ],

    /*
    |--------------------------------------------------------------------------
    | Routes
    |--------------------------------------------------------------------------
    */

    'routes' => [
        'prefix' => 'assistance',
        'middleware' => ['web', 'auth'],
        'name' => 'assistance.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Mail
    |--------------------------------------------------------------------------
    */

    'mail' => [
        'enabled' => true,
        // Set to true to push notification mails onto the queue.
        'queue' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Misc
    |--------------------------------------------------------------------------
    */

    // Captured on every ticket (deploy tag, git sha…).
    'app_version' => env('APP_VERSION', 'local'),

    // FAQ item media (images / videos) are stored on this PUBLIC disk.
    'faq_media_disk' => 'public',

];
