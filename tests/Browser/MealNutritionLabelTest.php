<?php

declare(strict_types=1);

use App\Models\HealthSyncSample;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(LazilyRefreshDatabase::class);

it('shows a shared label once and keeps the distinct flavor and portion basis alongside its own nutrients', function (): void {
    $user = User::factory()->create();
    $sample = HealthSyncSample::factory()->carbohydrates()->fromWeb()->create([
        'user_id' => $user->id,
        'metadata' => ['snap_to_track' => [
            'items' => [['name' => 'Biscuits', 'portion' => '2 pieces', 'calories' => 100, 'protein' => 2, 'carbs' => 12, 'fat' => 4, 'provenance' => 'model', 'label_nutrients' => ['calories', 'carbs']]],
            'nutrition_label' => [
                'package' => ['pieces' => 6, 'count_text' => '6 biscuits'],
                'columns' => [
                    [
                        'heading_text' => 'Classic assortment', 'flavor' => null, 'shared_flavors' => ['Vanilla', 'Cocoa'], 'basis_text' => 'Per 100 g',
                        'nutrients' => ['calories' => 400, 'carbs' => 35, 'protein' => 6, 'fat' => 20, 'fiber' => 0],
                    ],
                    [
                        'heading_text' => 'Berry', 'flavor' => 'Berry', 'shared_flavors' => [], 'basis_text' => 'Per biscuit',
                        'nutrients' => ['calories' => 75, 'carbs' => 10, 'protein' => null, 'fat' => null, 'fiber' => null],
                    ],
                ],
            ],
        ]],
    ]);
    $this->actingAs($user);

    $section = 'section[aria-labelledby="nutrition-label-heading"]';
    visit(route('health-entries.show', $sample, absolute: false))
        ->assertSee('From the label: Calories and Carbs')
        ->assertSeeIn($section, 'Pieces per package: 6')
        ->assertSeeIn($section, 'These values apply to Vanilla, Cocoa.')
        ->assertSeeIn($section, 'Per 100 g')
        ->assertSeeIn($section, 'Berry')
        ->assertSeeIn($section, 'Per biscuit')
        ->assertScript("Array.from(document.querySelectorAll('".$section.' dl\'), panel => Array.from(panel.querySelectorAll("dd"), cell => cell.textContent))', [
            ['400 kcal', '35 g', '6 g', '20 g', '0 g'],
            ['75 kcal', '10 g'],
        ])
        ->assertNoJavaScriptErrors();
});
