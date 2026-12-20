<?php

declare(strict_types=1);

use App\Http\Controllers as Web;
use App\Http\Middleware\EnsureDisclaimerAccepted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', Web\HomeController::class)->name('home');
Route::get('.well-known/passkey-endpoints', Web\PasskeyEndpointsController::class)->name('well-known.passkeys');
Route::get('/privacy-policy', Web\ShowLegalPageController::class)->defaults('page', 'privacy-policy')->name('privacy');
Route::get('/{locale}/privacy-policy', Web\ShowLegalPageController::class)
    ->defaults('page', 'privacy-policy')
    ->whereIn('locale', Web\ShowLegalPageController::TRANSLATIONS)
    ->name('privacy.locale');
Route::get('/terms-of-service', Web\ShowLegalPageController::class)->defaults('page', 'terms-of-service')->name('terms');
Route::get('/{locale}/terms-of-service', Web\ShowLegalPageController::class)
    ->defaults('page', 'terms-of-service')
    ->whereIn('locale', Web\ShowLegalPageController::TRANSLATIONS)
    ->name('terms.locale');
Route::view('/about', 'about')->name('about');
Route::view('/support', 'support')->name('support');
Route::view('/self-host', 'self-host')->name('self-host');
Route::view('/ai-accuracy', 'ai-accuracy')->name('ai-accuracy');
Route::get('/pricing', Web\ShowPricingController::class)->name('pricing');
Route::get('/snap-to-track-vs-cal-ai', [Web\CalAiComparisonController::class, 'compare'])->name('snap-to-track-vs-cal-ai');
Route::get('/cal-ai-alternatives', [Web\CalAiComparisonController::class, 'alternatives'])->name('cal-ai-alternatives');
Route::view('/install-app', 'install-app')->name('install-app');
Route::view('/diabetes-log-book', 'diabetes-log-book')->name('diabetes-log-book');
Route::view('/diabetes-log-book-info', 'diabetes-log-book-info')->name('diabetes-log-book-info');
Route::view('/meal-planner', 'meal-planner')->name('meal-planner');
Route::view('/10-day-meal-plan', '10-day-meal-plan')->name('10-day-meal-plan');

Route::livewire('/tools', 'pages::tools-index')->name('tools.index');
Route::livewire('/tools/spike-calculator', 'pages::spike-calculator')->name('spike-calculator');
Route::livewire('/tools/snap-to-track', 'pages::snap-to-track')->name('snap-to-track');
Route::livewire('/tools/snap-to-track/result', 'pages::snap-to-track-result')->name('snap-to-track.result');
Route::livewire('/tools/snap-to-track/purchase', 'pages::snap-to-track-purchase')->name('snap-to-track.purchase');
Route::get('/tools/snap-to-track/purchase/google', [Web\Auth\SocialiteController::class, 'redirectForPurchase'])
    ->name('snap-to-track.purchase.google');
Route::livewire('/tools/snap-to-track/activate', 'pages::snap-to-track-activate')->name('snap-to-track.activate');
Route::get('/tools/snap-to-track/activate/{token}', Web\SnapToTrack\OpenPlanPurchaseClaimLinkController::class)
    ->middleware('throttle:30,1')
    ->name('snap-to-track.activate.open');
Route::livewire('/tools/usda-daily-servings-calculator', 'pages::usda-daily-servings-calculator')->name('usda-servings-calculator');
Route::livewire('/tools/telegram-health-logging', 'pages::telegram-health-logging')->name('telegram-health-logging');

Route::get('/tools/caffeine-calculator', [Web\CaffeineCalculatorController::class, 'create'])->name('caffeine-calculator');
Route::get('/{locale}/tools/caffeine-calculator', [Web\CaffeineCalculatorController::class, 'create'])
    ->whereIn('locale', ['mn'])
    ->name('caffeine-calculator.locale');

Route::get('/tools/health-sync', [Web\HealthSyncPageController::class, 'index'])->name('health-sync');
Route::get('/tools/health-sync/setup', [Web\HealthSyncPageController::class, 'setup'])->name('health-sync.setup');

Route::permanentRedirect('/spike-calculator', '/tools/spike-calculator');
Route::permanentRedirect('/snap-to-track', '/tools/snap-to-track');

Route::get('/food', [Web\PublicFoodController::class, 'index'])->name('food.index');
Route::get('/food/category/{category}', [Web\PublicFoodController::class, 'category'])->name('food.category');
Route::get('/food/{slug}', [Web\PublicFoodController::class, 'show'])->name('food.show');

Route::get('/food_sitemap.xml', [Web\FoodSitemapXmlController::class, 'food'])->name('food.sitemap');

Route::get('/post', [Web\PublicPostController::class, 'index'])->name('post.index');
Route::get('/post/category/{category}', [Web\PublicPostController::class, 'category'])->name('post.category');
Route::get('/post/{slug}', [Web\PublicPostController::class, 'show'])->name('post.show');

Route::get('/{locale}/post', [Web\PublicPostController::class, 'index'])->where('locale', 'mn')->name('post.locale.index');
Route::get('/{locale}/post/{slug}', [Web\PublicPostController::class, 'show'])->where('locale', 'mn')->name('post.locale.show');
Route::get('/{locale}/post/category/{category}', [Web\PublicPostController::class, 'category'])->where('locale', 'mn')->name('post.locale.category');

Route::get('/post_sitemap.xml', [Web\PostSitemapXmlController::class, 'post'])->name('post.sitemap');

Route::post('/profile/timezone', [Web\UserTimezoneController::class, 'update'])
    ->middleware('throttle:10,1')
    ->name('profile.timezone.update');

Route::get('/translations/{locale}', Web\TranslationController::class)
    ->whereAlpha('locale')
    ->name('translations.show');

Route::view('/ai-nutritionist', 'ai-nutritionist')->name('ai-nutritionist');
Route::view('/ai-health-coach', 'ai-health-coach')->name('ai-health-coach');
Route::view('/ai-personal-trainer', 'ai-personal-trainer')->name('ai-personal-trainer');
Route::view('/meet-altani', 'meet-altani')->name('meet-altani');
Route::view('/for-dietitians', 'for-dietitians')->name('for-dietitians');

Route::middleware(['auth'])->group(function (): void {
    Route::get('disclaimer', [Web\DisclaimerController::class, 'show'])->name('disclaimer.show');
    Route::post('disclaimer', [Web\DisclaimerController::class, 'accept'])
        ->middleware('throttle:6,1')
        ->name('disclaimer.accept');
});

Route::middleware(['auth', 'verified', EnsureDisclaimerAccepted::class])->group(function (): void {
    Route::get('dashboard', [Web\DashboardController::class, 'show'])->name('dashboard');
    Route::post('privacy-policy/acknowledgement', Web\AcknowledgePrivacyPolicyController::class)->name('privacy-policy.acknowledge');
    Route::post('health-data-consent', Web\AcceptHealthDataConsentController::class)->name('health-data-consent.store');

    Route::get('/chat', [Web\ChatController::class, 'index'])->name('chat.index');

    Route::get('/chat/create/{conversationId}', [Web\ChatController::class, 'create'])
        ->name('chat.create');
    Route::post('/chat/create/{conversationId}', [Web\ChatController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('chat.store');
    Route::delete('/chat/{conversation}', [Web\ChatController::class, 'destroy'])
        ->name('chat.destroy');
    Route::patch('/chat/{conversation}/pin', [Web\ChatController::class, 'pin'])
        ->name('chat.pin');
    Route::patch('/chat/{conversation}/unpin', [Web\ChatController::class, 'unpin'])
        ->name('chat.unpin');
    Route::patch('/chat/{conversation}/keep', [Web\ChatController::class, 'keep'])
        ->name('chat.keep');
    Route::patch('/chat/{conversation}/unkeep', [Web\ChatController::class, 'unkeep'])
        ->name('chat.unkeep');
    Route::post('chat/stream/{conversation}', Web\BroadcastChatController::class)
        ->name('chat.stream');
    Route::post('chat/stream/{conversation}/stop', Web\ChatStopController::class)
        ->name('chat.stream.stop');
    Route::get('chat/stream/{conversation}/events', Web\ChatStreamEventsController::class)
        ->name('chat.stream.events');

    Route::post('conversations/{conversation}/approvals', Web\ApprovalDecisionController::class)
        ->name('approvals.decide');

    Route::post('meal-plans', Web\StoreMealPlanController::class)->name('meal-plans.store');
    Route::get('meal-plans', Web\ShowMealPlansController::class)->name('meal-plans.index');
    Route::get('meal-plans/{mealPlan}/print', Web\PrintMealPlanController::class)->name('meal-plans.print');
    Route::post('meal-plans/{mealPlan}/generate-day', Web\GenerateMealDayController::class)->name('meal-plans.generate-day');
    Route::post('meal-plans/{mealPlan}/regenerate-day', Web\RegenerateMealPlanDayController::class)->name('meal-plans.regenerate-day');
    Route::post('meal-plans/regenerate', [Web\RegenerateMealPlanController::class, 'store'])->name('meal-plans.regenerate');

    Route::get('meal-plans/{mealPlan}/grocery-list', [Web\GroceryListController::class, 'show'])->name('meal-plans.grocery-list.show');
    Route::post('meal-plans/{mealPlan}/grocery-list', [Web\GroceryListController::class, 'store'])->name('meal-plans.grocery-list.store');
    Route::get('meal-plans/{mealPlan}/grocery-list/print', Web\PrintGroceryListController::class)->name('meal-plans.grocery-list.print');
    Route::patch('grocery-items/{groceryItem}/toggle', [Web\GroceryListController::class, 'toggleItem'])->name('grocery-items.toggle');

    Route::get('health-entries', Web\HealthEntry\ListHealthEntryController::class)->name('health-entries.index');
    Route::get('health-entries/logged-dates', Web\HealthEntry\ListLoggedDatesController::class)->name('health-entries.logged-dates');
    Route::post('health-entries', Web\HealthEntry\StoreHealthEntryController::class)->name('health-entries.store');
    Route::post('health-entries/check-in', Web\HealthEntry\StoreDailyCheckInController::class)->name('health-entries.check-in.store');
    Route::post('health-entries/weight', Web\HealthEntry\StoreDailyWeightController::class)->name('health-entries.weight.store');
    Route::post('health-entries/water', Web\HealthEntry\StoreWaterIntakeController::class)->name('health-entries.water.store');
    Route::get('health-entries/{healthSyncSample}', Web\HealthEntry\ShowHealthEntryController::class)->whereNumber('healthSyncSample')->name('health-entries.show');
    Route::put('health-entries/{healthSyncSample}', Web\HealthEntry\UpdateHealthEntryController::class)->name('health-entries.update');
    Route::delete('health-entries/{healthSyncSample}', Web\HealthEntry\DestroyHealthEntryController::class)->name('health-entries.destroy');
    Route::get('health-entries/{group}/photo', Web\HealthEntry\ShowMealPhotoController::class)->whereUuid('group')->name('health-entries.photo');

    Route::prefix('app/snap-to-track')
        ->name('snap-to-track.')
        ->group(function (): void {
            Route::get('/', Web\SnapToTrack\ShowSnapToTrackController::class)->name('index');
            Route::post('analyze', Web\SnapToTrack\AnalyzeSnapToTrackPhotoController::class)
                ->middleware('throttle:photo-scans')
                ->name('analyze');
            Route::get('save/{draft}', Web\SnapToTrack\SaveSnapToTrackMealController::class)->name('save');
            Route::post('save/{draft}/photo', Web\SnapToTrack\StoreSnapToTrackPhotoController::class)->name('save.photo');
            Route::post('estimate-item', Web\SnapToTrack\EstimateSnapToTrackItemController::class)
                ->middleware('throttle:20,1')
                ->name('estimate-item');
        });
});

Route::middleware(['auth', 'verified'])->prefix('onboarding')->name('onboarding.')->group(function (): void {
    Route::get('/', fn () => to_route('onboarding.biometrics.show'));

    Route::get('/biometrics', [Web\OnboardingController::class, 'showBiometrics'])->name('biometrics.show');
    Route::post('/biometrics', [Web\OnboardingController::class, 'storeBiometrics'])->name('biometrics.store');

    Route::get('/identity', [Web\OnboardingController::class, 'showIdentity'])->name('identity.show');
    Route::post('/identity', [Web\OnboardingController::class, 'storeIdentity'])->name('identity.store');

    Route::get('/dietary-preferences', [Web\OnboardingController::class, 'showDietaryPreferences'])->name('dietary.show');
    Route::post('/dietary-preferences', [Web\OnboardingController::class, 'storeDietaryPreferences'])->name('dietary.store');

    Route::get('/completion', [Web\OnboardingController::class, 'showCompletion'])->name('completion.show');
});

Route::get('/checkout/start/{product}', Web\Checkout\StartPhotoSubscriptionController::class)->name('checkout.start');

Route::get('/checkout/subscription', Web\Checkout\CashierShowSubscriptionController::class)
    ->name('checkout.subscription');
Route::post('/checkout/scan-pack', Web\Checkout\StartScanPackCheckoutController::class)
    ->middleware('throttle:checkout')
    ->name('checkout.scan-pack');
Route::post('/checkout/subscription', Web\Checkout\CashierSubscriptionController::class)
    ->middleware('throttle:checkout')
    ->name('checkout.subscription.store');

Route::middleware('auth')->group(function (): void {
    Route::delete('user', [Web\UserController::class, 'destroy'])->name('user.destroy');

    Route::redirect('settings', '/settings/profile');
    Route::get('settings/profile', [Web\UserProfileController::class, 'edit'])->name('user-profile.edit');
    Route::patch('settings/profile', [Web\UserProfileController::class, 'update'])->name('user-profile.update');

    Route::get('settings/notifications', [Web\UserNotificationsController::class, 'edit'])->name('user-notifications.edit');
    Route::patch('settings/notifications', [Web\UserNotificationsController::class, 'update'])->name('user-notifications.update');

    Route::get('settings/privacy', [Web\UserPrivacyController::class, 'edit'])->name('user-privacy.edit');
    Route::patch('settings/privacy', [Web\UserPrivacyController::class, 'update'])->name('user-privacy.update');

    Route::get('settings/billing', [Web\BillingHistoryController::class, 'index'])->name('billing.index');

    Route::get('settings/password', [Web\UserPasswordController::class, 'edit'])->name('password.edit');
    Route::get('settings/passkeys', [Web\UserPasskeyController::class, 'edit'])
        ->middleware('password.confirm')
        ->name('passkeys.edit');
    Route::put('settings/password', [Web\UserPasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.update');

    Route::get('settings/appearance', fn () => Inertia::render('appearance/update'))->name('appearance.edit');

    Route::get('settings/household', [Web\HouseholdController::class, 'edit'])->name('household.edit');
    Route::patch('settings/household', [Web\HouseholdController::class, 'update'])->name('household.update');

    Route::get('settings/integrations', [Web\IntegrationsController::class, 'edit'])->name('integrations.edit');
    Route::post('settings/integrations/{platform}/token', [Web\IntegrationsController::class, 'connect'])->name('integrations.platform.token');
    Route::delete('settings/integrations/{platform}', [Web\IntegrationsController::class, 'disconnect'])->name('integrations.platform.destroy');

    Route::get('settings/two-factor', [Web\UserTwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');

    Route::get('/checkout/success', Web\Checkout\CashierShowSubscriptionController::class)
        ->name('checkout.success');
    Route::get('/checkout/cancel', Web\Checkout\CashierShowSubscriptionController::class)
        ->name('checkout.cancel');

    Route::get('/billing-portal', function (Request $request) {
        $user = $request->user();

        abort_if($user === null, 401);

        return $user->redirectToBillingPortal(route('checkout.subscription'));
    })->name('billing.portal');
});

Route::get('/auth/google/callback', [Web\Auth\SocialiteController::class, 'callback'])->name('auth.google.callback');

Route::middleware('guest')->group(function (): void {
    Route::get('register', [Web\UserController::class, 'create'])
        ->name('register');
    Route::post('register', [Web\UserController::class, 'store'])
        ->name('register.store');

    Route::get('reset-password/{token}', [Web\UserPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('reset-password', [Web\UserPasswordController::class, 'store'])
        ->name('password.store');

    Route::get('forgot-password', [Web\UserEmailResetNotification::class, 'create'])
        ->name('password.request');
    Route::post('forgot-password', [Web\UserEmailResetNotification::class, 'store'])
        ->name('password.email');

    Route::get('login', [Web\Auth\SessionController::class, 'create'])
        ->name('login');
    Route::post('login', [Web\Auth\SessionController::class, 'store'])
        ->name('login.store');

    Route::get('/auth/google/redirect', [Web\Auth\SocialiteController::class, 'redirect'])->name('auth.google.redirect');
});

Route::middleware('auth')->group(function (): void {
    Route::get('verify-email', [Web\UserEmailVerificationNotificationController::class, 'create'])
        ->name('verification.notice');
    Route::post('email/verification-notification', [Web\UserEmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('verify-email/{id}/{hash}', [Web\UserEmailVerification::class, 'update'])
        ->middleware(['signed:relative', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('logout', [Web\Auth\SessionController::class, 'destroy'])
        ->name('logout');
});
