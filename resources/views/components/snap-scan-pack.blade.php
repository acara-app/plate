@props(['allowance', 'placement'])

@php
    $locale = auth()->guest() ? request()->getPreferredLanguage(App\Utilities\LanguageUtil::keys()) : app()->getLocale();
    $copy = __('common.photo_plans.pack', [], $locale);
    $inline = $placement === 'result';
    $remaining = strtr(__('common.photo_plans.free.remaining_'.($allowance->remaining === 1 ? 'one' : 'other'), [], $locale), ['{{count}}' => (string) $allowance->remaining]);
    $action = $placement === 'wall' ? 'upgrade' : "upgrade('{$placement}')";
    $properties = $allowance->publicOfferProperties($placement);
@endphp

<div lang="{{ $locale }}" class="flex flex-col gap-3 text-center">
    @if ($inline)
        <div class="flex flex-col gap-1 text-balance">
            <h2 id="result-offer-heading" class="text-sm font-medium">{{ $copy['result']['heading'] }}</h2>
            <p class="text-xl font-semibold tracking-tight @max-3xs/meal:text-base">
                {{ __('common.photo_plans.pack.result.price', ['count' => App\Models\PlanPurchase::SCAN_PACK_SIZE, 'amount' => $copy['amount']], $locale) }}
            </p>
            <strong class="flex items-center justify-center gap-1 text-base font-semibold text-emerald-700 dark:text-emerald-400">
                <x-snap-result.icon name="check" class="size-4 shrink-0" stroke-width="2.5" />
                {{ $copy['result']['payment'] }}
            </strong>
            <p class="text-sm leading-snug text-foreground/80">{{ $copy['result']['terms'] }}</p>
        </div>
    @else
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
            <h2 class="text-2xl font-semibold tracking-tight text-balance">{{ $copy['heading'] }}</h2>
        @endunless
        <div class="flex flex-col gap-1">
            <p class="font-semibold text-balance">{{ $copy['price'] }}</p>
            <p class="text-sm leading-relaxed text-balance opacity-80">{{ $copy['terms'] }}</p>
        </div>
    @endif
    <x-snap-result.button
        wire:click="{{ $action }}"
        wire:loading.attr="disabled"
        wire:target="upgrade,save"
        x-on:click="window.acaraTrack?.('snap_to_track_upgrade_click', {{ Js::from($properties) }})"
        class="py-3 text-balance @max-3xs/meal:rounded-2xl @max-3xs/meal:px-[8px]"
    >
        {{ $copy['cta'] }}
    </x-snap-result.button>
    @error('checkout')
        <p role="alert" class="text-sm">{{ $message }}</p>
    @enderror
    @if ($inline && $allowance->mode === 'trial')
        @if ($allowance->exhausted)
            <p class="text-sm font-medium">{{ $copy['free_used'] }}</p>
        @else
            <div class="flex flex-col gap-1">
                <x-snap-result.button
                    variant="secondary"
                    :href="route('snap-to-track')"
                    aria-describedby="result-free-scans"
                    data-umami-event="snap_to_track_scan_again_click"
                    data-umami-event-placement="result"
                    class="py-3 text-balance @max-3xs/meal:flex-wrap @max-3xs/meal:rounded-2xl @max-3xs/meal:px-[8px]"
                >
                    <x-snap-result.icon name="camera" />
                    {{ $copy['result']['scan_again'] }}
                </x-snap-result.button>
                <p id="result-free-scans" class="text-sm font-medium">{{ $allowance->remaining === 1 ? $copy['result']['remaining'] : $remaining }}</p>
            </div>
        @endif
    @endif
    <a href="{{ route('pricing') }}" class="inline-flex min-h-11 items-center justify-center self-center rounded-lg px-2 text-sm font-medium underline underline-offset-4 focus-visible:ring-2">
        {{ $copy['pricing'] }}
    </a>
</div>
