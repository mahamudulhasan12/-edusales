@extends('store.layout')
@section('title', 'Checkout')
@section('content')
<section class="page-banner">
    <div class="container">
        <h1>Checkout</h1>
        <p>Enter your delivery details, then choose how you want to pay.</p>
    </div>
</section>

<div class="container checkout-layout">
    <form method="POST" action="{{ route('checkout.confirm') }}" class="checkout-box" data-checkout-form>
        @csrf
        <input type="hidden" name="checkout_step" value="{{ old('checkout_step', '1') }}" data-checkout-step-value>

        @if($errors->any())
            <div class="checkout-errors" role="alert">
                <strong>Please review the following:</strong>
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <ol class="checkout-progress" aria-label="Checkout steps">
            <li data-checkout-progress="1" aria-current="step">1. Customer information</li>
            <li data-checkout-progress="2">2. Payment method</li>
        </ol>

        <section class="checkout-step-panel" data-checkout-panel="1">
            <h2 tabindex="-1">Customer and delivery information</h2>
            <div class="form-grid">
                <div>
                    <label for="checkout-customer-name">Customer name</label>
                    <input id="checkout-customer-name" name="customer_name" value="{{ old('customer_name', auth()->user()->name) }}" maxlength="100" autocomplete="name" required>
                </div>
                <div>
                    <label for="checkout-phone">Phone number</label>
                    <input id="checkout-phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" maxlength="20" autocomplete="tel" required>
                </div>
                <div>
                    <label for="checkout-email">Email <span>(optional)</span></label>
                    <input id="checkout-email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" maxlength="255" autocomplete="email">
                </div>
                <div>
                    <label for="checkout-postal-code">Postal code <span>(optional)</span></label>
                    <input id="checkout-postal-code" name="postal_code" value="{{ old('postal_code') }}" maxlength="20" autocomplete="postal-code">
                </div>
                <div>
                    <label for="checkout-district">District</label>
                    <input id="checkout-district" name="district" value="{{ old('district') }}" maxlength="50" required>
                </div>
                <div>
                    <label for="checkout-upazila">Upazila</label>
                    <input id="checkout-upazila" name="upazila" value="{{ old('upazila') }}" maxlength="50" required>
                </div>
                <div class="full">
                    <label for="checkout-address">Delivery address</label>
                    <textarea id="checkout-address" name="address" rows="3" maxlength="1000" autocomplete="street-address" required>{{ old('address', auth()->user()->address) }}</textarea>
                </div>
                <div class="full">
                    <label for="checkout-notes">Order notes <span>(optional)</span></label>
                    <textarea id="checkout-notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea>
                </div>
            </div>
            <button class="btn checkout-next" type="button" data-checkout-next>Next: payment method</button>
        </section>

        <section class="checkout-step-panel" data-checkout-panel="2" hidden>
            <h2 tabindex="-1">Choose a payment method</h2>
            <div class="payment-options">
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="Cash on Delivery" @checked(old('payment_method', 'Cash on Delivery') === 'Cash on Delivery') required>
                    <span>
                        <strong>Cash on Delivery</strong>
                        <small>Pay when your order is delivered.</small>
                    </span>
                </label>
                @if(filled($bkashNumber))
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="bKash" @checked(old('payment_method') === 'bKash') data-bkash-option>
                        <span>
                            <strong>bKash Send Money</strong>
                            <small>Send the order total to the store's bKash number, then submit your transaction ID.</small>
                        </span>
                    </label>
                @endif
            </div>

            @if(filled($bkashNumber))
                <div class="payment-transfer-details" data-bkash-details @if(old('payment_method') !== 'bKash') hidden @endif>
                    <p>Open bKash and use <strong>Send Money</strong> to pay the order total to:</p>
                    <p class="payment-transfer-number"><strong>{{ $bkashNumber }}</strong></p>
                    <p class="payment-note">Submit the bKash transaction ID below. Never enter or share your bKash PIN or OTP.</p>
                    <label for="checkout-transaction-id">bKash transaction ID</label>
                    <input id="checkout-transaction-id" name="transaction_id" value="{{ old('transaction_id') }}" maxlength="100" autocomplete="off" data-bkash-transaction>
                </div>
            @else
                <p class="payment-note" role="status">Manual bKash payment is unavailable right now. Cash on Delivery is available.</p>
            @endif

            <div class="checkout-actions">
                <button class="btn btn-back" type="button" data-checkout-back>Back</button>
                <button class="btn" type="submit" data-checkout-submit>Submit order</button>
            </div>
        </section>
    </form>

    <aside class="cart-summary">
        <h3>Order summary</h3>
        @foreach($items as $item)
            <p class="checkout-summary-row">
                <span>{{ $item->product->name }} × {{ $item->quantity }}</span>
                <strong>৳{{ number_format(($item->product->discount_price ?? $item->product->price) * $item->quantity, 2) }}</strong>
            </p>
        @endforeach
        <hr>
        <p class="checkout-summary-row"><span>Subtotal</span><strong>৳{{ number_format($subtotal, 2) }}</strong></p>
        <p class="checkout-summary-row"><span>Delivery</span><strong>{{ $subtotal >= 1500 ? 'Free' : '৳80' }}</strong></p>
        <p class="checkout-summary-row checkout-grand-total">
            <strong>Grand total</strong>
            <strong>৳{{ number_format($subtotal + ($subtotal >= 1500 ? 0 : 80), 2) }}</strong>
        </p>
    </aside>
</div>
@endsection
