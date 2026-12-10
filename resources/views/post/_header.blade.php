<header class="market-nav sticky top-0 z-50 flex items-center justify-between px-3 py-2 backdrop-blur-md sm:px-6 sm:py-3 lg:px-8">
    <a href="/" class="flex items-center gap-1.5 sm:gap-2.5 text-base font-bold sm:text-lg text-black">
        <span class="text-2xl" role="img" aria-label="strawberry">🍓</span>
        <span class="font-display tracking-tight">Acara Plate</span>
    </a>
    <div class="flex items-center gap-2 sm:gap-4">
        <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 hover:text-breeze-900 transition-colors font-serif">
            {{ __('post.log_in') }}
        </a>
        <a href="{{ route('register') }}" class="market-action">
            <span>{{ __('post.get_started') }}</span>
        </a>
    </div>
</header>
