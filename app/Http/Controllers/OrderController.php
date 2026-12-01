<?php

namespace App\Http\Controllers;

use App\Enums\PaymentStatus;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Services\MercadoPagoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        return view('orders.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Cart $cart): View
    {
        $this->authorize('view', $cart);

        return view('orders.create', [
            'cart' => $cart->load('products'),
        ]);
    }

    public function prepareOrder(Cart $cart, Request $request): RedirectResponse
    {
        $this->authorize('view', $cart);

        $cart->load('products');
        $requestedQuantities = $request->input('quantities', []);

        if (! is_array($requestedQuantities)) {
            return redirect()
                ->route('carts.show', $cart)
                ->withErrors(['quantities' => 'Revisa las cantidades del carrito.']);
        }

        $quantities = [];

        foreach ($cart->products as $product) {
            $rawQuantity = $requestedQuantities[$product->id] ?? $product->pivot->cant;

            if (! is_scalar($rawQuantity) || ! ctype_digit((string) $rawQuantity)) {
                return redirect()
                    ->route('carts.show', $cart)
                    ->withErrors(['quantities' => 'Revisa las cantidades: deben ser números enteros mayores a cero.']);
            }

            $quantity = (int) $rawQuantity;

            if ($quantity < 1) {
                return redirect()
                    ->route('carts.show', $cart)
                    ->withErrors(['quantities' => 'Revisa las cantidades: deben ser números enteros mayores a cero.']);
            }

            if ($quantity > $product->stock) {
                $message = $product->stock < 1
                    ? "{$product->name} no tiene existencias. Elimínalo para continuar."
                    : "Ajusta la cantidad de {$product->name}: ".($product->stock === 1 ? 'solo queda 1 unidad.' : "solo quedan {$product->stock} unidades.");

                return redirect()
                    ->route('carts.show', $cart)
                    ->withErrors(['quantities' => $message]);
            }

            $quantities[$product->id] = $quantity;
        }

        DB::transaction(function () use ($cart, $quantities): void {
            foreach ($quantities as $productId => $quantity) {
                $cart->products()->updateExistingPivot($productId, ['cant' => $quantity]);
            }
        });

        return redirect()->route('orders.create', ['cart' => $cart]);
    }

    public function payOrder(Order $order, Request $request, MercadoPagoService $mercadopago): View|RedirectResponse
    {
        $this->authorize('view', $order);

        $paymentId = $request->input('payment_id') ?? $request->input('collection_id');

        if ($order->isPaid()
            || $order->hasPaymentStatus(PaymentStatus::Refunded, PaymentStatus::ChargedBack, PaymentStatus::InMediation)) {
            return redirect()->route('orders.complete', ['order' => $order]);
        }

        if (is_string($paymentId) && $paymentId !== '') {
            try {
                $payment = $mercadopago->fetchPayment($paymentId);

                if ($payment) {
                    $mercadopago->applyPayment($order, $payment);
                }
            } catch (Throwable $exception) {
                Log::warning('Could not apply the Mercado Pago payment returned to the pay page.', [
                    'order_id' => $order->id,
                    'payment_id' => $paymentId,
                    'reason' => $exception->getMessage(),
                ]);
            }
        }

        if ($order->isPaymentPending()) {
            return redirect()->route('orders.complete', ['order' => $order]);
        }

        $shouldSync = blank($paymentId) && (
            ($order->hasPaymentStatus(PaymentStatus::Pending, PaymentStatus::InProcess) && blank($order->payment_id))
            || $order->hasPaymentStatus(PaymentStatus::Rejected, PaymentStatus::Cancelled)
            || ((blank($order->payment_status) || $order->hasPaymentStatus(PaymentStatus::Rejected, PaymentStatus::Cancelled)) && blank($order->items))
        );

        if ($shouldSync) {
            $mercadopago->syncPayment($order);
        }

        if ($order->isPaid()
            || $order->isPaymentPending()
            || $order->hasPaymentStatus(PaymentStatus::Refunded, PaymentStatus::ChargedBack, PaymentStatus::InMediation)) {
            return redirect()->route('orders.complete', ['order' => $order]);
        }

        $checkoutUrl = null;
        $error = null;

        if (blank($order->items)) {
            $error = 'No pudimos recuperar los productos de este pedido. Escríbenos para ayudarte a completar el pago.';
        } elseif (blank(config('services.mercadopago.token'))) {
            $error = 'El pago con Mercado Pago no está configurado. Intenta más tarde.';
        } else {
            $itemsTotal = (int) collect($order->items)->sum(
                fn (array $item): int => (int) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 0)
            );

            if ($order->total === null) {
                $order->update(['total' => $itemsTotal]);
            } elseif ($itemsTotal !== (int) $order->total) {
                $error = 'El detalle del pedido no coincide con el total. Escríbenos para revisarlo antes de pagar.';
            }

            $unavailableItems = $error === null ? $this->unavailableItems($order) : [];

            if ($error === null && $unavailableItems !== []) {
                $error = 'Estos productos ya no tienen stock suficiente: '.implode(', ', $unavailableItems).'. Escríbenos para actualizar tu pedido.';
            } elseif ($error === null) {
                try {
                    $preference = $mercadopago->createPreference($order);

                    $checkoutUrl = str_starts_with((string) config('services.mercadopago.token'), 'TEST-')
                        ? ($preference['sandbox_init_point'] ?? $preference['init_point'] ?? null)
                        : ($preference['init_point'] ?? $preference['sandbox_init_point'] ?? null);

                    if (blank($checkoutUrl)) {
                        $error = 'No pudimos obtener el enlace de pago de Mercado Pago. Intenta de nuevo.';
                    }
                } catch (Throwable $exception) {
                    report($exception);
                    $error = 'No pudimos iniciar el pago con Mercado Pago. Revisa tu conexión e intenta de nuevo.';
                }
            }
        }

        return view('orders.pay', [
            'order' => $order,
            'checkoutUrl' => $checkoutUrl,
            'error' => $error,
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function unavailableItems(Order $order): array
    {
        $items = collect($order->items ?? []);
        $products = Product::whereIn('id', $items->pluck('id')->filter()->all())->get()->keyBy('id');

        return $items
            ->filter(function (array $item) use ($products): bool {
                $product = $products->get((string) ($item['id'] ?? ''));

                return ! $product || $product->stock < (int) ($item['quantity'] ?? 0);
            })
            ->map(fn (array $item): string => (string) ($item['title'] ?? 'Producto'))
            ->values()
            ->all();
    }

    public function paymentStatus(Order $order, MercadoPagoService $mercadopago): JsonResponse
    {
        $this->authorize('view', $order);

        $status = $mercadopago->syncPayment($order);

        return response()->json([
            'status' => $status,
            'label' => $order->paymentStatusLabel(),
            'paid' => $status === 'approved',
            'payment_id' => $order->payment_id,
            'redirect' => $status === 'approved'
                ? ($order->payment_id
                    ? route('orders.complete', ['order' => $order, 'payment_id' => $order->payment_id])
                    : route('orders.index'))
                : null,
            'can_retry' => $order->canRetryPayment(),
            'resume_url' => $order->canRetryPayment()
                ? route('orders.pay', ['order' => $order])
                : null,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function showInvoice(string $name): BinaryFileResponse
    {
        $order = Order::where('invoice', $name)->first();

        if (! $order || ! auth()->user()?->can('view', $order)) {
            abort(404);
        }

        if (! Storage::disk('invoices')->exists($order->invoice)) {
            abort(404);
        }

        return response()->file(
            Storage::disk('invoices')->path($order->invoice),
            ['Content-Disposition' => 'inline; filename="'.$order->invoiceFileName().'"']
        );
    }

    public function orderComplete(Order $order, Request $request, MercadoPagoService $mercadopago): View
    {
        $this->authorize('view', $order);

        if ($order->isPaid()) {
            $mercadopago->syncPayment($order);

            return view('orders.payComplete', ['order' => $order]);
        }

        $paymentId = $request->input('payment_id') ?? $request->input('collection_id');

        if (! is_string($paymentId) || $paymentId === '') {
            $mercadopago->syncPayment($order);

            return view('orders.payComplete', ['order' => $order]);
        }

        $payment = null;
        $paymentFetchFailed = false;

        try {
            $payment = $mercadopago->fetchPayment($paymentId);
        } catch (Throwable $exception) {
            $paymentFetchFailed = true;

            Log::warning('Could not fetch the Mercado Pago payment returned to the order page.', [
                'order_id' => $order->id,
                'payment_id' => $paymentId,
                'reason' => $exception->getMessage(),
            ]);
        }

        if (! $payment) {
            if (! $paymentFetchFailed) {
                abort(404);
            }

            $mercadopago->syncPayment($order);

            return view('orders.payComplete', ['order' => $order]);
        }

        try {
            $mercadopago->applyPayment($order, $payment);
        } catch (RuntimeException) {
            abort(403);
        } catch (Throwable $exception) {
            Log::warning('Could not apply the Mercado Pago payment returned to the order page.', [
                'order_id' => $order->id,
                'payment_id' => $paymentId,
                'reason' => $exception->getMessage(),
            ]);
        }

        return view('orders.payComplete', ['order' => $order]);
    }
}
