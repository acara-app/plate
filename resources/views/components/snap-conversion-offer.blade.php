@props(['allowance', 'placement'])

@php
    $properties = $allowance->publicOfferProperties($placement);
    $locale = auth()->guest() ? request()->getPreferredLanguage(App\Utilities\LanguageUtil::keys()) : app()->getLocale();
@endphp

<article
    @if ($allowance->offersScanPack())
        x-data x-intersect.once="window.acaraTrackOnce?.('snap_to_track_offer_viewed', @js($properties), @js($placement.':'.$allowance->mode.':'.$allowance->used.':'.$allowance->resetsAt)); $wire.offerViewed()"
    @endif
    class="flex flex-col gap-4 rounded-[2rem] bg-white/10 p-6 text-center text-white"
>
    <p class="text-sm font-medium text-primary">{{ __('common.photo_plans.'.($allowance->mode === 'linked' ? 'pack.login' : 'offer.limit_heading'), [], $locale) }}</p>
    @if ($allowance->offersScanPack())
        <x-snap-scan-pack :allowance="$allowance" :placement="$placement" />
    @endif
    @guest
        <button type="button" wire:click="continueInApp('login')" class="min-h-11 touch-manipulation rounded-full text-sm font-medium underline underline-offset-4 outline-none focus-visible:ring-[3px] focus-visible:ring-white/70">{{ __('common.photo_plans.offer.login', [], $locale) }}</button>
    @endguest
</article>
