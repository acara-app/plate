@php
    $screens = [
        ['label' => 'Connect GitHub', 'alt' => 'Laravel Cloud offers a Connect to GitHub button.', 'url' => 'https://mintcdn.com/cloud/V3gSOIs4GpPzRMuM/images/connect-github.png?fit=max&auto=format&n=V3gSOIs4GpPzRMuM&q=85&s=7ddabb7da7e308efb57ea3ddd22b8f8c'],
        ['label' => 'Create the app', 'alt' => 'Application setup with a repository, app name, region and the Create application button.', 'url' => 'https://mintcdn.com/cloud/jKtNndEJSNESlieA/images/create-your-application.png?fit=max&auto=format&n=jKtNndEJSNESlieA&q=85&s=a4afec66fd2751be3e4bf91c0d4e24e2'],
        ['label' => 'Add resources', 'alt' => 'The environment canvas shows the app cluster, domains and Add resource menu.', 'url' => 'https://mintcdn.com/cloud/V3gSOIs4GpPzRMuM/images/application-canvas.png?fit=max&auto=format&n=V3gSOIs4GpPzRMuM&q=85&s=c7952cce54f022f8dff08574d4aa3994'],
    ];
@endphp

<figure x-data="{ active: 0 }" class="my-6 overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700">
    <div class="grid grid-cols-3 bg-white text-sm leading-5 font-semibold dark:bg-slate-900" role="group" aria-label="Laravel Cloud setup screenshots">
        @foreach ($screens as $screen)
            <button
                type="button"
                class="cursor-pointer border-b-2 border-transparent px-2 py-3 text-slate-600 hover:bg-orange-50 focus-visible:outline-2 focus-visible:-outline-offset-2 aria-pressed:border-[#C94F35] aria-pressed:text-[#A53E28] dark:text-slate-300 dark:hover:bg-slate-800 dark:aria-pressed:text-orange-300"
                x-on:click="active = {{ $loop->index }}"
                x-bind:aria-pressed="active === {{ $loop->index }}"
            >
                <span class="block font-mono text-xs sm:mr-1 sm:inline">0{{ $loop->iteration }}</span>
                {{ $screen['label'] }}
            </button>
        @endforeach
    </div>
    @foreach ($screens as $screen)
        <a href="{{ $screen['url'] }}" x-show="active === {{ $loop->index }}" @if (!$loop->first) x-cloak @endif
           target="_blank" rel="noopener noreferrer" class="flex h-64 items-center justify-center bg-slate-50 p-3 sm:h-96 sm:p-5">
            <img src="{{ $screen['url'] }}" alt="{{ $screen['alt'] }}" referrerpolicy="no-referrer" loading="lazy"
                 class="max-h-full max-w-full rounded-lg object-contain shadow-sm ring-1 ring-slate-900/10">
        </a>
    @endforeach
    <figcaption class="border-t border-slate-200 px-4 py-3 text-sm leading-5 text-slate-600 dark:border-slate-700 dark:text-slate-300">
        Example screens from the <a href="https://laravel.com/cloud/docs/quickstart" class="font-semibold underline underline-offset-4">Laravel Cloud quickstart</a>. Select an image to open it at full size.
    </figcaption>
</figure>
