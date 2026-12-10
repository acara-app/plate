@section('title', 'Build Your Personal Health App with Acara Plate')
@section('meta_description', 'Run Acara Plate on your computer for free. Use AI coding prompts to customize your calorie tracker and compare ways to host it on your own server.')
@section('meta_keywords', 'self-hosted calorie tracker, AI health coach, Acara Plate, AI coding agents, self-hosting guide')
@section('og_image_alt', 'Acara Plate self-hosting guide')

@php
    $topics = __('self-host.topics');
@endphp

<x-default-layout class="marketing">
    <x-json-ld.web-page
        name="Build Your Personal Health App with Acara Plate"
        description="A step-by-step guide to running Acara Plate locally, customizing it with an AI coding agent and hosting it on your own server."
        date-modified="2026-12-10"
    />
    <x-tools-header :sticky="false" register-label="Acara Cloud" />
    <main class="bg-white text-black">
        <header class="market-hero border-b border-breeze-200">
            <div class="mx-auto grid max-w-7xl items-center gap-7 px-5 py-7 sm:px-6 md:grid-cols-[1.2fr_minmax(0,1fr)] md:py-12 lg:gap-16 lg:px-8">
                <div>
                    <h1 class="max-w-2xl font-display text-lg leading-[1.08] font-bold tracking-tight text-balance sm:text-5xl xl:text-6xl">Build Your Personal <span class="whitespace-nowrap">Health App</span> <span class="text-breeze-900 sm:block">with Acara Plate</span></h1>
                    <p class="mt-3 max-w-xl text-base leading-7 sm:mt-6 sm:text-lg sm:leading-8">
                        Run your own calorie tracker, <a class="font-medium text-breeze-900 underline decoration-breeze-700 underline-offset-4" href="{{ route('ai-health-coach') }}">AI health coach</a> and
                        <a class="font-medium text-breeze-900 underline decoration-breeze-700 underline-offset-4" href="{{ route('tools.index') }}">wellness tools</a>.
                        Set up Acara Plate on your computer with an <a href="#choose-agent" class="font-medium text-breeze-900 underline decoration-breeze-700 underline-offset-4">AI coding agent</a>, customize it to fit your needs and host it on your own server whenever you’re ready.
                    </p>
                    <p class="mt-3 text-sm leading-6 text-breeze-900">Acara Plate is free to self-host for personal use. Hosting and AI usage can cost money.</p>
                    <div class="mt-5 flex flex-col items-stretch gap-2 sm:mt-7 sm:flex-row sm:flex-wrap sm:gap-3">
                        <a href="#contents" class="market-action"><span>Browse the guides</span></a>
                        <a href="#hosting-options" class="market-action market-action-secondary"><span>Explore hosting options</span></a>
                    </div>
                </div>
                <x-self-host-carousel />
            </div>
        </header>

        <div class="mx-auto grid max-w-6xl items-start gap-7 px-5 py-7 sm:gap-12 sm:px-8 sm:py-12 lg:grid-cols-[18rem_minmax(0,1fr)] lg:gap-20 lg:py-16">
            <nav id="contents" aria-label="Guide contents" class="scroll-mt-6 lg:sticky lg:top-6 lg:max-h-[calc(100dvh-3rem)] lg:overflow-y-auto">
                <h2 class="text-sm font-semibold text-breeze-900">Guide contents</h2>
                <ol class="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-1 lg:gap-3">
                    @foreach ($topics as $topic => $guides)
                        <li>
                            <span class="font-semibold"><span class="mr-2 text-sm font-medium text-breeze-800 tabular-nums">0{{ $loop->iteration }}</span>{{ $topic }}</span>
                            <ol class="mt-3 border-l border-slate-200 text-slate-600 lg:mt-1 lg:ml-2 lg:text-sm">
                                @foreach ($guides as $id => $guide)
                                    <li><a href="#{{ $id }}" class="block px-5 py-3 hover:bg-breeze-50 hover:text-breeze-900 hover:underline hover:underline-offset-4 lg:py-1">{{ $guide['title'] }}</a></li>
                                @endforeach
                            </ol>
                        </li>
                    @endforeach
                </ol>
            </nav>

            <div class="min-w-0 leading-7 [overflow-wrap:anywhere]">
                <section aria-labelledby="quick-answer-title" class="mb-14">
                    <h2 id="quick-answer-title" class="font-display text-3xl font-bold text-black">Can I run my own calorie tracker?</h2>
                    <p class="mt-4">Yes. Acara Plate is a calorie tracker, daily health log and AI health coach you run on your own computer or server. You don’t need to write code. An AI coding agent can set it up with the prompts in this guide.</p>
                    <dl class="mt-5 divide-y divide-slate-200 border-y border-slate-200">
                        <div class="py-3 sm:grid sm:grid-cols-[9rem_minmax(0,1fr)] sm:gap-4">
                            <dt class="font-semibold text-black">Cost</dt>
                            <dd>Free to self-host for personal use. Hosting and AI usage can cost money.</dd>
                        </div>
                        <div class="py-3 sm:grid sm:grid-cols-[9rem_minmax(0,1fr)] sm:gap-4">
                            <dt class="font-semibold text-black">AI key</dt>
                            <dd>Logbook, your daily diary, works without one. Photo scans and chat with Acara use a key from an AI provider you choose.</dd>
                        </div>
                        <div class="py-3 sm:grid sm:grid-cols-[9rem_minmax(0,1fr)] sm:gap-4">
                            <dt class="font-semibold text-black">License</dt>
                            <dd>Source-available under the <a href="https://github.com/acara-app/plate/blob/main/LICENSE" class="font-semibold underline decoration-breeze-700 underline-offset-4">O’Saasy License</a>. You can read, change and self-host the code.</dd>
                        </div>
                    </dl>
                </section>
                <h2 class="font-display text-3xl font-bold text-black">Why start with Acara Plate?</h2>
                <p class="mt-4">Imagine having a calorie tracker that works exactly the way you want, without having to build one from scratch.</p>
                <p class="mt-3">Acara Plate already handles meal logging, calorie tracking, nutrition insights and daily health records. You can start using it today and customize it as you go.</p>
                <p class="mt-3">Want to see <a href="#logbook" class="font-semibold underline decoration-breeze-700 underline-offset-4">your protein intake beside your daily calories</a>? Simply ask your AI coding agent. Starting with a working application can save you time, money and AI tokens.</p>
                <aside aria-labelledby="memory-note" class="my-6 flex gap-3 rounded-xl border border-breeze-200 bg-breeze-50 p-5">
                    <svg aria-hidden="true" class="size-7 shrink-0 text-breeze-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 11v5m0-9v.5" />
                    </svg>
                    <div>
                        <h3 id="memory-note" class="font-semibold text-black">What does Acara Plate remember?</h3>
                        <p class="mt-1">The community version saves your meals and daily check-ins in Logbook. It doesn’t include Acara Cloud’s long-term memory, which lets Acara remember details like your food preferences and goals across chats.</p>
                    </div>
                </aside>
                <p class="mt-3">Ready to try it? <a href="#prerequisites" class="font-semibold underline decoration-breeze-700 underline-offset-4">Go to the setup prompts</a> and log your first glass of water. No payment details or AI keys needed.</p>
                <p class="mt-3">Already have a local copy? <a href="#premium" class="font-semibold underline decoration-breeze-700 underline-offset-4">Skip to the customization prompts ↓</a></p>
                @foreach ($topics as $topic => $guides)
                    <section class="mt-14">
                        <h2 class="border-b border-slate-200 pb-3 font-display text-3xl font-bold tracking-tight sm:text-4xl">
                            <span class="mr-2 align-middle text-sm font-semibold text-breeze-800 tabular-nums">0{{ $loop->iteration }}</span>
                            {{ $topic }}
                        </h2>
                        @foreach ($guides as $id => $guide)
                            <article id="{{ $id }}" @class(['border-b border-slate-200 py-7 last:border-0 last:pb-0 sm:py-9', 'scroll-mt-28' => $loop->first]) aria-labelledby="{{ $id }}-title">
                                <h3 id="{{ $id }}-title" class="text-2xl leading-tight font-bold tracking-tight text-pretty text-black">{{ $guide['title'] }}</h3>
                                <p class="mt-3">{{ $guide['intro'] }}</p>
                                @isset($guide['table'])
                                    <x-self-host-table :table="$guide['table']" :labelled-by="$id.'-title'" />
                                @endisset
                                @if ($id === 'hosting-options')
                                    <x-self-host-server-map />
                                @endif
                                @isset($guide['links'])
                                    <div class="mt-5 flex flex-wrap gap-x-5 gap-y-2">
                                        @foreach ($guide['links'] as $label => $url)
                                            <a href="{{ $url }}" class="font-semibold underline decoration-breeze-700 underline-offset-4">{{ $label }} ↗</a>
                                        @endforeach
                                    </div>
                                @endisset
                                @isset($guide['steps'])
                                    <ol class="mt-6 list-decimal space-y-5 pl-6 marker:font-semibold marker:text-breeze-800">
                                        @foreach ($guide['steps'] as $step => $substeps)
                                            <li class="pl-1">
                                                <strong class="font-semibold text-black">{{ $step }}</strong>
                                                <ul class="mt-1 list-disc space-y-1 pl-5 marker:text-breeze-800">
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
                                                @if ($loop->iteration === 2 && isset($guide['commands']))
                                                    <details class="mt-4 rounded-lg border border-slate-200 sm:p-4">
                                                        <summary class="cursor-pointer font-semibold">{{ $guide['commandSummary'] }}</summary>
                                                        <div class="mt-3">
                                                            <p class="text-sm leading-6">{{ $guide['technical'] }}</p>
                                                            <x-self-host-snippet
                                                                :label="$guide['commandLabel']"
                                                                :text="$guide['commands']"
                                                                commands
                                                            />
                                                        </div>
                                                    </details>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ol>
                                    <p class="mt-6 border-l-2 border-breeze-700 pl-4 font-medium text-black">{{ $guide['outcome'] }}</p>
                                @endisset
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
