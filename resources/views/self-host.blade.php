@section('title', 'Build Your Personal Health App with Acara Plate and Laravel Cloud')
@section('meta_description', 'Run your own calorie tracker and AI health coach. Set up Acara Plate locally, customize Logbook with coding prompts, and deploy your copy to Laravel Cloud.')
@section('meta_keywords', 'self-hosted calorie tracker, AI health coach, Acara Plate, coding agents, Laravel Cloud')
@section('og_image_alt', 'Acara Plate self-hosting guide')

@php
    $topics = __('self-host.topics');
@endphp

<x-default-layout>
    <x-json-ld.web-page
        name="Customize and Self-Host Acara Plate with AI Coding Agents and Laravel Cloud"
        description="A step-by-step guide to running Acara Plate locally, customizing it with coding agents and hosting it on Laravel Cloud."
        date-modified="2026-12-10"
    />
    <x-tools-header :sticky="false" register-label="Acara Cloud" />
    <main class="bg-white text-slate-900 dark:bg-slate-950 dark:text-white">
        <header class="border-b border-orange-100 bg-[#FFFBF5] dark:border-slate-800 dark:bg-slate-900">
            <div class="mx-auto grid max-w-6xl items-center gap-9 px-5 py-10 sm:px-8 lg:py-9 lg:grid-cols-[1.5fr_1fr] lg:gap-14">
                <div>
                    <h1 class="font-display text-[2.25rem] leading-[1.09] font-bold tracking-tight text-balance sm:text-6xl lg:text-[3.25rem]">Customize and <span class="whitespace-nowrap">Self-Host</span> Acara Plate <span class="text-[#B8432B] dark:text-orange-300">with AI Coding Agents and Laravel Cloud</span></h1>
                    <aside aria-label="Advertising disclosure" class="mt-5 flex max-w-xl items-start gap-2.5 text-sm leading-5 text-slate-700 dark:text-slate-200">
                        <strong class="rounded-sm border border-current px-1.5 font-mono text-xs leading-5 text-[#A53E28] dark:text-orange-300">Ad</strong>
                        <span>If Laravel accepts this guide for its Writer Program, I’ll receive $100 in Laravel Cloud credits. The views are my own.</span>
                    </aside>
                    <p class="mt-5 max-w-xl text-lg leading-8 text-slate-700 dark:text-slate-200">
                        Run your own calorie tracker, <a class="underline underline-offset-4" href="{{ route('ai-health-coach') }}">AI health coach</a> and
                        <a class="underline underline-offset-4" href="{{ route('tools.index') }}">wellness tools</a>.
                        <a href="#choose-agent" class="underline underline-offset-4">Choose an AI coding agent</a> and copy a prompt to get started on your computer. Want to log lunch while you’re out? Deploy your copy to Laravel Cloud and open it on your phone.
                    </p>
                    <p class="mt-4 text-sm leading-6 text-slate-600 dark:text-slate-300">Acara Plate is free to self-host for personal use. Hosting and AI usage can cost money.</p>
                    <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-4 font-semibold">
                        <a href="#contents" class="rounded-xl bg-slate-900 px-5 py-3 text-white hover:bg-slate-700 dark:bg-white dark:text-slate-900">Browse the guides ↓</a>
                        <a href="#laravel-cloud" class="underline decoration-orange-400 underline-offset-4">Deploy on Laravel Cloud ↓</a>
                    </div>
                </div>
                <x-self-host-carousel />
            </div>
        </header>

        <div class="mx-auto grid max-w-6xl items-start gap-12 px-5 py-12 sm:px-8 lg:grid-cols-[18rem_minmax(0,1fr)] lg:gap-20 lg:py-16">
            <nav id="contents" aria-label="Guide contents" class="scroll-mt-6 lg:sticky lg:top-6 lg:max-h-[calc(100dvh-3rem)] lg:overflow-y-auto">
                <h2 class="font-mono text-xs tracking-widest text-[#A53E28] uppercase dark:text-orange-300">Guide contents</h2>
                <ol class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-1 lg:gap-3">
                    @foreach ($topics as $topic => $guides)
                        <li>
                            <span class="font-semibold"><span class="mr-2 font-mono text-sm text-slate-500 dark:text-slate-400">0{{ $loop->iteration }}</span>{{ $topic }}</span>
                            <ol class="mt-1 ml-2 border-l border-slate-200 pl-5 text-sm leading-5 text-slate-600 dark:border-slate-700 dark:text-slate-300">
                                @foreach ($guides as $id => $guide)
                                    <li><a href="#{{ $id }}" class="block py-1.5 hover:underline hover:underline-offset-4 lg:py-1">{{ $guide['title'] }}</a></li>
                                @endforeach
                            </ol>
                        </li>
                    @endforeach
                </ol>
            </nav>

            <div class="min-w-0 leading-7 text-slate-700 [overflow-wrap:anywhere] dark:text-slate-300">
                <h2 class="font-display text-3xl font-bold text-slate-900 dark:text-white">Why start with Acara Plate?</h2>
                <p class="mt-4">Imagine having a calorie tracker that works exactly the way you want, without having to build one from scratch.</p>
                <p class="mt-3">Acara Plate already handles meal logging, calorie tracking, nutrition insights and daily health records. You can start using it today and customize it as you go.</p>
                <p class="mt-3">Want to see <a href="#logbook" class="font-semibold underline decoration-orange-400 underline-offset-4">your protein intake beside your daily calories</a>? Simply ask your AI coding agent. Starting with a working application can save you time, money and AI tokens.</p>
                <aside aria-labelledby="memory-note" class="my-6 flex gap-3 rounded-xl border border-orange-200 bg-orange-50 p-5 dark:border-orange-900 dark:bg-slate-900">
                    <svg aria-hidden="true" class="mt-1 size-5 shrink-0 text-[#A53E28] dark:text-orange-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 11v5m0-9v.5" />
                    </svg>
                    <div>
                        <h3 id="memory-note" class="font-semibold text-slate-900 dark:text-white">What does Acara Plate remember?</h3>
                        <p class="mt-1">The community version saves your meals and daily check-ins in Logbook. It doesn’t include Acara Cloud’s long-term memory, which lets Acara remember details like your food preferences and goals across chats.</p>
                    </div>
                </aside>
                <p class="mt-3">Ready to try it? <a href="#install" class="font-semibold underline decoration-orange-400 underline-offset-4">Go to the setup prompts</a> and log your first glass of water. No payment details or AI keys needed.</p>
                <p class="mt-3">Already have a local copy? <a href="#premium" class="font-semibold underline decoration-orange-400 underline-offset-4">Skip to the customization prompts ↓</a></p>
                @foreach ($topics as $topic => $guides)
                    <section class="mt-14">
                        <h2 class="border-b-2 border-slate-900 pb-4 font-display text-3xl font-bold tracking-tight text-balance text-slate-900 sm:text-4xl dark:border-slate-500 dark:text-white">
                            <span class="mr-2 align-middle font-mono text-base text-[#B8432B] dark:text-orange-300">0{{ $loop->iteration }}</span>
                            {{ $topic }}
                        </h2>
                        @foreach ($guides as $id => $guide)
                            <article id="{{ $id }}" @class(['border-b border-slate-200 py-9 last:border-0 last:pb-0 dark:border-slate-800', 'scroll-mt-28' => $loop->first]) aria-labelledby="{{ $id }}-title">
                                <h3 id="{{ $id }}-title" class="text-2xl leading-tight font-bold tracking-tight text-slate-900 dark:text-white">{{ $guide['title'] }}</h3>
                                <p class="mt-3">{{ $guide['intro'] }}</p>
                                @if ($id === 'laravel-cloud')
                                    <x-self-host-cloud-map />
                                @elseif ($id === 'connect-cloud')
                                    <x-self-host-cloud-screens />
                                @elseif ($id === 'hosting-costs')
                                    <x-self-host-cloud-costs />
                                @endif
                                @isset($guide['links'])
                                    <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2">
                                        @foreach ($guide['links'] as $label => $url)
                                            <a href="{{ $url }}" class="font-semibold underline decoration-orange-400 underline-offset-4">{{ $label }} ↗</a>
                                        @endforeach
                                    </div>
                                @endisset
                                <ol class="mt-6 list-decimal space-y-5 pl-6 marker:font-semibold marker:text-[#B8432B] dark:marker:text-orange-300">
                                    @foreach ($guide['steps'] as $step => $substeps)
                                        <li class="pl-1">
                                            <strong class="font-semibold text-slate-900 dark:text-white">{{ $step }}</strong>
                                            <ul class="mt-1 list-disc space-y-1 pl-5 marker:text-slate-400">
                                                @foreach ($substeps as $substep)
                                                    <li>{{ $substep }}</li>
                                                @endforeach
                                            </ul>
                                            @isset($guide['prompts'][$loop->iteration])
                                                <x-self-host-snippet
                                                    :label="$guide['prompts'][$loop->iteration][0]"
                                                    :text="$guide['prompts'][$loop->iteration][1]"
                                                />
                                            @endisset
                                            @isset($guide['commandSteps'][$loop->iteration])
                                                <x-self-host-snippet
                                                    :label="$guide['commandSteps'][$loop->iteration][0]"
                                                    :text="$guide['commandSteps'][$loop->iteration][1]"
                                                    commands
                                                />
                                            @endisset
                                            @if ($loop->iteration === 2 && isset($guide['commands']))
                                                <details class="mt-4 rounded-lg border border-slate-200 p-4 dark:border-slate-700">
                                                    <summary class="cursor-pointer font-semibold">Prefer to install it yourself?</summary>
                                                    <p class="mt-3 text-sm leading-6">{{ $guide['technical'] }}</p>
                                                    <x-self-host-snippet
                                                        label="Local setup"
                                                        :text="$guide['commands']"
                                                        commands
                                                    />
                                                </details>
                                            @endif
                                        </li>
                                    @endforeach
                                </ol>
                                <p class="mt-6 border-l-2 border-[#FF6B4A] pl-4 font-medium text-slate-900 dark:text-white">{{ $guide['outcome'] }}</p>
                                <a href="#contents" class="mt-4 inline-block text-sm underline underline-offset-4 lg:hidden">Back to contents ↑</a>
                            </article>
                        @endforeach
                    </section>
                @endforeach
            </div>
        </div>
    </main>
    <x-footer />
</x-default-layout>
