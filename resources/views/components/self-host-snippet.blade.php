@props(['label', 'text', 'commands' => false])

<div @class(['mt-4 rounded-xl bg-slate-900 p-5 text-white dark:bg-slate-800', '-ml-7 sm:ml-0' => ! $commands]) x-data="{ status: '' }">
    <div class="mb-3 flex flex-col items-start gap-3 sm:flex-row sm:items-center sm:justify-between">
        <span class="font-mono text-xs tracking-wider text-orange-300 uppercase">{{ $label }}</span>
        <button type="button" class="min-w-32 shrink-0 cursor-pointer rounded-md border border-slate-500 px-3 py-2 text-sm hover:bg-slate-700" x-cloak
            x-on:blur="status = ''"
            x-on:click="navigator.clipboard
                ? $clipboard($refs.snippet.textContent).then(() => status = 'Copied').catch(() => status = 'Copy manually')
                : status = 'Copy manually'"
            aria-live="polite" x-text="status || '{{ $commands ? 'Copy commands' : 'Copy prompt' }}'">{{ $commands ? 'Copy commands' : 'Copy prompt' }}</button>
    </div>
    @if ($commands)
        <pre class="font-mono text-sm leading-6 whitespace-pre-wrap select-all"><code x-ref="snippet">{{ $text }}</code></pre>
    @else
        <p class="select-all" x-ref="snippet">{{ $text }}</p>
    @endif
</div>
