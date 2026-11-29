<?php

use App\Enums\PaymentStatus;

test('payment statuses use spanish labels and filament colors', function (PaymentStatus $status, string $label, string $color) {
    expect($status->getLabel())->toBe($label)
        ->and($status->getColor())->toBe($color);
})->with([
    'approved' => [PaymentStatus::Approved, 'Pagado', 'success'],
    'pending' => [PaymentStatus::Pending, 'Pendiente', 'warning'],
    'in process' => [PaymentStatus::InProcess, 'Pendiente', 'warning'],
    'in mediation' => [PaymentStatus::InMediation, 'En mediación', 'warning'],
    'rejected' => [PaymentStatus::Rejected, 'Rechazado', 'danger'],
    'cancelled' => [PaymentStatus::Cancelled, 'Cancelado', 'danger'],
    'charged back' => [PaymentStatus::ChargedBack, 'Contracargo', 'danger'],
    'refunded' => [PaymentStatus::Refunded, 'Reembolsado', 'info'],
]);

test('payment statuses provide storefront badge classes', function (PaymentStatus $status, string $badge) {
    expect($status->getBadgeClasses())->toContain($badge);
})->with([
    'approved' => [PaymentStatus::Approved, 'badge-success'],
    'pending' => [PaymentStatus::Pending, 'badge-warning'],
    'rejected' => [PaymentStatus::Rejected, 'badge-error'],
    'refunded' => [PaymentStatus::Refunded, 'badge-info'],
]);
