@php
    $services = [
        ['label' => 'Logbook', 'service' => 'Postgres', 'detail' => 'Keeps your meals, water and daily totals.', 'icon' => 'M4 6a8 3.5 0 1 0 16 0a8 3.5 0 1 0 -16 0 M4 6v12a8 3.5 0 0 0 16 0V6 M4 12a8 3.5 0 0 0 16 0'],
        ['label' => 'Meal photos', 'service' => 'Private storage', 'detail' => 'Holds the original photos you choose to save.', 'icon' => 'M3 6h4l2-3h6l2 3h4a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1 M8 13a4 4 0 1 0 8 0a4 4 0 1 0-8 0'],
        ['label' => 'Acara Chat', 'service' => 'Worker + Reverb', 'detail' => 'Prepares each reply and sends it to your screen.', 'icon' => 'M6 4h12a3 3 0 0 1 3 3v8a3 3 0 0 1-3 3h-7l-6 4v-4a3 3 0 0 1-2-3V7a3 3 0 0 1 3-3 M8 9h8 M8 13h5'],
    ];
@endphp

<figure class="my-6 rounded-2xl border border-orange-200 bg-[#FFFAF3] px-5 py-6 text-slate-900 sm:px-7 dark:border-orange-900 dark:bg-slate-900 dark:text-slate-100">
    <figcaption class="text-center font-mono text-xs tracking-widest text-balance text-[#A53E28] uppercase dark:text-orange-300">How Acara Plate works on Laravel Cloud</figcaption>
    <div class="mx-auto mt-5 flex w-fit items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-white dark:bg-slate-800">
        <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 text-orange-300" fill="none" stroke="currentColor" stroke-width="1.8">
            <path d="M7 19a5 5 0 1 1 .6-10A6.5 6.5 0 0 1 20 11.5a4 4 0 0 1-1.5 7.5H7Z" />
        </svg>
        <strong class="font-semibold">Your Acara Plate app</strong>
    </div>
    <div aria-hidden="true" class="mx-auto h-5 w-px bg-orange-400"></div>
    <div aria-hidden="true" class="mx-auto hidden h-4 w-2/3 rounded-t-lg border-x border-t border-orange-400 sm:block">
        <div class="mx-auto h-4 w-px bg-orange-400"></div>
    </div>
    <dl class="grid divide-y divide-orange-200 sm:grid-cols-3 sm:divide-x sm:divide-y-0 sm:text-center dark:divide-orange-900">
        @foreach ($services as $service)
            <div class="relative py-3 pl-12 sm:px-3 sm:pb-1">
                <dt class="font-semibold">
                    <svg aria-hidden="true" class="absolute top-4 left-1 size-7 text-[#B8432B] sm:static sm:mx-auto sm:mb-2 dark:text-orange-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $service['icon'] }}" />
                    </svg>
                    {{ $service['label'] }}
                </dt>
                <dd class="text-sm leading-5 text-slate-600 dark:text-slate-300">
                    <span class="mb-1 block font-medium text-[#A53E28] dark:text-orange-300">{{ $service['service'] }}</span>
                    {{ $service['detail'] }}
                </dd>
            </div>
        @endforeach
    </dl>
</figure>
<a href="#hosting-costs" class="font-semibold underline decoration-orange-400 underline-offset-4">Estimate your monthly hosting cost ↓</a>
