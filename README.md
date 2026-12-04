# Filament Assistance

In-app help hub for **Filament 5** panels.

- **Floating hub** (FAB, bottom-right) on every panel page, persisted across SPA navigation
- **Support tickets** created from anywhere: text, **screen recording**, **voice recording** or file, with technical context (URL, browser, app version)
- Conversation thread, **internal notes** for agents, status (open, pending, awaiting customer, closed), assignment (auto-assigned when only one agent exists)
- **Bulk status change** from the tickets table (agents only)
- **Tags** (configurable in `filament-assistance.tags`; defaults: Évolution, Amélioration, Anomalie, Discussion, Relecture): column, filter, per-ticket action (agents and creator), bulk "Add tags"
- **Rich-text replies** (Filament RichEditor, sanitized when rendered), **quote & reply**, authors can **edit** or **delete** their own messages
- **E-mail notifications** (new ticket → agents, reply / status → creator + assignee)
- Private attachments streamed through an authorized route, with retention purge
- **Internal FAQ** (nested categories, search, media) and **release notes** ("What's new")
- "Create a FAQ entry from this ticket" action
- **Status tabs** on the tickets list, each with a counter: "All" (every ticket except closed ones), "Unread", "Open", "Pending", "Awaiting customer", "Closed"
- **Statistics** above the tickets list (scoped to the tickets the user may see): open / pending / awaiting customer counts, tickets to close (with unassigned count for agents), closure rate, new tickets over 7 days with trend and sparkline, closed tickets over 7 days with net flow, average first response and resolution times (30 days), unanswered tickets, tickets inactive for 7 days, open bugs (when the `bug` tag is configured); plus a "Tickets by tag" chart (% of tickets per tag, filterable on all / not-closed / closed tickets)
- **Unread replies** per user (creator and assignee): "Unread" tab with a counter on the tickets list, bold title + envelope icon per ticket, read again when the ticket is opened; plus a Blade component for non-Filament layouts
- FR / EN translations

## Requirements

PHP 8.3+, Laravel 13, Filament 5, Livewire 4.

## Installation

```bash
composer require pimeo/filament-assistance
php artisan filament-assistance:install   # publishes config + migrations, asks to migrate
```

Upgrading an existing install: publish the new migrations (already published ones keep their file name) and migrate.

```bash
php artisan vendor:publish --tag=filament-assistance-migrations
php artisan migrate
```

Local development (path repository):

```json
"repositories": [{ "type": "path", "url": "../filament-assistance" }]
```

Register the plugin in your panel provider:

```php
use Pimeo\FilamentAssistance\FilamentAssistancePlugin;

$panel->plugin(
    FilamentAssistancePlugin::make()
        ->brandName('Acme')                      // "Aide Acme" in the hub header
        ->helpCenterUrl('/docs')                 // null hides the documentation tile
        ->navigationGroup('Assistance')
        ->faq()                                  // ->faq(false) to disable FAQ (screen + resources)
        ->releaseNotes()                         // ->releaseNotes(false)
        ->recordings()                           // ->recordings(false) keeps only text/file modes
        ->floatingHub()                          // ->floatingHub(false) keeps only the resources
        ->ticketStats()                          // ->ticketStats(false) hides the stats above the tickets list
);
```

### Tailwind

The hub uses Tailwind utilities that are not in Filament's precompiled CSS.
Your panel needs a [custom theme](https://filamentphp.com/docs/styling/overview#creating-a-custom-theme); add the plugin views as a source:

```css
@source '../../../../vendor/pimeo/filament-assistance/resources/views/**/*';
```

### Schedule the attachments purge

```php
Schedule::command('assistance:purge-attachments')->daily(); // retention: config attachments.retention_days
```

## Who can do what

Everything goes through one contract, `Pimeo\FilamentAssistance\Contracts\AssistanceAccess`:

| Method | Meaning |
| --- | --- |
| `canUseAssistance($user)` | sees the hub, creates tickets, follows **own** tickets |
| `isAgent($user)` | sees **all** tickets, internal notes, status / assignment, receives new-ticket mails |
| `canManageContent($user)` | manages FAQ and release notes |
| `agentsQuery()` | query of every agent (auto-assign, mails, assignee select) |

The default `RoleAttributeAccess` reads one attribute on the user model:

```php
// config/filament-assistance.php
'roles' => [
    'attribute' => 'role',
    'users' => ['staff', 'owner', 'developer'],
    'agents' => ['developer'],
    'managers' => ['owner', 'developer'],
],
```

Using Spatie permissions or anything else? Implement the contract and set `'access' => App\Support\MyAssistanceAccess::class`.

The `SupportTicket` policy (`view`, `reply`, `updateStatus`, `assign`, `writeInternalNote`) is registered by the package and delegates to the contract.

## Configuration highlights

| Key | Default | |
| --- | --- | --- |
| `user_model` | auth provider model | creators / authors / assignees |
| `attachments.disk` | `local` | **must be private** |
| `attachments.max_size_kb` | 15360 | server-side limit (also enforced client-side for recordings) |
| `attachments.accepted_mimes` | images, pdf, audio, video, text | checked on the **server-detected** MIME type |
| `recordings.max_seconds` | 120 | |
| `routes.prefix` / `routes.middleware` | `assistance` / `web, auth` | recordings upload + attachment streaming |
| `mail.enabled` / `mail.queue` | `true` / `false` | |
| `app_version` | `env('APP_VERSION')` | stored on every ticket |

## Non-Filament layouts

```blade
<x-filament-assistance::unread-replies />
```

Shows a small "N new replies" widget linking to the tickets. It ships structural classes only: publish the views to theme it.

## Security notes

- Message bodies are either plain text (legacy, hub quick replies), rendered escaped, or RichEditor HTML, sanitized at render time (`SupportMessage::renderedBody()`). A public reply can never quote an internal note.
- FAQ bodies (RichEditor HTML) are sanitized at render time.
- Attachments: stored with the server-detected MIME; only an allow-list of media types is served inline, everything else is forced to download with `X-Content-Type-Options: nosniff`.
- Internal-note attachments are only reachable by agents.

## Tests

```bash
composer install && vendor/bin/phpunit
```
