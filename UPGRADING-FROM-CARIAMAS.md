# Replacing the in-app Cariamas code with the plugin

Database: **nothing to migrate**. Table and column names are identical, enum values too
(`open|pending|closed`, `upload|recording_video|recording_audio`). The package migration skips existing tables.

## 1. Install

```json
// composer.json
"repositories": [{ "type": "path", "url": "../filament-assistance" }],
"require": { "pimeo/filament-assistance": "*" }
```

```bash
composer update pimeo/filament-assistance
php artisan vendor:publish --tag=filament-assistance-config
```

The default role mapping (`staff|owner|developer`, agents = `developer`, managers = `owner|developer`) is exactly Cariamas' current one.

## 2. StaffPanelProvider

```php
->plugin(
    FilamentAssistancePlugin::make()
        ->brandName('Cariamas')
        ->helpCenterUrl('/aide')
        ->navigationGroup(fn () => ui('staff_navigation.assistance'))
)
```

Remove the `PanelsRenderHook::BODY_END` hook that rendered `filament.assistance-hub-persist` (the plugin registers its own).

`resources/css/filament/staff-theme.css`:

```css
@source '../../../../vendor/pimeo/filament-assistance/resources/views/**/*';
```

## 3. Class mapping

| Cariamas | Plugin |
| --- | --- |
| `App\Models\SupportTicket / SupportMessage / SupportAttachment` | `Pimeo\FilamentAssistance\Models\…` (same names) |
| `App\Models\StaffFaqCategory / StaffFaqItem` | `…\Models\FaqCategory / FaqItem` |
| `App\Models\AppReleaseNote` | `…\Models\ReleaseNote` |
| `App\Enums\SupportTicketStatus / SupportAttachmentKind` | `…\Enums\…` (same names) |
| `App\Services\Support\SupportTicketCreator / SupportNotifier / UnreadSupportReplies` | `…\Services\…` (same names) |
| `App\Services\Support\AutoAssignDeveloper::soleDeveloperId()` | `…\Services\AutoAssignAgent::soleAgentId()` |
| `SupportTicket::assignDeveloper()` | `SupportTicket::assignAgent()` |
| `User::isDeveloper()` (support checks) | `FilamentAssistance::access()->isAgent($user)` |
| `route('assistance.attachments.show')` etc. | unchanged route names |
| `support:purge-attachments` | `assistance:purge-attachments` (old name kept as alias) |
| `@include('partials.assistance-unread-widget')` | `<x-filament-assistance::unread-replies class="…" />` (publish views to restyle with the site palette) |

## 4. Stays in the app

`StaffFaqKbSeeder` + `staff-faq:seed-from-kb` are Cariamas-specific (they read `docs/knowledge-base/fr` and link to `/aide`).
Keep them, just swap `StaffFaqCategory/StaffFaqItem` for the plugin's `FaqCategory/FaqItem`.

## 5. Delete

- `app/Models/{SupportTicket,SupportMessage,SupportAttachment,StaffFaqCategory,StaffFaqItem,AppReleaseNote}.php`
- `app/Enums/{SupportTicketStatus,SupportAttachmentKind}.php`
- `app/Services/Support/{AutoAssignDeveloper,SupportNotifier,SupportTicketCreator,UnreadSupportReplies}.php`
- `app/Policies/SupportTicketPolicy.php`, `app/Http/Controllers/Support*Controller.php`, `app/Mail/SupportTicket*Mail.php`
- `app/Livewire/AssistanceHub.php`, `app/Console/Commands/PurgeSupportAttachmentsCommand.php`
- `app/Filament/Resources/{SupportTickets,StaffFaqCategories,StaffFaqItems,AppReleaseNotes}/`
- views: `livewire/assistance-hub`, `filament/assistance-hub-persist`, `filament/resources/support-tickets`, `support/partials/attachment`, `mail/support-ticket-*`, `partials/assistance-unread-widget`
- `assistance/*` routes in `routes/web.php`
- `support_ticket_*` keys in `lang/*/mail.php`
- the matching factories and tests (covered by the package suite)

## Behaviour changes vs. the in-app version

- Resource URLs: `/staff/staff-faq-items` → `/staff/assistance/faq-items`, `/staff/staff-faq-categories` → `/staff/assistance/faq-categories`, `/staff/app-release-notes` → `/staff/assistance/release-notes` (namespaced to avoid clashing with the public-site `faq-categories` resource). Tickets keep `/staff/support-tickets`, so links in already-sent mails still work.
- Navigation labels: "FAQ staff" → "FAQ interne".

- Message bodies are rendered **escaped** (the hub and the ticket page used `{!! !!}` on raw user input → stored XSS).
- Attachments: MIME is detected server-side; only an allow-list of media is served inline (an uploaded `.html`/`.svg` was served inline on the app origin before). File mode now restricts accepted types.
- The recordings upload endpoint now requires `canUseAssistance` (it only required `auth` before).
- Ticket creation mode values are `text|video|audio|file` (were `texte|video|audio|fichier`; never persisted).
- Mails use Laravel markdown mail components instead of the Cariamas mail layout (publish views to restyle).
