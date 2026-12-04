<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Carbon;
use Pimeo\FilamentAssistance\Enums\SupportTicketStatus;
use Pimeo\FilamentAssistance\Models\SupportTicket;
use Pimeo\FilamentAssistance\Support\SupportTicketTags;

/**
 * Ticket figures computed over a base query (usually the tickets the current
 * user may see). Every method clones the base query, so it is never mutated.
 * Date grouping and durations are computed in PHP to stay database-agnostic.
 */
class SupportTicketStatistics
{
    /** @var array<string, int>|null */
    private ?array $statusCounts = null;

    /**
     * @param  Builder<SupportTicket>  $base
     */
    public function __construct(private readonly Builder $base) {}

    /**
     * @param  Builder<SupportTicket>  $base
     */
    public static function for(Builder $base): self
    {
        return new self($base);
    }

    /**
     * Ticket count per status value, every status present (0 when empty). One query.
     *
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        if ($this->statusCounts !== null) {
            return $this->statusCounts;
        }

        $query = $this->query();
        $status = $query->qualifyColumn('status');

        $rows = $query
            ->reorder()
            ->select($status)
            ->selectRaw('count(*) as aggregate')
            ->groupBy($status)
            ->toBase()
            ->pluck('aggregate', 'status');

        $counts = [];

        foreach (SupportTicketStatus::cases() as $case) {
            $counts[$case->value] = (int) ($rows[$case->value] ?? 0);
        }

        return $this->statusCounts = $counts;
    }

    public function count(SupportTicketStatus $status): int
    {
        return $this->statusCounts()[$status->value];
    }

    public function total(): int
    {
        return array_sum($this->statusCounts());
    }

    /** Tickets not closed yet: open, pending and awaiting customer. */
    public function activeCount(): int
    {
        return $this->total() - $this->count(SupportTicketStatus::Closed);
    }

    /** Share of closed tickets over all tickets, in percent (null when there is no ticket). */
    public function closedRate(): ?float
    {
        $total = $this->total();

        return $total === 0 ? null : round($this->count(SupportTicketStatus::Closed) / $total * 100, 1);
    }

    public function unassignedActiveCount(): int
    {
        $query = $this->query()->active();

        return $query->whereNull($query->qualifyColumn('assignee_id'))->count();
    }

    /**
     * Not-closed tickets with neither a ticket update nor a message (internal
     * notes included) for the given number of days: to follow up or to close.
     */
    public function inactiveActiveCount(int $days): int
    {
        $threshold = now()->subDays($days);
        $query = $this->query()->active();
        $ticketKey = $query->qualifyColumn('id');

        return $query
            ->where($query->qualifyColumn('updated_at'), '<', $threshold)
            ->whereNotExists(fn (QueryBuilder $messages) => $messages
                ->selectRaw('1')
                ->from('support_messages as recent_messages')
                ->whereColumn('recent_messages.support_ticket_id', $ticketKey)
                ->where('recent_messages.created_at', '>=', $threshold))
            ->count();
    }

    /** Not-closed tickets without any public message from someone other than their creator. */
    public function unansweredActiveCount(): int
    {
        $query = $this->query()->active();
        $ticketKey = $query->qualifyColumn('id');
        $creator = $query->qualifyColumn('created_by');

        return $query
            ->whereNotExists(fn (QueryBuilder $messages) => $messages
                ->selectRaw('1')
                ->from('support_messages as answer_messages')
                ->whereColumn('answer_messages.support_ticket_id', $ticketKey)
                ->whereColumn('answer_messages.user_id', '!=', $creator)
                ->where('answer_messages.is_internal', false))
            ->count();
    }

    /** Not-closed tickets carrying the given tag. */
    public function activeCountWithTag(string $tag): int
    {
        $query = $this->query()->active();

        return $query->whereJsonContains($query->qualifyColumn('tags'), $tag)->count();
    }

    /** Tickets created in the last $days days (today included). */
    public function createdInLastDays(int $days): int
    {
        return array_sum($this->createdPerDay($days));
    }

    /** Tickets created in the $days days before the last $days days. */
    public function createdInPreviousDays(int $days): int
    {
        $query = $this->query();
        $createdAt = $query->qualifyColumn('created_at');
        $end = now()->startOfDay()->subDays($days - 1);

        return $query
            ->where($createdAt, '>=', $end->copy()->subDays($days))
            ->where($createdAt, '<', $end)
            ->count();
    }

    /**
     * Tickets created per day over the last $days days, oldest first.
     *
     * @return list<int>
     */
    public function createdPerDay(int $days): array
    {
        return $this->perDay('created_at', $days);
    }

    /**
     * Average delay between the creation of a ticket and the first public
     * message from someone other than its creator, over tickets created in the
     * last $days days that got such an answer.
     *
     * @return array{seconds: int|null, count: int}
     */
    public function averageFirstResponse(int $days): array
    {
        $query = $this->query();
        $ticketKey = $query->qualifyColumn('id');
        $creator = $query->qualifyColumn('created_by');
        $createdAt = $query->qualifyColumn('created_at');

        $firstResponse = SupportTicket::query()->getQuery()->newQuery()
            ->selectRaw('min(first_messages.created_at)')
            ->from('support_messages as first_messages')
            ->whereColumn('first_messages.support_ticket_id', $ticketKey)
            ->whereColumn('first_messages.user_id', '!=', $creator)
            ->where('first_messages.is_internal', false);

        $rows = $query->reorder()
            ->where($createdAt, '>=', now()->subDays($days))
            ->select($createdAt)
            ->selectSub($firstResponse, 'first_response_at')
            ->toBase()
            ->get();

        $delays = $rows
            ->filter(fn (object $row): bool => $row->first_response_at !== null)
            ->map(fn (object $row): int => max(0, (int) Carbon::parse($row->created_at)->diffInSeconds(Carbon::parse($row->first_response_at))));

        return [
            'seconds' => $delays->isEmpty() ? null : (int) round($delays->avg()),
            'count' => $delays->count(),
        ];
    }

    /**
     * Tickets closed per day over the last $days days, oldest first.
     *
     * @return list<int>
     */
    public function closedPerDay(int $days): array
    {
        return $this->perDay('closed_at', $days);
    }

    /**
     * Average delay between creation and closing of the tickets closed in the
     * last $days days (reopened tickets only count once closed again).
     *
     * @return array{seconds: int|null, count: int}
     */
    public function averageResolution(int $days): array
    {
        $query = $this->query();
        $createdAt = $query->qualifyColumn('created_at');
        $closedAt = $query->qualifyColumn('closed_at');

        $delays = $query->reorder()
            ->withStatus(SupportTicketStatus::Closed)
            ->where($closedAt, '>=', now()->subDays($days))
            ->select([$createdAt, $closedAt])
            ->toBase()
            ->get()
            ->map(fn (object $row): int => max(0, (int) Carbon::parse($row->created_at)->diffInSeconds(Carbon::parse($row->closed_at))));

        return [
            'seconds' => $delays->isEmpty() ? null : (int) round($delays->avg()),
            'count' => $delays->count(),
        ];
    }

    /**
     * Share of tickets carrying each known tag, in configuration order, plus
     * the untagged ones under the null key. A ticket may hold several tags, so
     * shares can add up to more than 100 %.
     *
     * @param  'all'|'active'|'closed'  $scope
     * @return array{total: int, tags: array<string, array{count: int, percent: float}>, untagged: array{count: int, percent: float}}
     */
    public function tagShares(string $scope = 'all'): array
    {
        $query = match ($scope) {
            'active' => $this->query()->active(),
            'closed' => $this->query()->withStatus(SupportTicketStatus::Closed),
            default => $this->query(),
        };

        $known = array_keys(SupportTicketTags::options());
        $counts = array_fill_keys($known, 0);
        $untagged = 0;
        $total = 0;

        $query->reorder()->toBase()->pluck($query->qualifyColumn('tags'))->each(function (mixed $raw) use (&$counts, &$untagged, &$total): void {
            $total++;
            $tags = SupportTicketTags::normalize(is_string($raw) ? json_decode($raw, true) : $raw);

            if ($tags === []) {
                $untagged++;
            }

            foreach ($tags as $tag) {
                $counts[$tag]++;
            }
        });

        $share = fn (int $count): array => [
            'count' => $count,
            'percent' => $total === 0 ? 0.0 : round($count / $total * 100, 1),
        ];

        return [
            'total' => $total,
            'tags' => array_map($share, $counts),
            'untagged' => $share($untagged),
        ];
    }

    /**
     * @return list<int>
     */
    private function perDay(string $column, int $days): array
    {
        $start = now()->startOfDay()->subDays($days - 1);
        $query = $this->query();
        $qualified = $query->qualifyColumn($column);

        $perDay = array_fill_keys(
            collect(range(0, $days - 1))->map(fn (int $offset): string => $start->copy()->addDays($offset)->toDateString())->all(),
            0,
        );

        $query->reorder()
            ->where($qualified, '>=', $start)
            ->toBase()
            ->pluck($qualified)
            ->each(function (mixed $date) use (&$perDay): void {
                $day = Carbon::parse($date)->toDateString();

                if (array_key_exists($day, $perDay)) {
                    $perDay[$day]++;
                }
            });

        return array_values($perDay);
    }

    /**
     * @return Builder<SupportTicket>
     */
    private function query(): Builder
    {
        return $this->base->clone();
    }
}
