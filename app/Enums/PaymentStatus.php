<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PaymentStatus: string implements HasColor, HasLabel
{
    case Approved = 'approved';
    case Pending = 'pending';
    case InProcess = 'in_process';
    case InMediation = 'in_mediation';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case ChargedBack = 'charged_back';
    case Refunded = 'refunded';

    public function getLabel(): string
    {
        return match ($this) {
            self::Approved => 'Pagado',
            self::Pending, self::InProcess => 'Pendiente',
            self::InMediation => 'En mediación',
            self::Rejected => 'Rechazado',
            self::Cancelled => 'Cancelado',
            self::ChargedBack => 'Contracargo',
            self::Refunded => 'Reembolsado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Approved => 'success',
            self::Pending, self::InProcess, self::InMediation => 'warning',
            self::Rejected, self::Cancelled, self::ChargedBack => 'danger',
            self::Refunded => 'info',
        };
    }

    public function getBadgeClasses(): string
    {
        return match ($this) {
            self::Approved => 'badge-success bg-success/10 text-success border-success/20',
            self::Pending, self::InProcess, self::InMediation => 'badge-warning bg-warning/10 text-warning border-warning/20',
            self::Rejected, self::Cancelled, self::ChargedBack => 'badge-error bg-error/10 text-error border-error/20',
            self::Refunded => 'badge-info bg-info/10 text-info border-info/20',
        };
    }
}
