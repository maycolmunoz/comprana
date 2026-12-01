<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory, MassPrunable;

    protected $fillable = [
        'customer_id',
        'checkout_token',
        'dispatcher_id',
        'delivery_id',
        'invoice',
        'total',
        'items',
        'stock_shortage',
        'phone',
        'address',
        'status',
        'payment_id',
        'payment_status',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'total' => 'int',
        'items' => 'array',
        'stock_shortage' => 'array',
    ];

    /**
     * Get the prunable model query.
     */
    public function prunable(): Builder
    {
        return static::whereNull('payment_id')
            ->whereNull('invoice')
            ->whereNull('payment_status')
            ->where('created_at', '<', now()->subMonth());
    }

    /**
     * Get the user that owns the Order
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id', 'id');
    }

    /**
     * Alias of customer(), used by invoices and the admin panel.
     */
    public function user(): BelongsTo
    {
        return $this->customer();
    }

    public function invoiceFileName(): string
    {
        return 'factura-'.$this->paddedId().'-'.($this->created_at ?? now())->format('Y-m-d').'.pdf';
    }

    public function invoiceLabel(): string
    {
        return 'Factura #'.$this->paddedId();
    }

    public function reference(): string
    {
        return '#ORD-'.$this->paddedId();
    }

    private function paddedId(): string
    {
        return str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    public function itemsCount(): int
    {
        return count($this->items ?? []);
    }

    public function itemsTotal(): int
    {
        return (int) collect($this->items ?? [])->sum(
            fn (array $item): int => (int) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 0)
        );
    }

    public function itemsSummary(int $limit = 3): string
    {
        $titles = collect($this->items ?? [])
            ->pluck('title')
            ->filter()
            ->values();

        $summary = $titles->take($limit)->implode(', ');

        return $titles->count() > $limit ? $summary.'…' : $summary;
    }

    public function stockShortageLabel(): string
    {
        return collect($this->stock_shortage ?? [])
            ->map(fn (array $item): string => sprintf(
                '%s (%d de %d)',
                $item['title'] ?? 'Producto',
                $item['available'] ?? 0,
                $item['requested'] ?? 0,
            ))
            ->implode(', ');
    }

    /**
     * @return array<string, string>
     */
    public function statusOptions(): array
    {
        return collect([$this->status, ...$this->status->nextStatuses()])
            ->unique()
            ->mapWithKeys(fn (OrderStatus $status): array => [$status->value => $status->getLabel()])
            ->all();
    }

    public function paymentStatus(): ?PaymentStatus
    {
        return filled($this->payment_status)
            ? PaymentStatus::tryFrom($this->payment_status)
            : null;
    }

    public function isPaid(): bool
    {
        return $this->paymentStatus() === PaymentStatus::Approved;
    }

    public function hasPaymentStatus(PaymentStatus ...$statuses): bool
    {
        return in_array($this->paymentStatus(), $statuses, true);
    }

    public function isPaymentPending(): bool
    {
        return filled($this->payment_id)
            && $this->hasPaymentStatus(PaymentStatus::Pending, PaymentStatus::InProcess);
    }

    public function isPaymentMissing(): bool
    {
        return $this->paymentStatus() === null
            || ($this->hasPaymentStatus(PaymentStatus::Pending, PaymentStatus::InProcess) && blank($this->payment_id));
    }

    public function hasFailedPayment(): bool
    {
        return $this->hasPaymentStatus(PaymentStatus::Rejected, PaymentStatus::Cancelled);
    }

    public function failedPaymentLabel(): ?string
    {
        return match ($this->paymentStatus()) {
            PaymentStatus::Rejected => 'rechazado',
            PaymentStatus::Cancelled => 'cancelado',
            default => null,
        };
    }

    public function canRetryPayment(): bool
    {
        if ($this->hasPaymentStatus(PaymentStatus::Pending, PaymentStatus::InProcess)) {
            return blank($this->payment_id);
        }

        return blank($this->payment_status) || $this->hasFailedPayment();
    }

    public function paymentStatusLabel(): string
    {
        return $this->paymentStatus()?->getLabel() ?? 'Sin pago';
    }

    public function paymentStatusBadgeClasses(): string
    {
        return $this->paymentStatus()?->getBadgeClasses()
            ?? 'badge-neutral bg-base-content/5 text-base-content/60 border-base-content/10';
    }

    public function dispatcher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispatcher_id', 'id');
    }

    public function delivery(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_id', 'id');
    }
}
