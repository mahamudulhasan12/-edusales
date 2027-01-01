<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SslCommerzGateway
{
    public function isConfigured(): bool
    {
        return filled(config('services.sslcommerz.store_id'))
            && filled(config('services.sslcommerz.store_password'));
    }

    public function initiate(Order $order): string
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException('SSLCommerz merchant credentials are not configured.');
        }

        $order->loadMissing('items');

        $response = Http::asForm()
            ->connectTimeout(5)
            ->timeout(20)
            ->post($this->baseUrl().'/gwprocess/v4/api.php', [
                'store_id' => config('services.sslcommerz.store_id'),
                'store_passwd' => config('services.sslcommerz.store_password'),
                'total_amount' => number_format((float) $order->total, 2, '.', ''),
                'currency' => 'BDT',
                'tran_id' => $order->order_number,
                'success_url' => route('payments.sslcommerz.success'),
                'fail_url' => route('payments.sslcommerz.fail'),
                'cancel_url' => route('payments.sslcommerz.cancel'),
                'ipn_url' => route('payments.sslcommerz.ipn'),
                'shipping_method' => 'YES',
                'product_name' => Str::limit($order->items->pluck('name')->unique()->implode(', '), 256, ''),
                'product_category' => 'Education supplies',
                'product_profile' => 'physical-goods',
                'num_of_item' => $order->items->sum('quantity'),
                'multi_card_name' => 'mobilebank',
                'cus_name' => Str::limit($order->customer_name, 50, ''),
                'cus_email' => $order->email,
                'cus_add1' => Str::limit($order->address, 50, ''),
                'cus_add2' => Str::limit($order->upazila, 50, ''),
                'cus_city' => Str::limit($order->district, 50, ''),
                'cus_state' => Str::limit($order->district, 50, ''),
                'cus_postcode' => $order->postal_code,
                'cus_country' => 'Bangladesh',
                'cus_phone' => $order->phone,
                'ship_name' => Str::limit($order->customer_name, 50, ''),
                'ship_add1' => Str::limit($order->address, 50, ''),
                'ship_add2' => Str::limit($order->upazila, 50, ''),
                'ship_city' => Str::limit($order->district, 50, ''),
                'ship_postcode' => $order->postal_code,
                'ship_country' => 'Bangladesh',
            ]);

        if (! $response->successful()) {
            throw new PaymentGatewayException('SSLCommerz did not accept the payment request.');
        }

        $gatewayPageUrl = $response->json('GatewayPageURL');

        if (! is_string($gatewayPageUrl) || ! $this->isAllowedGatewayUrl($gatewayPageUrl)) {
            throw new PaymentGatewayException('SSLCommerz returned an invalid checkout URL.');
        }

        return $gatewayPageUrl;
    }

    /**
     * @return array<string, mixed>
     */
    public function validateTransaction(string $validationId): array
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayException('SSLCommerz merchant credentials are not configured.');
        }

        $response = Http::connectTimeout(5)
            ->timeout(20)
            ->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
                'val_id' => $validationId,
                'store_id' => config('services.sslcommerz.store_id'),
                'store_passwd' => config('services.sslcommerz.store_password'),
                'format' => 'json',
            ]);

        if (! $response->successful()) {
            throw new PaymentGatewayException('SSLCommerz could not validate the transaction.');
        }

        $data = $response->json();

        if (! is_array($data)) {
            throw new PaymentGatewayException('SSLCommerz returned an invalid validation response.');
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $transaction
     */
    public function matchesOrder(array $transaction, Order $order): bool
    {
        $amount = $transaction['amount'] ?? null;
        $status = $transaction['status'] ?? null;

        return $order->payment_method === 'SSLCommerz'
            && is_string($status)
            && in_array(strtoupper($status), ['VALID', 'VALIDATED'], true)
            && is_string($transaction['tran_id'] ?? null)
            && hash_equals($order->order_number, $transaction['tran_id'])
            && is_numeric($amount)
            && number_format((float) $amount, 2, '.', '') === number_format((float) $order->total, 2, '.', '')
            && is_string($transaction['currency_type'] ?? null)
            && strtoupper($transaction['currency_type']) === 'BDT';
    }

    private function baseUrl(): string
    {
        return config('services.sslcommerz.sandbox')
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com';
    }

    private function isAllowedGatewayUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $expectedHost = parse_url($this->baseUrl(), PHP_URL_HOST);

        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && parse_url($url, PHP_URL_HOST) === $expectedHost;
    }
}
