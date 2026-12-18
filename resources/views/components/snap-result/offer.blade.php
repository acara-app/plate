@props(['allowance', 'offer' => null, 'resultKey', 'headlineArm' => null, 'calories' => null, 'locale' => null])

@php
    $copy = __('common.photo_plans.offer', [], $locale);
    $properties = $allowance->publicOfferProperties('result');
    if ($headlineArm !== null) {
        $properties['headline_arm'] = $headlineArm;
    }
@endphp

@if ($offer !== null)
    <section
        lang="{{ $locale ?? app()->getLocale() }}"
        aria-labelledby="result-offer-heading"
        x-data="{ cardSeen: false }"
        x-intersect.once="cardSeen = true; window.acaraTrackOnce?.('snap_to_track_offer_viewed', @js($properties), @js('result:'.$resultKey)); $wire.offerViewed('result')"
        class="flex flex-col gap-5 rounded-[1.75rem] bg-card p-5 sm:p-6"
    >
        <div class="flex flex-col gap-2">
            @if ($allowance->exhausted)
                <p class="self-start rounded-full bg-muted px-3 py-1.5 text-xs font-medium text-muted-foreground">{{ __('common.photo_plans.free.used', [], $locale) }}</p>
            @endif
            <h2 id="result-offer-heading" class="text-2xl font-semibold tracking-tight text-balance">
                {{ $headlineArm === App\Services\Billing\SnapHeadlineExperiment::PERSONALIZED ? __('common.photo_plans.offer.calorie_heading', ['calories' => $calories], $locale) : $copy['heading'] }}
            </h2>
            <p class="text-sm leading-relaxed text-muted-foreground">{{ $copy['save_note'] }}</p>
        </div>

        <ul class="flex flex-col gap-3">
            @foreach ($copy['benefits'] as $benefit)
                <li class="flex items-start gap-3 text-sm">
                    <span aria-hidden="true" class="mt-px flex size-5 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                        <x-snap-result.icon name="check" class="size-3.5" stroke-width="3" />
                    </span>
                    <span>{{ $benefit }}</span>
                </li>
            @endforeach
        </ul>

        <div
            x-intersect:enter="actionsOnScreen.offer = true"
            x-intersect:leave="actionsOnScreen.offer = false"
            class="flex flex-col gap-2"
        >
            <p id="result-offer-price" class="text-center text-sm font-semibold">
                {{ $offer->name }} · {{ $offer->formattedPrice }}{{ __('common.checkout_subscription.per_month', [], $locale) }}
            </p>
            <x-snap-result.button
                aria-describedby="result-offer-price result-offer-renewal"
                variant="plan"
                wire:loading.attr="disabled"
                wire:target="save,upgrade,signInForPlan"
                x-on:click="$wire.upgrade('result', cardSeen); window.acaraTrack?.('snap_to_track_upgrade_click', {{ Js::from($properties) }})"
            >
                {{ $copy['start_tracking'] }}
            </x-snap-result.button>
            @error('checkout')
                <p role="alert" class="text-center text-sm text-destructive">{{ $message }}</p>
            @enderror
            <div class="flex flex-col gap-1 text-center leading-relaxed">
                <p id="result-offer-renewal" class="text-xs text-muted-foreground">{{ $copy['renewal'] }}</p>
                @guest
                    <p class="text-sm font-medium">{{ $copy['no_account'] }}</p>
                @endguest
            </div>
            @guest
                <button
                    type="button"
                    wire:click="signInForPlan"
                    wire:loading.attr="disabled"
                    wire:target="save,upgrade,signInForPlan"
                    class="inline-flex min-h-11 touch-manipulation items-center justify-center self-center rounded-full px-3 text-sm font-medium text-primary transition duration-150 ease-out outline-none select-none [-webkit-touch-callout:none] focus-visible:ring-[3px] focus-visible:ring-ring/50 active:scale-[0.97] disabled:pointer-events-none disabled:opacity-50 motion-reduce:transition-none motion-reduce:active:scale-100"
                >
                    {{ $copy['login'] }}
                </button>
            @endguest
            <button
                type="button"
                wire:click="save('register')"
                wire:loading.attr="disabled"
                wire:target="save,upgrade,signInForPlan"
                x-on:click="window.acaraTrack?.('snap_to_track_save_click', { source: 'public_snap_to_track', placement: 'result', auth_path: 'register' })"
                class="inline-flex min-h-11 touch-manipulation items-center justify-center self-center rounded-full px-3 text-sm font-medium transition duration-150 ease-out outline-none select-none hover:bg-muted focus-visible:ring-[3px] focus-visible:ring-ring/50 active:scale-[0.97] disabled:pointer-events-none disabled:opacity-50 motion-reduce:transition-none motion-reduce:active:scale-100"
            >
                {{ $copy['save_free'] }}
            </button>
        </div>
    </section>
@endif
