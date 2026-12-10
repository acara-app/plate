@props([
    'sticky' => true,
    'registerLabel' => null,
])

<header {{ $attributes->class(['market-nav backdrop-blur-md', 'sticky top-0 z-50' => $sticky]) }}>
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-6 py-3 lg:px-8">
        <a
            href="{{ route('home') }}"
            class="inline-flex min-h-11 items-center gap-2 font-bold tracking-tight sm:text-xl"
            aria-label="Acara Plate home"
        >
            <span role="img" aria-label="strawberry">🍓</span>
            <span>Acara Plate</span>
        </a>

        <div class="flex shrink-0 items-center gap-5">
            @auth
                <a href="{{ route('dashboard') }}" class="market-action">
                    <span>Dashboard</span>
                    <svg class="hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                </a>
            @else
                <a href="{{ route('login') }}" class="inline-flex min-h-11 min-w-11 items-center justify-center text-sm font-medium hover:underline">
                    Log in
                </a>
                <a href="{{ route('register') }}" class="market-action">
                    @if ($registerLabel)
                        <span>{{ $registerLabel }}</span>
                    @else
                        <span class="sm:hidden">Sign up</span>
                        <span class="hidden sm:inline">Get started</span>
                    @endif
                    <svg class="hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                    </svg>
                </a>
            @endauth
        </div>
    </div>
</header>
