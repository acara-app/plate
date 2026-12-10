@section('title', 'Acara Health Sync — Apple Health to Your Plate Dashboard | Now on the App Store')
@section('meta_description', 'Now on the App Store. Acara Health Sync pipes your Apple Health data into Plate with AES-256-GCM end-to-end encryption — glucose, weight, sleep, activity, and 100+ other types, all automatic.')
@section('meta_keywords', 'apple health sync, ios health companion, encrypted health data, health data sync, glucose sync, acara plate')

@section('head')
    <x-json-ld.health-sync />
@endsection

<x-default-layout class="marketing">
    <div class="min-h-screen bg-white text-black">
        <x-tools-header />

        <div class="px-4 py-8 md:py-12">
            {{-- Editorial breadcrumbs --}}
            <nav aria-label="Breadcrumb" class="mx-auto flex max-w-7xl items-center gap-2 font-mono text-[11px] uppercase tracking-[0.14em] text-slate-600 lg:px-8">
                <a href="/" aria-label="Home" class="inline-flex items-center transition hover:text-black">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="size-3.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                </a>
                <span aria-hidden="true">›</span>
                <a href="{{ route('tools.index') }}" class="transition hover:text-black">Tools</a>
                <span aria-hidden="true">›</span>
                <span aria-current="page" class="text-black">Health Sync</span>
            </nav>

            {{-- Hero --}}
            <header class="market-hero mx-auto mt-6 max-w-7xl rounded-3xl px-5 py-7 sm:p-10">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/70 px-3 py-1.5">
                    <span class="relative flex size-1.5" aria-hidden="true">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-breeze-800 opacity-75"></span>
                        <span class="relative inline-flex size-1.5 rounded-full bg-breeze-800"></span>
                    </span>
                    <span class="font-mono text-[10px] uppercase tracking-[0.18em] text-black">Now on the App Store</span>
                </div>

                <h1 class="speakable-intro mt-5 max-w-5xl text-balance font-bold text-[clamp(40px,5vw,72px)] leading-[1.02] tracking-[-0.02em] text-black">
                    Stop reading your health data.<br class="hidden sm:block"> Start analyzing it.
                </h1>
                <p class="speakable-intro mt-4 max-w-2xl text-base leading-relaxed text-black sm:text-lg">
                    Acara Health Sync pipes every HealthKit metric into your Plate instance — encrypted on your phone, decrypted only by you.
                </p>

                {{-- Trust chips --}}
                <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 font-mono text-[11px] uppercase tracking-[0.16em] text-slate-600">
                    <li class="inline-flex items-center gap-2">
                        <span class="size-1.5 bg-breeze-800" aria-hidden="true"></span>
                        End-to-End Encrypted
                    </li>
                    <li class="inline-flex items-center gap-2">
                        <span class="size-1.5 bg-breeze-800" aria-hidden="true"></span>
                        100+ health types
                    </li>
                    <li class="inline-flex items-center gap-2">
                        <span class="size-1.5 bg-breeze-800" aria-hidden="true"></span>
                        Open source
                    </li>
                </ul>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <x-app-store-badge size="lg" />
                    <a
                        href="{{ route('health-sync.setup') }}"
                        class="market-action market-action-secondary"
                    >
                        <span>See the 5-minute setup</span>
                        <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </a>
                </div>
                <p class="mt-3 font-mono text-[10px] uppercase tracking-[0.18em] text-slate-600">
                    Free · iPhone on iOS {{ config('acara.health_sync.minimum_ios_version') }} or later
                </p>
            </header>

            {{-- Data Flow Diagram --}}
            <section class="mx-auto mt-20 max-w-7xl lg:px-8" aria-labelledby="dataflow-heading">
                <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-600">The path your data takes</p>
                <h2 id="dataflow-heading" class="mt-3 font-bold text-2xl leading-tight tracking-[-0.02em] text-black sm:text-3xl">
                    Phone &rarr; encrypted tunnel &rarr; Acara.
                </h2>

                <div class="mt-8 grid gap-3 lg:grid-cols-[1fr_auto_1fr_auto_1fr] lg:items-stretch lg:gap-4">
                    {{-- Apple Health Node --}}
                    <article class="border border-slate-200 bg-breeze-50 p-5 sm:p-6">
                        <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-600">Source</p>
                        <div class="mt-3 flex items-baseline gap-3">
                            <svg class="size-7 text-breeze-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                            <p class="font-bold text-lg leading-tight tracking-[-0.01em] text-black">Apple Health</p>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed text-black">Your iPhone's HealthKit store — the home for everything your Watch, scale, and CGM already feed in.</p>
                    </article>

                    {{-- Arrow 1 --}}
                    <div class="flex flex-row items-center justify-center gap-2 py-2 lg:flex-col lg:py-0">
                        <span class="h-px w-8 bg-breeze-800 lg:hidden" aria-hidden="true"></span>
                        <span class="hidden h-8 w-px bg-breeze-800 lg:block" aria-hidden="true"></span>
                        <span class="border border-breeze-700 px-2 py-0.5 font-mono text-[10px] uppercase tracking-[0.16em] text-breeze-800">reads</span>
                        <span class="h-px w-8 bg-breeze-800 lg:hidden" aria-hidden="true"></span>
                        <span class="hidden h-8 w-px bg-breeze-800 lg:block" aria-hidden="true"></span>
                    </div>

                    {{-- Health Sync Node (highlighted) --}}
                    <article class="border-2 border-breeze-900 bg-breeze-100 p-5 sm:p-6">
                        <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-breeze-800">Bridge</p>
                        <div class="mt-3 flex items-baseline gap-3">
                            <svg class="size-7 text-black" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                            <p class="font-bold text-lg leading-tight tracking-[-0.01em] text-black">Health Sync</p>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed text-black">A lightweight iOS app. Encrypts each sample with AES-256-GCM before it ever leaves the device.</p>
                    </article>

                    {{-- Arrow 2 --}}
                    <div class="flex flex-row items-center justify-center gap-2 py-2 lg:flex-col lg:py-0">
                        <span class="h-px w-8 bg-breeze-800 lg:hidden" aria-hidden="true"></span>
                        <span class="hidden h-8 w-px bg-breeze-800 lg:block" aria-hidden="true"></span>
                        <span class="border border-breeze-700 px-2 py-0.5 font-mono text-[10px] uppercase tracking-[0.16em] text-breeze-800">sends</span>
                        <span class="h-px w-8 bg-breeze-800 lg:hidden" aria-hidden="true"></span>
                        <span class="hidden h-8 w-px bg-breeze-800 lg:block" aria-hidden="true"></span>
                    </div>

                    {{-- Plate Node --}}
                    <article class="border border-slate-200 bg-breeze-50 p-5 sm:p-6">
                        <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-600">Destination</p>
                        <div class="mt-3 flex items-baseline gap-3">
                            <span class="text-2xl leading-none" role="img" aria-label="strawberry">🍓</span>
                            <p class="font-bold text-lg leading-tight tracking-[-0.01em] text-black">Acara Plate</p>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed text-black">Your Plate instance decrypts each sample with your private key and stores it in your dashboard.</p>
                    </article>
                </div>
            </section>

            {{-- Why does this exist? --}}
            <section class="mx-auto mt-24 max-w-7xl lg:px-8">
                <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-600">Why this exists</p>
                <h2 class="mt-4 max-w-3xl font-bold text-[clamp(28px,3.4vw,44px)] leading-[1.05] tracking-[-0.02em] text-black">
                    Apple Health doesn't have an API. So we built the bridge.
                </h2>

                <div class="mt-10 grid border-t border-slate-200 sm:grid-cols-3 sm:divide-x sm:divide-slate-200">
                    @foreach ([
                        ['letter' => 'A', 'title' => 'Apple Health has no API', 'desc' => "Web apps can't talk to HealthKit. It's an iOS-only sandbox. That's a problem if your nutrition platform lives in a browser."],
                        ['letter' => 'B', 'title' => 'So we built a bridge', 'desc' => 'Health Sync is a lightweight iOS app that reads your HealthKit data and securely relays it to Plate. Think of it as a one-way encrypted tunnel.'],
                        ['letter' => 'C', 'title' => 'Smarter meal plans, automatically', 'desc' => "When Plate's AI has your real activity, sleep, glucose, and vitals, it stops guessing and starts personalizing. Better data means better plans."],
                    ] as $step)
                        <article class="border-b border-slate-200 px-2 pt-8 pb-10 last:border-b-0 sm:border-b-0 sm:px-7">
                            <div class="font-bold text-5xl italic leading-none text-breeze-800">{{ $step['letter'] }}</div>
                            <h3 class="mt-4 font-bold text-xl leading-tight tracking-[-0.01em] text-black">{{ $step['title'] }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-black">{{ $step['desc'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>

            {{-- What Can You Sync? --}}
            <section class="mx-auto mt-24 max-w-7xl lg:px-8">
                <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-600">What you can sync</p>
                <h2 class="mt-4 max-w-3xl font-bold text-[clamp(28px,3.4vw,44px)] leading-[1.05] tracking-[-0.02em] text-black">
                    Eleven categories from Apple Health.
                </h2>
                <p class="mt-5 max-w-3xl text-base leading-relaxed text-black">
                    You pick exactly what to share — nothing syncs without your say-so.
                </p>

                @php
                    $syncCategories = [
                        ['name' => 'Glucose', 'detail' => 'Blood Glucose'],
                        ['name' => 'Vitals', 'detail' => 'Heart Rate, HRV, Blood Pressure, SpO2'],
                        ['name' => 'Body', 'detail' => 'Weight, BMI, Body Fat %, Height'],
                        ['name' => 'Activity', 'detail' => 'Steps, Active Energy, Exercise, Workouts'],
                        ['name' => 'Mobility', 'detail' => 'VO2 Max, Walking Speed, 6-Min Walk'],
                        ['name' => 'Sleep', 'detail' => 'Time in Bed, REM, Deep, Core Sleep'],
                        ['name' => 'Nutrition', 'detail' => 'Calories, Carbs, Protein, Fat, Fiber'],
                        ['name' => 'Reproductive Health', 'detail' => 'Menstrual Flow, Basal Temp, Ovulation'],
                        ['name' => 'Hearing', 'detail' => 'Environmental Audio, Headphone Levels'],
                        ['name' => 'Mindfulness', 'detail' => 'Mindful Minutes, Time in Daylight'],
                        ['name' => 'Medications', 'detail' => 'Medication Logs'],
                    ];
                @endphp

                <div class="mt-10 grid border-t border-slate-200 sm:grid-cols-2 sm:divide-x sm:divide-slate-200 lg:grid-cols-3">
                    @foreach ($syncCategories as $i => $category)
                        <article class="border-b border-slate-200 px-2 py-6 sm:px-6 sm:py-7 {{ ($category['comingSoon'] ?? false) ? 'opacity-60' : '' }}">
                            <div class="flex items-baseline justify-between gap-3">
                                <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-breeze-800">
                                    {{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}
                                </p>
                                @if ($category['comingSoon'] ?? false)
                                    <span class="font-mono text-[10px] uppercase tracking-[0.16em] text-slate-600">Coming soon</span>
                                @endif
                            </div>
                            <h3 class="mt-2 font-bold text-lg leading-tight tracking-[-0.01em] text-black">
                                {{ $category['name'] }}
                            </h3>
                            <p class="mt-2 text-sm leading-relaxed text-black">{{ $category['detail'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>

            <div class="mx-auto mt-24 max-w-7xl lg:px-8">
                <x-snap-promo heading="See what you ate alongside your glucose readings." location="health_sync">
                    Snap a meal photo for an estimate of calories, carbs, protein, and fat with our <x-snap-link location="health_sync">AI calorie estimator</x-snap-link>. Use your meal log alongside glucose readings to look for patterns.
                </x-snap-promo>
            </div>

            {{-- Security --}}
            <section class="mx-auto mt-24 max-w-7xl lg:px-8">
                <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-600">Security</p>
                <h2 class="mt-4 max-w-3xl font-bold text-[clamp(28px,3.4vw,44px)] leading-[1.05] tracking-[-0.02em] text-black">
                    We took the paranoid approach.
                </h2>
                <p class="mt-5 max-w-3xl text-base leading-relaxed text-black">
                    Your health data is encrypted before it ever leaves your phone. Three layers, three different protections.
                </p>

                <div class="mt-10 grid border-t border-slate-200 sm:grid-cols-3 sm:divide-x sm:divide-slate-200">
                    @foreach ([
                        [
                            'kicker' => 'Layer 1',
                            'title' => 'End-to-end encryption',
                            'body' => 'Every sample is encrypted on your iPhone using <strong class="font-bold text-black">AES-256-GCM</strong> before it leaves the device. The server only sees ciphertext in transit.',
                        ],
                        [
                            'kicker' => 'Layer 2',
                            'title' => 'Hardware-level key storage',
                            'body' => 'Your API token and encryption key live in the <strong class="font-bold text-black">iOS Keychain</strong>, backed by the Secure Enclave — the same hardware vault that protects Face ID.',
                        ],
                        [
                            'kicker' => 'Layer 3',
                            'title' => 'One token, one device',
                            'body' => 'Each device gets its own <strong class="font-bold text-black">Sanctum API token</strong> with a single permission: push health data. Revoke it any time from Settings.',
                        ],
                    ] as $layer)
                        <article class="border-b border-slate-200 px-2 pt-8 pb-10 last:border-b-0 sm:border-b-0 sm:px-7">
                            <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-breeze-800">{{ $layer['kicker'] }}</p>
                            <h3 class="mt-3 font-bold text-xl leading-tight tracking-[-0.01em] text-black">{{ $layer['title'] }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-black">{!! $layer['body'] !!}</p>
                        </article>
                    @endforeach
                </div>

                <ul class="mt-10 border-t border-slate-200">
                    @foreach ([
                        'No third-party servers. No cloud relay. No analytics. Data goes straight from your phone to your Plate instance.',
                        'App-scoped Keychain. Other apps on your phone cannot access your credentials.',
                        'Disconnect from the app or the web. Your call, your data.',
                    ] as $i => $promise)
                        <li class="grid grid-cols-[auto_1fr] items-baseline gap-4 border-b border-slate-200 py-4 sm:gap-6">
                            <span class="font-mono text-[11px] uppercase tracking-[0.18em] text-breeze-800" aria-hidden="true">
                                {{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <p class="text-sm leading-relaxed text-black">{{ $promise }}</p>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Open Source --}}
            <section class="mx-auto mt-24 max-w-7xl lg:px-8">
                <div class="grid gap-6 border-t border-slate-200 pt-10 sm:grid-cols-[1fr_2fr] sm:gap-12">
                    <div>
                        <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-600">Open source</p>
                    </div>
                    <p class="max-w-3xl text-base leading-relaxed text-black sm:text-lg">
                        <strong class="font-bold text-black">Trust should be verifiable.</strong> Both the iOS app and the Plate backend are fully open source. You can read every line of encryption code, audit the data handling, and self-host the whole thing. No black boxes.
                    </p>
                </div>
            </section>

            {{-- Final CTA --}}
            <section class="mx-auto mt-16 max-w-7xl lg:px-8">
                <article class="rounded-2xl bg-breeze-900 p-5 text-breeze-50 sm:p-12">
                    <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-breeze-300">Get started</p>
                    <div class="mt-3 grid gap-8 lg:grid-cols-[1.4fr_1fr] lg:items-center">
                        <div>
                            <h2 class="font-bold text-2xl leading-tight tracking-[-0.02em] sm:text-3xl">
                                Ready to stop typing in your glucose readings?
                            </h2>
                            <p class="mt-3 max-w-xl text-sm leading-relaxed text-breeze-50/80 sm:text-base">
                                Install Acara Health Sync, sign in with the same Acara Plate account you use on the web, then open Sync and choose what to share.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 lg:justify-end">
                            <x-app-store-badge size="lg" variant="outline" />
                            <a
                                href="{{ route('health-sync.setup') }}"
                                class="market-action market-action-inverse"
                            >
                                <span>5-minute setup</span>
                                <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </article>
            </section>

            {{-- More tools strip --}}
            <section class="mx-auto mt-24 max-w-7xl lg:px-8">
                <a
                    href="{{ route('tools.index') }}"
                    class="group flex flex-col gap-4 border-t border-breeze-900 pt-8 sm:flex-row sm:items-baseline sm:justify-between"
                >
                    <div>
                        <p class="font-mono text-[11px] uppercase tracking-[0.18em] text-slate-600">Explore More Free Tools</p>
                        <h2 class="mt-3 font-bold text-2xl leading-tight tracking-[-0.01em] text-black transition-colors group-hover:text-breeze-800">
                            View all free tools →
                        </h2>
                    </div>
                    <span class="font-mono text-[11px] uppercase tracking-[0.16em] text-slate-600">
                        Calculators · Trackers · Planners
                    </span>
                </a>
            </section>
        </div>

        <x-footer />
    </div>
</x-default-layout>
