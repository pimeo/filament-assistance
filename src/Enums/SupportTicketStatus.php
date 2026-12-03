<?php

declare(strict_types=1);

namespace Pimeo\FilamentAssistance\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SupportTicketStatus: string implements HasColor, HasLabel
{
    case Open = 'open';
    case Pending = 'pending';
    case AwaitingCustomer = 'awaiting_customer';
    case Closed = 'closed';

    public function getLabel(): string
    {
        return __('filament-assistance::assistance.status.'.$this->value);
    }

    /** Kept for backward compatibility with the original app code. */
    public function label(): string
    {
        return $this->getLabel();
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Pending => 'warning',
            self::AwaitingCustomer => 'info',
            self::Closed => 'gray',
        };
    }

    public function color(): string
    {
        return $this->getColor();
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status): array => [$status->value => $status->getLabel()])
            ->all();
    }
}
