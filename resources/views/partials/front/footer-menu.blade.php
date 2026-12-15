<ul class="mt-3 space-y-1 text-sm">
    <li><a href="{{ route('front.home') }}" wire:navigate class="footer-tautan inline-flex min-h-[44px] items-center">{{ __('site.nav.home') }}</a></li>
    <li><a href="{{ route('front.products.index') }}" wire:navigate class="footer-tautan inline-flex min-h-[44px] items-center">{{ __('site.nav.products') }}</a></li>
    <li><a href="{{ route('front.gallery') }}" wire:navigate class="footer-tautan inline-flex min-h-[44px] items-center">{{ __('site.nav.gallery') }}</a></li>
    <li><a href="{{ route('front.liked') }}" wire:navigate class="footer-tautan inline-flex min-h-[44px] items-center">{{ __('site.nav.liked') }}</a></li>
    <li><a href="{{ route('front.about') }}" wire:navigate class="footer-tautan inline-flex min-h-[44px] items-center">{{ __('site.nav.about') }}</a></li>
    <li><a href="{{ route('front.contact') }}" wire:navigate class="footer-tautan inline-flex min-h-[44px] items-center">{{ __('site.nav.contact') }}</a></li>
    <li><a href="{{ route('front.track') }}" wire:navigate class="footer-tautan inline-flex min-h-[44px] items-center">{{ __('site.order.track') }}</a></li>
</ul>
