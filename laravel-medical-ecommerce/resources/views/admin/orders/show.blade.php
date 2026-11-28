@extends('admin.layout.app')

@section('title', __('admin.order_details') . ' #' . $order->id)

@section('content')
@php
    $money = static fn ($amount) => number_format((float) $amount, 0) . ' ل.س';
    $usd = static fn ($amount) => $amount !== null ? '$' . number_format((float) $amount, 2) : null;
    $statusKey = 'admin.status_' . $order->status;
    $paymentKey = match ($order->payment_method) { 'cash_on_delivery' => 'admin.cash_on_delivery', 'credit_card' => 'admin.credit_card', 'online', 'apple_pay' => 'admin.online_payment', default => 'admin.cash' };
    $deliveryKey = 'admin.' . ($order->delivery_method ?: 'home_delivery');
    $requiresReceipt = !in_array($order->payment_method, ['cash', 'cash_on_delivery'], true);
    $prepaidBlocked = $requiresReceipt && $order->payment_receipt_status !== 'approved';
    $receiptStatusKey = 'admin.receipt_status_' . ($order->payment_receipt_status ?: 'missing');
    $itemsSubtotal = $order->items->sum(fn ($item) => $item->price * $item->quantity);
    $itemsSubtotalUsd = $order->items->contains(fn ($item) => $item->price_usd === null)
        ? null
        : $order->items->sum(fn ($item) => $item->price_usd * $item->quantity);
@endphp
<div class="page-header"><div><p class="eyebrow">{{ __('admin.orders') }} · #{{ $order->id }}</p><h1>{{ __('admin.order_details') }}</h1><p>{{ $order->created_at->locale(app()->getLocale())->translatedFormat('d M Y، H:i') }}</p></div><a href="{{ route('admin.orders.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-{{ app()->getLocale() === 'ar' ? 'right' : 'left' }} me-1"></i>{{ __('admin.back_to_list') }}</a></div>
<div class="row g-4">
    <div class="col-xl-8">
        <section class="panel-card data-panel mb-4"><div class="panel-heading"><div><h3>{{ __('admin.order_items') }}</h3><p>{{ __('admin.order_items_hint') }}</p></div><span class="soft-count">{{ $order->items->sum('quantity') }} {{ __('admin.items') }}</span></div><div class="order-item-list">
            @foreach($order->items as $item)
                <div class="order-item-card"><div class="order-item-image">@if($item->product?->image)<img src="{{ asset('storage/' . $item->product->image) }}" alt="">@else<i class="fas fa-pump-soap"></i>@endif</div><div class="order-item-copy"><strong>{{ app()->getLocale() === 'ar' ? ($item->product?->name_ar ?: $item->product?->name_en) : ($item->product?->name_en ?: $item->product?->name_ar) }}</strong><small>{{ __('admin.quantity') }}: {{ $item->quantity }}</small></div><div class="order-item-price"><span>{{ $money($item->price) }}@if($item->price_usd !== null) · {{ $usd($item->price_usd) }}@endif</span><small>{{ __('admin.subtotal') }}: {{ $money($item->price * $item->quantity) }}@if($item->price_usd !== null) · {{ $usd($item->price_usd * $item->quantity) }}@endif</small></div></div>
            @endforeach
        </div><div class="totals-box"><div><span>{{ __('admin.subtotal') }}</span><strong>{{ $money($itemsSubtotal) }}@if($itemsSubtotalUsd !== null) · {{ $usd($itemsSubtotalUsd) }}@endif</strong></div>
        @if(($order->discount_amount ?? 0) > 0)<div class="text-success"><span>{{ __('admin.discount') }}</span><strong>-{{ $money($order->discount_amount) }}@if($order->discount_amount_usd !== null) · -{{ $usd($order->discount_amount_usd) }}@endif</strong></div>@endif
        @if(($order->delivery_fee ?? 0) > 0 || ($order->delivery_fee_usd ?? 0) > 0)<div><span>{{ __('admin.delivery_fee') }}</span><strong>{{ $money($order->delivery_fee) }}@if($order->delivery_fee_usd !== null) · {{ $usd($order->delivery_fee_usd) }}@endif</strong></div>@endif
        <div class="total-line"><span>{{ __('admin.total_amount') }}</span><strong>{{ $money($order->total_amount) }}@if($order->total_amount_usd !== null) · {{ $usd($order->total_amount_usd) }}@endif</strong></div></div></section>
        <section class="panel-card">
            <div class="panel-heading"><div><h3>{{ __('admin.customer_information') }}</h3><p>{{ __('admin.customer_information_hint') }}</p></div></div>
            <div class="detail-stat-grid">
                <div><span>{{ __('admin.customer') }}</span><strong>{{ $order->user?->name ?? __('admin.unknown_customer') }}</strong></div>
                <div><span>{{ __('admin.phone_number') }}</span><strong dir="ltr">{{ $order->user?->phone ?? '-' }}</strong></div>
                <div class="wide"><span>{{ __('admin.shipping_address') }}</span><strong>{{ $order->shipping_address ?: __('admin.no_address') }}</strong></div>
            </div>
            @if($order->shipping_latitude !== null && $order->shipping_longitude !== null)
                <div class="px-4 pb-4">
                    <div id="orderDeliveryMap" class="rounded border overflow-hidden" style="height: 360px" aria-label="{{ app()->getLocale() === 'ar' ? 'موقع تسليم الطلب' : 'Order delivery location' }}"></div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a class="btn btn-primary" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination={{ $order->shipping_latitude }},{{ $order->shipping_longitude }}">
                            <i class="fas fa-diamond-turn-right me-1"></i>{{ app()->getLocale() === 'ar' ? 'بدء الملاحة إلى الزبونة' : 'Start navigation' }}
                        </a>
                        <a class="btn btn-outline-secondary" target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat={{ $order->shipping_latitude }}&mlon={{ $order->shipping_longitude }}#map=17/{{ $order->shipping_latitude }}/{{ $order->shipping_longitude }}">
                            <i class="fas fa-up-right-from-square me-1"></i>{{ app()->getLocale() === 'ar' ? 'فتح بخريطة خارجية' : 'Open external map' }}
                        </a>
                    </div>
                </div>
            @endif
        </section>
    </div>
    <div class="col-xl-4">
        <section class="panel-card mb-4">
            <div class="panel-heading">
                <div>
                    <h3>{{ __('admin.order_status') }}</h3>
                    <p>{{ __('admin.status_update_hint') }}</p>
                </div>
                <span class="status-pill {{ in_array($order->status, ['cancelled', 'canceled']) ? 'danger' : (in_array($order->status, ['delivered', 'paid']) ? 'success' : 'warning') }}">
                    {{ trans()->has($statusKey) ? __($statusKey) : ucfirst($order->status) }}
                </span>
            </div>
            @if($prepaidBlocked)
                <div class="alert alert-warning">
                    <div>{{ __('admin.approve_receipt_before_order') }}</div>
                    @if($order->shipping_receipt && !auth()->user()->hasRole('delivery'))
                        <a class="alert-link d-inline-block mt-1" href="#payment-receipt">
                            {{ __('admin.review_receipt') }}
                        </a>
                    @endif
                </div>
            @endif
            <form action="{{ route('admin.orders.updateStatus', $order->id) }}" method="POST">
                @csrf
                @method('PUT')
                @if(auth()->user()->hasRole('delivery'))
                    <input type="hidden" name="status" value="delivered">
                    <button type="submit" class="btn btn-success w-100" @disabled($order->status === 'delivered' || $prepaidBlocked)>
                        {{ __('admin.mark_delivered') }}
                    </button>
                @else
                    <select name="status" class="form-select mb-3">
                        @foreach(['pending', 'accepted', 'ready', 'shipped', 'delivered', 'cancelled'] as $status)
                            <option value="{{ $status }}" @selected($order->status === $status) @disabled($prepaidBlocked && !in_array($status, ['pending', 'cancelled'], true))>
                                {{ __('admin.status_' . $status) }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary w-100">{{ __('admin.update_status') }}</button>
                @endif
            </form>
        </section>

        <section class="panel-card mb-4">
            <div class="panel-heading">
                <div>
                    <h3>{{ __('admin.delivery_and_payment') }}</h3>
                    <p>{{ __('admin.delivery_payment_hint') }}</p>
                </div>
            </div>
            <div class="info-list">
                <div>
                    <span>{{ __('admin.delivery_method') }}</span>
                    <strong>{{ trans()->has($deliveryKey) ? __($deliveryKey) : ucfirst(str_replace('_', ' ', $order->delivery_method)) }}</strong>
                </div>
                @if($order->delivery_method === 'qadmous')
                    <div><span>{{ __('admin.qadmous_governorate') }}</span><strong>{{ $order->qadmous_governorate ?: '-' }}</strong></div>
                    <div><span>{{ __('admin.qadmous_branch') }}</span><strong>{{ $order->qadmous_branch ?: '-' }}</strong></div>
                    <div><span>{{ __('admin.recipient') }}</span><strong>{{ $order->recipient_name ?: '-' }} · {{ $order->recipient_phone ?: '-' }}</strong></div>
                    <form method="POST" action="{{ route('admin.orders.updateTracking', $order->id) }}" class="mt-2">
                        @csrf
                        @method('PUT')
                        <label for="tracking_number" class="form-label">{{ __('admin.tracking_number') }}</label>
                        <div class="input-group">
                            <input id="tracking_number" name="tracking_number" value="{{ $order->tracking_number }}" class="form-control" placeholder="{{ __('admin.tracking_number') }}" required>
                            <button class="btn btn-outline-primary">{{ __('admin.save_tracking') }}</button>
                        </div>
                    </form>
                @elseif($order->pickup_location)
                    <div><span>{{ __('admin.pickup_location') }}</span><strong>{{ __('admin.' . $order->pickup_location) }}</strong></div>
                @endif

                @if($order->deliveryArea)
                    <div>
                        <span>{{ __('admin.delivery_area') }}</span>
                        <strong>
                            {{ app()->getLocale() === 'ar' ? $order->deliveryArea->name_ar : $order->deliveryArea->name_en }} · {{ $money($order->delivery_fee ?? 0) }}
                            @if($order->delivery_fee_usd !== null)
                                · {{ $usd($order->delivery_fee_usd) }}
                            @endif
                        </strong>
                    </div>
                @endif

                @if($order->deliveryUser)
                    <div><span>{{ __('admin.assigned_delivery') }}</span><strong>{{ $order->deliveryUser->name }}</strong></div>
                @endif

                <div><span>{{ __('admin.payment') }}</span><strong>{{ __($paymentKey) }}</strong></div>
                <div><span>{{ __('admin.payment_status') }}</span><strong>{{ __('admin.payment_status_' . ($order->payment_status ?: 'unpaid')) }}</strong></div>
                @if($requiresReceipt)
                    <div><span>{{ __('admin.receipt_status') }}</span><strong>{{ trans()->has($receiptStatusKey) ? __($receiptStatusKey) : $order->payment_receipt_status }}</strong></div>
                @endif
                @if($order->coupon)
                    <div><span>{{ __('admin.coupon') }}</span><strong>{{ $order->coupon->code }}</strong></div>
                @endif
            </div>
        </section>

        @unless(auth()->user()->hasRole('delivery'))
            <section id="payment-receipt" class="panel-card scroll-mt-3">
                @if($requiresReceipt)
                    <div class="panel-heading">
                        <div>
                            <h3>{{ __('admin.receipt') }}</h3>
                            <p>{{ __('admin.receipt_hint') }}</p>
                        </div>
                        <span class="status-pill {{ $order->payment_receipt_status === 'approved' ? 'success' : ($order->payment_receipt_status === 'rejected' ? 'danger' : 'warning') }}">
                            {{ trans()->has($receiptStatusKey) ? __($receiptStatusKey) : $order->payment_receipt_status }}
                        </span>
                    </div>
                    @if($order->shipping_receipt)
                        @php($receiptUrl = \App\Services\ProtectedFileUrl::make('order-receipt', $order->id, 'receipt', auth()->id()))
                        <button type="button" class="receipt-preview-button mb-3" data-bs-toggle="modal" data-bs-target="#paymentReceiptModal">
                            <img src="{{ $receiptUrl }}" alt="{{ __('admin.view_uploaded_receipt') }}" class="receipt-preview-image">
                            <span class="receipt-preview-overlay"><i class="fas fa-magnifying-glass-plus"></i>{{ __('admin.view_uploaded_receipt') }}</span>
                        </button>

                        <div class="modal fade" id="paymentReceiptModal" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-xl">
                                <div class="modal-content bg-dark border-0">
                                    <div class="modal-header border-0">
                                        <h5 class="modal-title text-white">{{ __('admin.receipt') }}</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('admin.close') }}"></button>
                                    </div>
                                    <div class="modal-body p-2 text-center receipt-zoom-stage">
                                        <img src="{{ $receiptUrl }}" alt="{{ __('admin.receipt') }}" class="img-fluid receipt-full-image" onclick="this.classList.toggle('is-zoomed')">
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                    @if(in_array($order->payment_receipt_status, ['pending', 'rejected'], true) && $order->shipping_receipt)
                        <div class="d-grid gap-2 mb-3">
                            <form action="{{ route('admin.orders.reviewReceipt', $order->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="decision" value="approve">
                                <button class="btn btn-success w-100"><i class="fas fa-check me-1"></i>{{ __('admin.approve_receipt') }}</button>
                            </form>
                            <form action="{{ route('admin.orders.reviewReceipt', $order->id) }}" method="POST">
                                @csrf
                                <input type="hidden" name="decision" value="reject">
                                <input name="reason" class="form-control mb-2" placeholder="{{ __('admin.receipt_rejection_reason') }}" required>
                                <button class="btn btn-outline-danger w-100"><i class="fas fa-times me-1"></i>{{ __('admin.reject_receipt') }}</button>
                            </form>
                        </div>
                    @endif
                    <form action="{{ route('admin.orders.uploadReceipt', $order->id) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="shipping_receipt" class="form-control mb-2" accept="image/*" required>
                        <button type="submit" class="btn btn-outline-primary w-100">
                            {{ $order->shipping_receipt ? __('admin.replace_receipt') : __('admin.upload_receipt') }}
                        </button>
                    </form>
                    @if($order->receipt_rejection_reason)
                        <div class="alert alert-danger mt-3 mb-0">{{ $order->receipt_rejection_reason }}</div>
                    @endif
                @else
                    <div class="notice-card"><i class="fas fa-receipt"></i><span>{{ __('admin.receipt_not_required') }}</span></div>
                @endif
            </section>
        @endunless
    </div>
</div>
@endsection

@if($order->shipping_latitude !== null && $order->shipping_longitude !== null)
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIINfQ3ynhHbQBrcZezA0u9+gJQG1MZbV6I=" crossorigin="">
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const element = document.getElementById('orderDeliveryMap');
                if (!element || typeof L === 'undefined') return;
                const latitude = @json((float) $order->shipping_latitude);
                const longitude = @json((float) $order->shipping_longitude);
                const map = L.map(element, { scrollWheelZoom: false }).setView([latitude, longitude], 16);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap',
                }).addTo(map);
                L.marker([latitude, longitude]).addTo(map)
                    .bindPopup(@json(app()->getLocale() === 'ar' ? 'موقع تسليم الطلب #' . $order->id : 'Delivery location for order #' . $order->id))
                    .openPopup();
                setTimeout(() => map.invalidateSize(), 150);
            });
        </script>
    @endpush
@endif
