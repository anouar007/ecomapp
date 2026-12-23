<div class="solina-minicart-footer" id="miniCartFooter">
    <div class="solina-minicart-subtotal">
        <span>{{ __('Sous-total') }}</span>
        <strong id="mini-cart-total">{{ currency($total) }}</strong>
    </div>
    <p class="solina-minicart-note">{{ __('Paiement à la livraison partout au Maroc') }}</p>
    <div class="d-grid gap-2">
        <a href="{{ route('checkout.index') }}" class="solina-btn-primary w-100 justify-content-between">
            <span>{{ __('Finaliser ma commande') }}</span>
            <i class="fas {{ app()->getLocale() === 'ar' ? 'fa-arrow-left' : 'fa-arrow-right' }}" aria-hidden="true"></i>
        </a>
        <a href="{{ route('cart.index') }}" class="solina-btn-outline w-100 justify-content-center">
            {{ __('Voir mon panier') }}
        </a>
    </div>
</div>
