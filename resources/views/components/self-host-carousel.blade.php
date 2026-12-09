@php
    $arrowClass = 'grid size-11 shrink-0 cursor-pointer place-items-center rounded-full border border-slate-900/15 bg-white text-slate-900 shadow-sm hover:bg-orange-50 focus-visible:outline-2 focus-visible:outline-offset-2 @max-[20rem]:size-9 dark:border-white/20 dark:bg-slate-800 dark:text-white';
    $screens = [
        ['name' => 'Snap to Track', 'file' => 'acara-snap.webp', 'alt' => 'Snap to Track offers a camera and a photo picker to log breakfast.'],
        ['name' => 'Acara Chat', 'file' => 'acara-chat.webp', 'alt' => 'Acara charts a week of daily steps and shows that the 8,000-step goal was met on 4 of 7 days.'],
        ['name' => 'Logbook', 'file' => 'acara-logbook.webp', 'alt' => 'Logbook shows 1,252 calories, 78 grams of protein, 7.5 hours of sleep and 7,260 steps for a sample day.'],
    ];
@endphp

<section
    aria-label="Acara Plate screenshots"
    aria-roledescription="carousel"
    class="@container relative isolate mx-auto w-full max-w-[26rem]"
    x-data="{
        active: 0,
        go(index) {
            const screens = this.$refs.screens
            const count = screens.children.length
            screens.scrollTo({ left: ((index + count) % count) * screens.clientWidth })
        }
    }"
    x-on:keydown.left.prevent="go(active - 1)"
    x-on:keydown.right.prevent="go(active + 1)"
>
    <div aria-hidden="true" class="absolute inset-x-4 inset-y-[15%] -z-10 rounded-full bg-[#FFD6B7]/70 blur-3xl dark:bg-orange-900/30"></div>

    <div class="relative mx-auto w-[min(100%,17rem)] sm:w-[17.75rem]">
        <div aria-hidden="true" class="absolute top-[19%] -left-[2px] h-[5%] w-1 rounded-l bg-linear-to-r from-zinc-400 to-zinc-800"></div>
        <div aria-hidden="true" class="absolute top-[28%] -left-[2px] h-[8%] w-1 rounded-l bg-linear-to-r from-zinc-400 to-zinc-800"></div>
        <div aria-hidden="true" class="absolute top-[38%] -left-[2px] h-[8%] w-1 rounded-l bg-linear-to-r from-zinc-400 to-zinc-800"></div>
        <div aria-hidden="true" class="absolute top-[31%] -right-[2px] h-[12%] w-1 rounded-r bg-linear-to-l from-zinc-400 to-zinc-800"></div>

        <div class="relative rounded-[3rem] bg-linear-to-br from-zinc-300 via-zinc-600 to-zinc-300 p-[3px] shadow-[0_26px_42px_-18px_rgba(58,35,20,0.32),0_6px_14px_-5px_rgba(40,24,12,0.20)] ring-1 ring-zinc-700">
            <div class="rounded-[2.85rem] bg-[#0b0b0d] p-[7px] ring-1 ring-black/60">
                <div class="overflow-hidden rounded-[2.4rem] bg-white">
                    <svg viewBox="0 0 390 54" aria-hidden="true" class="block w-full text-black" x-bind:class="active === 0 && 'bg-linear-to-r from-[#fff3da] via-[#fff3d1] to-[#fff8fa]'">
                        <text x="52" y="35" font-size="16" font-weight="700" fill="currentColor">9:41</text>
                        <rect x="138" y="11" width="114" height="32" rx="16" />
                        <circle cx="234" cy="27" r="6" fill="#121219" />
                        <circle cx="235" cy="26" r="3" fill="#21253a" />
                        <path d="M270 33v-3m5 3v-6m5 6v-9m5 9V21" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" />
                        <path d="M292 25q8-7 16 0m-13 4q5-5 10 0m-7 4q2-2 4 0" fill="none" stroke="currentColor" stroke-width="2.8" />
                        <rect x="314" y="21" width="24" height="12" rx="3.5" fill="none" stroke="currentColor" stroke-opacity=".5" />
                        <rect x="316" y="23" width="20" height="8" rx="2" />
                        <path d="M340 25v4" stroke="currentColor" stroke-width="2" />
                    </svg>
                    <div
                        x-ref="screens"
                        aria-live="polite"
                        x-on:scroll.passive="active = Math.round($el.scrollLeft / $el.clientWidth)"
                        class="no-scrollbar flex snap-x snap-mandatory overflow-x-auto overscroll-x-contain motion-safe:scroll-smooth"
                    >
                        @foreach ($screens as $index => $screen)
                            <img
                                src="{{ asset('screenshots/'.$screen['file']) }}"
                                alt="{{ $screen['alt'] }}"
                                width="780" height="1524"
                                draggable="false"
                                class="h-auto w-full shrink-0 snap-center snap-always"
                                x-bind:aria-hidden="active !== {{ $index }}"
                                @if ($loop->first) fetchpriority="high" @endif
                            >
                        @endforeach
                    </div>
                    <div aria-hidden="true" class="flex aspect-[390/28] items-center justify-center">
                        <div class="h-[4px] w-1/3 rounded-full bg-black"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mx-auto mt-5 flex max-w-sm items-center justify-between gap-1" x-cloak>
        <button type="button" aria-label="Previous screenshot" x-on:click="go(active - 1)" class="{{ $arrowClass }}">
            <x-icons.chevron-left aria-hidden="true" class="size-5" />
        </button>
        @foreach ($screens as $index => $screen)
            <button
                type="button"
                aria-label="Show {{ $screen['name'] }}"
                x-bind:aria-pressed="active === {{ $index }}"
                x-on:click="go({{ $index }})"
                class="min-h-11 cursor-pointer border-b-2 border-transparent text-xs font-semibold text-slate-600 hover:text-slate-900 focus-visible:outline-2 aria-pressed:border-[#C94F35] aria-pressed:text-[#A53E28] @max-[20rem]:text-[11px] @min-[23rem]:text-sm dark:text-slate-300 dark:aria-pressed:text-orange-300"
            >{{ $screen['name'] }}</button>
        @endforeach
        <button type="button" aria-label="Next screenshot" x-on:click="go(active + 1)" class="{{ $arrowClass }}">
            <x-icons.chevron-left aria-hidden="true" class="size-5 rotate-180" />
        </button>
    </div>
</section>
