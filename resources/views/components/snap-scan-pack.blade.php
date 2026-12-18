@props(['allowance', 'placement'])

@php
    $locale = auth()->guest() ? request()->getPreferredLanguage(App\Utilities\LanguageUtil::keys()) : app()->getLocale();
    $copy = __('common.photo_plans.pack', [], $locale);
    $remaining = strtr(__('common.photo_plans.free.remaining_'.($allowance->remaining === 1 ? 'one' : 'other'), [], $locale), ['{{count}}' => (string) $allowance->remaining]);
    $action = $placement === 'wall' ? 'upgrade' : "upgrade('{$placement}')";
    $properties = $allowance->publicOfferProperties($placement);
@endphp

<div lang="{{ $locale }}" class="flex flex-col gap-3 text-center">
    @if ($allowance->mode === 'trial')
        @if ($allowance->exhausted)
            <p class="text-sm font-medium">{{ $copy['free_used'] }}</p>
        @else
            <div class="flex flex-col gap-2 border-b pb-4">
                <p class="text-sm font-medium">{{ $remaining }}</p>
                <x-snap-result.button variant="secondary" :href="route('snap-to-track')" data-umami-event="snap_to_track_scan_again_click" :data-umami-event-placement="$placement" class="py-3 text-balance">
                    <x-snap-result.icon name="camera" />
                    {{ __('common.photo_plans.offer.first_scan.scan_again', [], $locale) }}
                </x-snap-result.button>
            </div>
        @endif
    @endif
    @unless ($placement === 'result_bar')
        <h2 @if ($placement === 'result') id="result-offer-heading" @endif class="text-2xl font-semibold tracking-tight text-balance">{{ $copy['heading'] }}</h2>
    @endunless
    <div class="flex flex-col gap-1">
        <p class="font-semibold text-balance">{{ $copy['price'] }}</p>
        <p class="text-sm leading-relaxed text-balance opacity-80">{{ $copy['terms'] }}</p>
    </div>
    <x-snap-result.button
        wire:click="{{ $action }}"
        wire:loading.attr="disabled"
        wire:target="upgrade,save"
        x-on:click="window.acaraTrack?.('snap_to_track_upgrade_click', {{ Js::from($properties) }})"
        class="py-3 text-balance"
    >
        {{ $copy['cta'] }}
    </x-snap-result.button>
    @error('checkout')
        <p role="alert" class="text-sm">{{ $message }}</p>
    @enderror
    <a href="{{ route('pricing') }}" class="inline-flex min-h-11 items-center justify-center self-center rounded-lg px-2 text-sm font-medium underline underline-offset-4 focus-visible:ring-2">
        {{ $copy['pricing'] }}
    </a>
</div>
