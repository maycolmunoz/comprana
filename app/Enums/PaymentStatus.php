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

    public function getTitle(): string
    {
        return match ($this) {
            self::Approved => 'Pago aprobado',
            self::Pending, self::InProcess => 'Pago pendiente',
            self::InMediation => 'Pago en mediación',
            self::Rejected => 'Pago rechazado',
            self::Cancelled => 'Pago cancelado',
            self::ChargedBack => 'Pago con contracargo',
            self::Refunded => 'Pago reembolsado',
        };
    }

    public function getDescription(): string
    {
        return match ($this) {
            self::Approved => 'Tu compra se realizó correctamente. Ya puedes consultar el estado de tu pedido.',
            self::Pending, self::InProcess => 'Mercado Pago está procesando el pago. Si te pidió completar un paso, hazlo desde su correo o app; actualizaremos el estado automáticamente.',
            self::InMediation => 'Mercado Pago abrió una mediación sobre este pago. Contacta con nuestro equipo de soporte para revisar el caso.',
            self::Rejected => 'El pago no se completó. Puedes reintentarlo con otro medio de pago.',
            self::Cancelled => 'El pago fue cancelado. Puedes reintentarlo con otro medio de pago.',
            self::ChargedBack => 'Mercado Pago reportó un contracargo. Contacta con nuestro equipo de soporte para revisar el caso.',
            self::Refunded => 'El pago fue reembolsado. Si tienes dudas, contacta con nuestro equipo de soporte.',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Approved => 'o-check-circle',
            self::Pending, self::InProcess => 'o-clock',
            self::InMediation, self::ChargedBack => 'o-exclamation-triangle',
            self::Rejected, self::Cancelled => 'o-x-circle',
            self::Refunded => 'o-arrow-uturn-left',
        };
    }

    public function getIconClasses(): string
    {
        return match ($this) {
            self::Approved => 'bg-success/10 text-success',
            self::Pending, self::InProcess, self::InMediation => 'bg-warning/10 text-warning',
            self::Rejected, self::Cancelled, self::ChargedBack => 'bg-error/10 text-error',
            self::Refunded => 'bg-info/10 text-info',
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
