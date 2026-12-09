<figure x-data="{ usage: 12 }" class="my-6 rounded-2xl bg-slate-900 p-6 text-white sm:p-8">
    <figcaption class="font-mono text-xs tracking-widest text-orange-300 uppercase">Starter plan · Example month</figcaption>
    <div class="mt-4 flex flex-wrap items-baseline justify-between gap-2">
        <label for="cloud-usage" class="font-semibold">Estimated resource usage</label>
        <output for="cloud-usage" class="font-mono text-lg tabular-nums" x-text="'$' + usage">$12</output>
    </div>
    <input id="cloud-usage" type="range" min="0" max="50" value="12" step="1" x-model.number="usage" aria-describedby="cloud-cost-note"
           x-bind:aria-valuetext="'$' + usage + ' per month'" class="mt-2 h-6 w-full cursor-pointer accent-orange-400">
    <div aria-hidden="true" class="flex justify-between font-mono text-xs text-slate-300"><span>$0</span><span>$50</span></div>
    <dl class="mt-5 space-y-2 text-sm text-slate-200">
        <div class="flex justify-between gap-3">
            <dt>Monthly plan</dt><dd class="font-mono">$5</dd>
        </div>
        <div class="flex justify-between gap-3">
            <dt>Usage after the $5 credit</dt><dd class="font-mono" x-text="'$' + Math.max(0, usage - 5)">$7</dd>
        </div>
        <div class="mt-4 flex items-baseline justify-between gap-3 border-t border-white/25 pt-4 text-lg font-semibold text-white">
            <dt>Estimated Cloud bill</dt>
            <dd aria-live="polite" class="font-display text-4xl tabular-nums text-orange-300" x-text="'$' + Math.max(5, usage)">$12</dd>
        </div>
    </dl>
    <p id="cloud-cost-note" class="mt-4 text-sm leading-6 text-slate-300">
        Illustrative amounts in US dollars after the trial. Excludes tax, AI services and any promotional credits.
        Check <a href="https://laravel.com/cloud/pricing" rel="sponsored" class="font-semibold text-white underline underline-offset-4">Laravel Cloud pricing</a> before you deploy.
    </p>
</figure>
