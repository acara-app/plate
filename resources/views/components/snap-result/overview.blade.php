<nav aria-label="Choose a day" class="flex min-w-0 flex-col">
    <ol class="grid w-full grid-cols-7">
        <template x-for="day in week" :key="day.toDateString()">
            <li class="flex justify-center">
                <span
                    class="flex flex-col items-center gap-1"
                    :class="isFuture(day) && 'opacity-40'"
                    :aria-current="isToday(day) ? 'date' : null"
                >
                    <span
                        class="flex size-11 max-w-full items-center justify-center rounded-full text-lg font-semibold tabular-nums @max-2xs/result:size-[11cqi] @max-2xs/result:text-[5cqi]"
                        :class="isToday(day) ? 'bg-primary text-primary-foreground shadow-[0_0_16px_rgba(16,185,129,0.35)]' : ''"
                        x-text="day.getDate()"
                    ></span>
                    <span
                        class="text-xs capitalize @max-2xs/result:text-[0.6rem]"
                        :class="isToday(day) ? 'font-medium text-primary' : 'text-muted-foreground'"
                        x-text="day.toLocaleDateString('en', { weekday: 'short' })"
                    ></span>
                </span>
            </li>
        </template>
    </ol>
</nav>

<div class="flex flex-col gap-2.5">
    <section aria-labelledby="calorie-goal-heading" @unless ($scanPack) x-intersect.once="$dispatch('snap-result-visible')" @endunless class="{{ $card }} flex flex-col items-center justify-between gap-4 p-5 @2xs/result:flex-row sm:p-6">
        <div class="flex min-w-0 flex-col gap-1">
            <h2 id="calorie-goal-heading" class="text-sm text-muted-foreground">Daily calories</h2>
            <p class="flex flex-wrap items-baseline gap-x-1.5">
                <span class="text-4xl font-bold @2xs/result:text-5xl tracking-tight tabular-nums">{{ $mealCalories ?? '—' }}</span>
                <span class="text-base text-muted-foreground tabular-nums">/ {{ number_format($goals->calories) }} kcal</span>
            </p>
        </div>
        <x-snap-result.progress-ring :value="($analysis['total_calories'] ?? 0) / $goals->calories" :size="88" :stroke="10" class="size-[5.5rem] [&>svg]:size-full">
            <span class="text-sm font-semibold tabular-nums">{{ $mealCalories === null ? '—' : round(($analysis['total_calories'] ?? 0) / $goals->calories * 100).'%' }}</span>
        </x-snap-result.progress-ring>
    </section>
    <p class="px-2 text-xs leading-relaxed text-muted-foreground">{{ number_format($goals->calories) }} kcal and the macro targets are a general reference, not goals calculated for you. Create a free account to set your own.</p>
</div>

<section aria-labelledby="macro-goals-heading" class="flex flex-col gap-3">
    <h2 id="macro-goals-heading" class="px-1 text-xl font-semibold tracking-tight wrap-anywhere @max-2xs/result:text-lg">Macronutrients</h2>
    <ul class="grid gap-2.5 @2xs/result:grid-cols-2">
        @foreach ($macros as $macro)
            @php
                $eaten = $macro['value'] === null ? null : (float) $macro['value'];
            @endphp
            <li class="{{ $card }} flex min-w-0 flex-col gap-4 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <span class="pt-1 text-sm text-muted-foreground">{{ $macro['label'] }}</span>
                    <x-snap-result.progress-ring :value="($eaten ?? 0) / $macro['goal']" :indicator="$macro['ring']">
                        <x-snap-result.icon :name="$macro['icon']" class="size-5 {{ $macro['iconColor'] }}" />
                    </x-snap-result.progress-ring>
                </div>
                <div class="flex flex-wrap items-end justify-between gap-x-2 gap-y-1">
                    <p class="flex flex-wrap items-baseline gap-x-1">
                        <span class="text-3xl font-bold tracking-tight tabular-nums">{{ $eaten === null ? '—' : $amount($eaten) }}</span>
                        <span class="text-sm text-muted-foreground tabular-nums">/ {{ $macro['goal'] }} g</span>
                    </p>
                    @if ($eaten !== null)
                        <span class="shrink-0 pb-0.5 text-sm font-semibold tabular-nums {{ $macro['text'] }}">{{ round($eaten / $macro['goal'] * 100) }}%</span>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
</section>
