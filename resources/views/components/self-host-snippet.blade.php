@props(['label', 'text', 'commands' => false])

<div class="mt-4 rounded-xl bg-breeze-900 p-5 text-white" x-data="{ status: '' }">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <span class="text-sm font-semibold text-breeze-100">{{ $label }}</span>
        <button type="button" class="market-action market-action-inverse cursor-pointer" x-cloak
            x-on:blur="status = ''"
            x-on:click="navigator.clipboard
                ? $clipboard($refs.snippet.textContent).then(() => status = 'Copied').catch(() => status = 'Copy manually')
                : status = 'Copy manually'"
            aria-live="polite"><span x-text="status || '{{ $commands ? 'Copy commands' : 'Copy prompt' }}'">{{ $commands ? 'Copy commands' : 'Copy prompt' }}</span></button>
    </div>
    @if ($commands)
        <pre class="font-mono text-sm leading-6 whitespace-pre-wrap select-all"><code x-ref="snippet">{{ $text }}</code></pre>
    @else
        <p class="select-all" x-ref="snippet">{{ $text }}</p>
    @endif
</div>
