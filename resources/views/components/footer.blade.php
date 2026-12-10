<footer {{ $attributes->merge(['class' => 'border-t border-gray-200 bg-white dark:border-gray-800 dark:bg-slate-950 w-full']) }} aria-labelledby="footer-heading">
    <h2 id="footer-heading" class="sr-only">Footer</h2>
    <div class="mx-auto max-w-6xl py-12 px-6 lg:px-0">
        <div class="xl:grid xl:grid-cols-5 xl:gap-8">
            <div class="space-y-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-xl font-bold text-slate-900 dark:text-white" title="Acara Plate - AI Food & Health Tracker">
                    <span class="text-2xl" role="img" aria-label="strawberry">🍓</span>
                    Acara Plate
                </a>
                <p class="text-sm leading-6 text-slate-600 dark:text-slate-400">
                    Photo food logging and everyday health tracking, together in one personal logbook.
                </p>
                <div class="flex space-x-6">
                    <a href="https://github.com/acara-app/plate" target="_blank" rel="noopener noreferrer" class="text-slate-400 hover:text-slate-500 dark:hover:text-slate-300">
                        <span class="sr-only">GitHub</span>
                        <x-icons.github class="h-6 w-6" />
                    </a>
                </div>
            </div>

            <div class="mt-16 xl:mt-0">
                <h3 class="text-sm font-semibold leading-6 text-slate-900 dark:text-white">AI Tools</h3>
                <ul role="list" class="mt-6 space-y-4">
                    <li>
                        <a href="{{ route('ai-nutritionist') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">AI Nutritionist</a>
                    </li>
                    <li>
                        <a href="{{ route('ai-health-coach') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">AI Health Coach</a>
                    </li>
                    <li>
                        <a href="{{ route('ai-personal-trainer') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">AI Personal Trainer</a>
                    </li>
                    <li>
                        <a href="{{ route('for-dietitians') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">For Dietitians</a>
                    </li>
                    <li>
                        <a href="{{ route('telegram-health-logging') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="Quickly log your glucose, insulin, and carbs via our AI-powered Telegram bot">AI Health Logging on Telegram</a>
                    </li>
                </ul>
            </div>

            <div class="mt-16 xl:mt-0">
                <h3 class="text-sm font-semibold leading-6 text-slate-900 dark:text-white">Free Tools</h3>
                <ul role="list" class="mt-6 space-y-4">
                    <li>
                        <a href="{{ route('tools.index') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white font-medium" title="View all free health and diabetes tools">Health &amp; Diabetes Tools</a>
                    </li>
                    <li>
                        <a href="{{ route('food.index') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="Search for foods">Diabetic Food Database</a>
                    </li>
                    <li>
                        <a href="{{ route('spike-calculator') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="Check glucose impact of foods">Spike Calculator</a>
                    </li>
                    <li>
                        <a href="{{ route('snap-to-track') }}" @guest data-umami-event="snap_to_track_cta_click" data-umami-event-location="footer" @endguest class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="Estimate calories and macros from a food photo">Photo Calorie Counter</a>
                    </li>
                    <li>
                        <a href="{{ route('snap-to-track-vs-cal-ai') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Snap to Track vs Cal AI</a>
                    </li>
                    <li>
                        <a href="{{ route('cal-ai-alternatives') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Cal AI Alternatives</a>
                    </li>
                    <li>
                        <a href="{{ route('usda-servings-calculator') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="USDA 2025-2030 daily serving calculator">Daily Servings Calculator</a>
                    </li>
                    <li>
                        <a href="{{ route('diabetes-log-book-info') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="Track your diabetes management">Diabetes Log Book</a>
                    </li>
                    <li>
                        <a href="{{ route('meal-planner') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="AI Meal Planner for Diabetes">AI Meal Planner</a>
                    </li>
                    <li>
                        <a href="{{ route('install-app') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="Install Acara Plate as an App">Install App</a>
                    </li>
                    <li>
                        <a href="{{ route('health-sync') }}" class="inline-flex items-center gap-2 text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="Acara Health Sync — Apple Health companion for iPhone">
                            Health Sync (iOS)
                            <span class="inline-flex items-center rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">New</span>
                        </a>
                    </li>
                </ul>
            </div>

            <div class="mt-16 xl:mt-0">
                <h3 class="text-sm font-semibold leading-6 text-slate-900 dark:text-white">Support</h3>
                <ul role="list" class="mt-6 space-y-4">
                    @if (app(App\Services\Billing\PhotoPlanCatalog::class)->isSelling())
                        <li>
                            <a href="{{ route('pricing') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Pricing</a>
                        </li>
                    @endif
                    <li>
                        <a href="{{ route('support') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Help & Support</a>
                    </li>
                    <li>
                        <a href="{{ route('self-host') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Self-host Acara Plate</a>
                    </li>
                    <li>
                        <a href="{{ route('ai-accuracy') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white" title="How accurate our AI food photo analysis is, honestly">AI Accuracy &amp; Limitations</a>
                    </li>
                    <li>
                        <a href="{{ route('about') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">About</a>
                    </li>
                    <li>
                        <a href="{{ route('post.index') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Blog</a>
                    </li>
                </ul>
            </div>

            <div class="mt-16 xl:mt-0">
                <h3 class="text-sm font-semibold leading-6 text-slate-900 dark:text-white">Legal</h3>
                <ul role="list" class="mt-6 space-y-4">
                    <li>
                        <a href="{{ route('privacy') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Privacy Policy</a>
                    </li>
                    <li>
                        <a href="{{ route('terms') }}" class="text-sm leading-6 text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white">Terms of Service</a>
                    </li>
                </ul>
            </div>
        </div>
        <div class="mt-16 border-t border-gray-900/10 pt-8 sm:mt-20 lg:mt-24 dark:border-white/10">
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-900/50 dark:bg-amber-950/30">
                <p class="text-sm leading-6 text-amber-900 dark:text-amber-200">
                    <span class="font-semibold">Medical Disclaimer:</span> Acara Plate is an AI-powered wellness tool for informational purposes only and does not provide medical advice, diagnosis, or treatment. Always consult a healthcare professional for medical concerns.
                    <a href="{{ route('terms') }}" class="ml-1 font-medium underline underline-offset-2 hover:text-amber-700 dark:hover:text-amber-100">Terms of Service</a>
                </p>
            </div>
            <small class="block mt-4 text-xs leading-5 text-slate-500 dark:text-slate-400">&copy; {{ date('Y') }} Acara Plate. All rights reserved.</small>
        </div>
    </div>
</footer>
