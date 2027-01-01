<?php

namespace App\Http\Controllers;

use App\Exceptions\PaymentGatewayException;
use App\Models\CartItem;
use App\Models\Order;
use App\Services\SslCommerzGateway;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    public function success(Request $request, SslCommerzGateway $gateway): RedirectResponse|Response
    {
        $callback = $this->callbackData($request, requireValidationId: true);
        if ($callback === null) {
            return response('Invalid SSLCommerz callback.', 422);
        }

        $order = Order::query()->where('order_number', $callback['tran_id'])->firstOrFail();

        if ($order->payment_status === 'paid') {
            return redirect()->route('orders.show', $order)->with('success', 'Payment confirmed successfully.');
        }

        try {
            $confirmed = $this->confirmPayment($order, $callback['val_id'], $gateway);
        } catch (ConnectionException|PaymentGatewayException $exception) {
            Log::warning('SSLCommerz payment validation could not be completed.', [
                'order_number' => $order->order_number,
                'exception' => $exception::class,
            ]);

            return redirect()->route('orders.show', $order)->with('error', 'We could not verify the payment yet. The order remains pending.');
        }

        if (! $confirmed) {
            return redirect()->route('orders.show', $order)->with('error', 'The payment could not be verified. The order remains pending.');
        }

        return redirect()->route('orders.show', $order)->with('success', 'Payment confirmed successfully.');
    }

    public function fail(Request $request): RedirectResponse|Response
    {
        return $this->redirectUnpaidOrder($request, 'Payment was not completed. Your order remains pending.');
    }

    public function cancel(Request $request): RedirectResponse|Response
    {
        return $this->redirectUnpaidOrder($request, 'Payment was cancelled. Your order remains pending.');
    }

    public function ipn(Request $request, SslCommerzGateway $gateway): Response
    {
        $callback = $this->callbackData($request, requireValidationId: true);
        if ($callback === null) {
            return response('Invalid SSLCommerz callback.', 422);
        }

        $order = Order::query()->where('order_number', $callback['tran_id'])->first();
        if ($order === null) {
            return response('Order not found.', 404);
        }

        if ($order->payment_status === 'paid') {
            return response('Payment already confirmed.', 200);
        }

        try {
            $confirmed = $this->confirmPayment($order, $callback['val_id'], $gateway);
        } catch (ConnectionException|PaymentGatewayException $exception) {
            Log::warning('SSLCommerz IPN validation could not be completed.', [
                'order_number' => $order->order_number,
                'exception' => $exception::class,
            ]);

            return response('Payment validation is temporarily unavailable.', 503);
        }

        if (! $confirmed) {
            return response('Payment could not be verified.', 422);
        }

        return response('Payment confirmed.', 200);
    }

    /**
     * @return array{tran_id: string, val_id?: string}|null
     */
    private function callbackData(Request $request, bool $requireValidationId): ?array
    {
        $rules = [
            'tran_id' => ['required', 'string', 'max:30'],
        ];

        if ($requireValidationId) {
            $rules['val_id'] = ['required', 'string', 'max:100'];
        }

        $validator = Validator::make($request->all(), $rules);

        return $validator->fails() ? null : $validator->validated();
    }

    private function redirectUnpaidOrder(Request $request, string $message): RedirectResponse|Response
    {
        $callback = $this->callbackData($request, requireValidationId: false);
        if ($callback === null) {
            return response('Invalid SSLCommerz callback.', 422);
        }

        $order = Order::query()->where('order_number', $callback['tran_id'])->firstOrFail();

        return redirect()->route('orders.show', $order)->with('error', $message);
    }

    private function confirmPayment(Order $order, string $validationId, SslCommerzGateway $gateway): bool
    {
        $transaction = $gateway->validateTransaction($validationId);

        if (! $gateway->matchesOrder($transaction, $order)) {
            Log::warning('SSLCommerz validation did not match the order.', [
                'order_number' => $order->order_number,
            ]);

            return false;
        }

        return DB::transaction(function () use ($order, $transaction): bool {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOrder->payment_status === 'paid') {
                return true;
            }

            if ($lockedOrder->payment_method !== 'SSLCommerz') {
                return false;
            }

            $transactionId = $transaction['bank_tran_id'] ?? $transaction['tran_id'];
            $lockedOrder->update([
                'payment_status' => 'paid',
                'transaction_id' => is_string($transactionId) ? mb_substr($transactionId, 0, 100) : $order->order_number,
            ]);

            $lockedOrder->loadMissing('items');
            foreach ($lockedOrder->items as $item) {
                if ($item->product_id === null) {
                    continue;
                }

                CartItem::query()
                    ->where('user_id', $lockedOrder->user_id)
                    ->where('product_id', $item->product_id)
                    ->where('quantity', $item->quantity)
                    ->delete();
            }

            return true;
        });
    }
}
