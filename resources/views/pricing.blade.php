@php
$prices = collect($plans)->map(fn (App\Enums\PhotoPlan $plan): string => $plan->productName().' costs '.$plan->formattedMonthlyPrice().' a month')->join(', ', ' and ');
$freeScansLabel = $freeScans === 1 ? '1 free scan' : $freeScans.' free scans';
$pack = __('common.photo_plans.pack');
$packUrl = route('checkout.subscription', ['plan' => 'scan-pack']);
$packSummary = $showPack ? ' You can buy 15 more scans for US$1.99 with a single payment.' : '';
$columns = 1 + (int) $showPack + count($plans);
$freeFeatures = (array) __('common.photo_plans.free.features');
$faqs = [
    ['question' => 'How much does Acara Plate cost?', 'answer' => "Photo tracking is free to try with {$freeScansLabel} in total, with no signup and no card.{$packSummary} For monthly plans, {$prices}."],
    ['question' => 'What counts as a free scan?', 'answer' => "Each successful meal photo analysis uses one free scan. You get {$freeScansLabel} in total, with no daily reset."],
    ['question' => 'What happens after my free scans?', 'answer' => 'You can still save the meals you scanned to your food log with a free account. To keep scanning, '.($showPack ? 'buy a one-time pack or choose a monthly plan.' : 'choose a monthly plan.')],
    ['question' => 'What is the difference between Starter and Snap Pro?', 'answer' => "Both include meal scans, chat with your AI health coach and meal plans, with a fresh AI allowance every day. Snap Pro gives you 10× Starter's daily allowance, for people who scan every meal and chat a lot."],
    ['question' => 'Can I cancel anytime?', 'answer' => 'Yes. Monthly plans renew until you cancel in Billing settings. There are no overage charges.'],
    ['question' => 'Is there a yearly plan?', 'answer' => 'Not right now. Starter and Snap Pro are monthly plans.'],
    ['question' => 'Do I need an account before I pay?', 'answer' => 'No. You can check out first and set up your account afterwards.'],
    ['question' => 'Is the iPhone app included?', 'answer' => 'Yes. Acara Health Sync for iPhone and iPad is free to download. It scans meals into the same food log and brings in your Apple Health data.'],
    [
        'question' => 'Can I run Acara Plate myself?',
        'answer' => 'Yes. Acara Plate is open source and free to self-host on your own server. You pay only for your hosting and AI provider.',
        'guide' => ['route' => 'self-host', 'label' => 'Read the Acara Plate self-hosting guide'],
    ],
];
$offers = [
    ['name' => 'Free scans', 'price' => '0', 'url' => route('snap-to-track')],
    ...($showPack ? [[
        'name' => $pack['name'],
        'price' => number_format(App\Models\PlanPurchase::SCAN_PACK_CENTS / 100, 2, '.', ''),
        'url' => $packUrl,
    ]] : []),
    ...array_map(fn (App\Enums\PhotoPlan $plan): array => [
        'name' => $plan->productName(),
        'price' => number_format($plan->monthlyPriceCents() / 100, 2, '.', ''),
        'url' => route('checkout.subscription', ['plan' => $plan->value]),
    ], $plans),
];
@endphp

@section('title', 'Pricing | Meal Scans, Starter and Snap Pro | Acara Plate')
@section('meta_description', "Acara Plate pricing: {$freeScansLabel} with no signup.{$packSummary} For monthly plans, {$prices}.")

<x-default-layout class="marketing market-reading">
    <x-json-ld.web-page
        name="Acara Plate pricing"
        description="Free photo calorie scans with no signup.{{ $packSummary }} Compare monthly plans."
        date-modified="2026-12-19"
        :faqs="$faqs"
        :offers="$offers"
    />
    <div class="market-story mx-auto my-16 max-w-7xl px-6 lg:px-8">
        <div class="prose prose-slate dark:prose-invert mx-auto max-w-4xl">
            <h1>Pricing</h1>
            <p class="lead">
                Try <x-snap-link location="pricing_intro">Snap to Track</x-snap-link> with {{ $freeScansLabel }} in total. No signup or card required.
                @if ($showPack)
                    Add 15 scans for US$1.99 once, or choose a monthly plan.
                @else
                    Compare monthly plans below.
                @endif
            </p>
        </div>

        <div @class(['mx-auto mt-7 grid gap-5 sm:mt-10 sm:grid-cols-2', 'max-w-6xl lg:grid-cols-4' => $columns === 4, 'max-w-5xl md:grid-cols-3' => $columns === 3, 'max-w-3xl' => $columns === 2])>
            <section aria-labelledby="plan-free" class="market-hero flex flex-col rounded-3xl border border-slate-200 p-5 sm:p-6">
                <h2 id="plan-free" class="text-lg font-semibold text-slate-900 dark:text-white">{{ __('common.photo_plans.free.name') }}</h2>
                <p class="mt-4 text-4xl font-bold tracking-tight text-slate-900 dark:text-white">{{ __('common.photo_plans.free.price') }}</p>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ $freeScansLabel }} in total · No daily reset</p>
                <ul role="list" class="-mx-5 mt-3 flex-1 divide-y divide-slate-200 text-sm sm:mx-0 sm:space-y-3 sm:divide-none">
                    @foreach ($freeFeatures as $feature)
                        <li class="flex items-center gap-2"><span aria-hidden="true" class="market-list-icon grid size-7 shrink-0 place-items-center rounded-full bg-breeze-50 font-semibold text-breeze-900">✓</span><span>{{ $feature }}</span></li>
                    @endforeach
                </ul>
                <a
                    href="{{ route('snap-to-track') }}"
                    data-umami-event="snap_to_track_cta_click"
                    data-umami-event-location="pricing_free"
                    class="market-action market-action-secondary mt-8"
                ><span>Try Snap to Track free</span></a>
            </section>

            @if ($showPack)
                <section aria-labelledby="plan-scan-pack" class="flex flex-col rounded-3xl border border-breeze-700 bg-white p-5 sm:p-6">
                    <h2 id="plan-scan-pack" class="text-lg font-semibold text-slate-900">{{ $pack['name'] }}</h2>
                    <p class="mt-4 flex flex-wrap items-baseline gap-x-2">
                        <span class="text-4xl font-bold tracking-tight text-slate-900">{{ $pack['amount'] }}</span>
                        <span class="text-sm text-slate-600">{{ $pack['once'] }}</span>
                    </p>
                    <p class="mt-2 text-sm text-slate-600">{{ $pack['description'] }}</p>
                    <ul role="list" class="-mx-5 mt-3 flex-1 divide-y divide-slate-200 text-sm sm:mx-0 sm:space-y-3 sm:divide-none">
                        @foreach ($pack['features'] as $feature)
                            <li class="flex items-center gap-2"><span aria-hidden="true" class="market-list-icon grid size-7 shrink-0 place-items-center rounded-full bg-breeze-50 font-semibold text-breeze-900">✓</span><span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                    <a href="{{ $packUrl }}" data-umami-event="pricing_plan_click" data-umami-event-plan="scan-pack" class="market-action mt-8"><span>{{ $pack['cta'] }}</span></a>
                </section>
            @endif

            @foreach ($plans as $plan)
                <section aria-labelledby="plan-{{ $plan->value }}" class="flex flex-col rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                    <h2 id="plan-{{ $plan->value }}" class="text-lg font-semibold text-slate-900 dark:text-white">{{ $plan->productName() }}</h2>
                    <p class="mt-4 flex items-baseline gap-1">
                        <span class="text-4xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $plan->formattedMonthlyPrice() }}</span>
                        <span class="text-sm text-slate-600 dark:text-slate-400">/month</span>
                    </p>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ __('common.photo_plans.'.$plan->value.'.description') }}</p>
                    <ul role="list" class="-mx-5 mt-3 flex-1 divide-y divide-slate-200 text-sm sm:mx-0 sm:space-y-3 sm:divide-none">
                        @foreach ((array) __('common.photo_plans.'.$plan->value.'.features') as $feature)
                            <li class="flex items-center gap-2"><span aria-hidden="true" class="market-list-icon grid size-7 shrink-0 place-items-center rounded-full bg-breeze-50 font-semibold text-breeze-900">✓</span><span>{{ $feature }}</span></li>
                        @endforeach
                    </ul>
                    <a
                        href="{{ route('checkout.subscription', ['plan' => $plan->value]) }}"
                        data-umami-event="pricing_plan_click"
                        data-umami-event-plan="{{ $plan->value }}"
                        class="market-action mt-8"
                    ><span>Get {{ $plan->productName() }}</span></a>
                </section>
            @endforeach
        </div>

        <div class="prose prose-slate dark:prose-invert mx-auto mt-16 max-w-4xl">
            <h2>Pricing questions</h2>
            @foreach ($faqs as $faq)
                <h3>{{ $faq['question'] }}</h3>
                <p>
                    {{ $faq['answer'] }}
                    @isset($faq['guide'])
                        <a href="{{ route($faq['guide']['route']) }}">{{ $faq['guide']['label'] }}</a>.
                    @endisset
                </p>
            @endforeach

            <p>
                Comparing apps? See <a href="{{ route('snap-to-track-vs-cal-ai') }}">Snap to Track vs Cal AI</a> and our list of <a href="{{ route('cal-ai-alternatives') }}">Cal AI alternatives</a>.
            </p>

            <p class="text-sm">Prices in US dollars. Last updated: December 19, 2026.</p>
        </div>
    </div>
    <x-footer />
</x-default-layout>
