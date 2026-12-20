@extends('layouts.frontend')

@section('meta_title', __('Commande confirmée') . ' #' . $order->order_number . ' — ' . setting('app_name', 'cameralik'))

@section('content')
<div style="background: #fafafa; padding: 48px 16px 72px; min-height: 74vh;">
    <div style="max-width: 660px; margin: 0 auto;">
        <div style="background: #ffffff; border: 1px solid #e5e7eb; border-top: 3px solid #e85a1b; border-radius: 12px; overflow: hidden;">

            {{-- Header --}}
            <div style="padding: 26px 32px; border-bottom: 1px solid #e5e7eb; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
                <div style="display: flex; align-items: center; gap: 14px;">
                    <span style="width: 40px; height: 40px; border-radius: 50%; background: #ecfdf5; border: 1px solid #a7f3d0; color: #059669; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas fa-check" style="font-size: 15px;"></i>
                    </span>
                    <div>
                        <h1 style="font-size: 19px; font-weight: 700; color: #111827; margin: 0 0 4px;">
                            {{ __('Commande confirmée') }}
                        </h1>
                        <span style="display: inline-block; font-size: 12px; font-weight: 600; color: #c2410c; background: #fff7ed; border: 1px solid #fed7aa; padding: 2px 9px; border-radius: 999px;">
                            {{ __('Commande') }} #{{ $order->order_number }}
                        </span>
                    </div>
                </div>
                <a href="{{ route('shop.index') }}"
                   style="font-size: 13px; font-weight: 600; color: #ffffff; text-decoration: none; padding: 9px 18px; border-radius: 8px; background: #e85a1b;">
                    {{ __('Continuer mes achats') }}
                </a>
            </div>

            {{-- Client Info --}}
            <div style="padding: 24px 32px; background: #f8fafc; border-bottom: 1px solid #e5e7eb;">
                <h2 style="font-size: 12.5px; font-weight: 700; color: #e85a1b; text-transform: uppercase; letter-spacing: 0.04em; margin: 0 0 14px;">
                    {{ __('Informations client') }}
                </h2>
                <div class="row g-3" style="font-size: 14px;">
                    <div class="col-sm-6">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 2px;">
                            <i class="fas fa-user me-1" style="color: #e85a1b;"></i> {{ __('Nom complet') }}
                        </div>
                        <div style="font-weight: 600; color: #111827;">{{ $order->customer_name }}</div>
                    </div>
                    <div class="col-sm-6">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 2px;">
                            <i class="fas fa-phone me-1" style="color: #e85a1b;"></i> {{ __('Téléphone') }}
                        </div>
                        <div style="font-weight: 600; color: #111827;">{{ $order->customer_phone }}</div>
                    </div>
                    @if($order->customer_email)
                    <div class="col-sm-6">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 2px;">
                            <i class="fas fa-envelope me-1" style="color: #e85a1b;"></i> {{ __('Email') }}
                        </div>
                        <div style="font-weight: 500; color: #111827; word-break: break-word;">{{ $order->customer_email }}</div>
                    </div>
                    @endif
                    <div class="{{ $order->customer_email ? 'col-sm-6' : 'col-12' }}">
                        <div style="font-size: 12px; color: #6b7280; margin-bottom: 2px;">
                            <i class="fas fa-location-dot me-1" style="color: #e85a1b;"></i> {{ __('Adresse de livraison') }}
                        </div>
                        <div style="font-weight: 500; color: #111827; line-height: 1.45;">
                            {{ $order->shipping_city }}@if($order->shipping_address) — {{ $order->shipping_address }}@endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- Products & Total --}}
            <div style="padding: 24px 32px 28px;">
                <h2 style="font-size: 12.5px; font-weight: 700; color: #e85a1b; text-transform: uppercase; letter-spacing: 0.04em; margin: 0 0 8px;">
                    {{ __('Produits') }}
                </h2>
                <div>
                    @foreach($order->items as $item)
                    <div style="display: flex; align-items: center; gap: 14px; padding: 14px 0; {{ !$loop->last ? 'border-bottom: 1px solid #f3f4f6;' : '' }}">
                        <img src="{{ $item->product_image }}"
                             alt="{{ $item->product_name }}"
                             width="48" height="48"
                             style="width: 48px; height: 48px; object-fit: contain; background: #fff; border: 1px solid #e5e7eb; border-radius: 6px; padding: 2px; flex-shrink: 0;"
                             onerror="this.onerror=null; this.src='{{ asset('images/camera/cat_cameras.jpg') }}';">
                        <div style="flex: 1 1 auto; min-width: 0;">
                            <div style="font-size: 14px; font-weight: 600; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                {{ $item->product_name }}
                            </div>
                            <div style="font-size: 12.5px; color: #6b7280; margin-top: 2px;">
                                @if(!empty($item->variant_name))
                                    <span>{{ $item->variant_name }} · </span>
                                @endif
                                <span>{{ __('Qté') }} : {{ $item->quantity }} × {{ currency($item->price) }}</span>
                            </div>
                        </div>
                        <div style="font-size: 14px; font-weight: 600; color: #111827; flex-shrink: 0;">
                            {{ currency($item->price * $item->quantity) }}
                        </div>
                    </div>
                    @endforeach
                </div>

                <div style="display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; margin-top: 14px; border-radius: 8px; background: #fff7ed; border: 1px solid #fed7aa;">
                    <span style="font-size: 15px; font-weight: 600; color: #111827;">{{ __('Total') }}</span>
                    <span style="font-size: 19px; font-weight: 700; color: #c2410c;">{{ $order->formatted_total }}</span>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
