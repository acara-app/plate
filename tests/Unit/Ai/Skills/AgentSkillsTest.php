<?php

declare(strict_types=1);

use App\Ai\AgentRequest;
use App\Ai\Agents\AgentRunner;
use App\Ai\Agents\MealPlanSpecialist;
use App\Ai\Agents\NutritionSpecialist;
use App\Enums\DietType;
use App\Models\Conversation;
use App\Models\User;
use App\Services\ToolRegistry;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Responses\Data\ToolCall;
use Laravel\Ai\Tools\AgentTool;
use Laravel\Ai\Tools\LoadSkill;
use Laravel\Ai\Tools\ToolNameResolver;
use Tests\Helpers\TestJsonSchema;

covers(AgentRunner::class, MealPlanSpecialist::class, NutritionSpecialist::class);

$analysisReports = [
    ['ai-analyzer', '# Combined Health Review'],
    ['emergency-card', '# Emergency Wallet Card'],
    ['family-health-analyzer', '# Family History for a Primary Care Visit'],
    ['fitness-analyzer', '# Running Progress Review'],
    ['goal-analyzer', '# Walking Goal Check-In'],
    ['health-trend-analyzer', '# Blood Pressure Trend Review'],
    ['mental-health-analyzer', '# Mood and Screening Review'],
    ['nutrition-analyzer', '# Nutrition Intake Trend Review'],
    ['occupational-health-analyzer', '# Shift and Workstation Review'],
    ['rehabilitation-analyzer', '# Knee Rehabilitation Review'],
    ['sleep-analyzer', '# Sleep Diary Review'],
    ['tcm-constitution-analyzer', '# Constitution Questionnaire Review'],
    ['travel-health-analyzer', '# Pre-Travel Review'],
    ['weightloss-analyzer', '# Weight Management Phase Review'],
];

it('offers only the skills assigned to each agent', function (string $agent, array $names): void {
    $loader = collect(LoadSkill::mergeInto([], resolve($agent)))->sole();

    expect($loader->schema(new TestJsonSchema)['name']->toArray()['enum'])->toEqualCanonicalizing($names);
})->with(function () use ($analysisReports): array {
    $diets = array_map(fn (DietType $diet): string => $diet->skillName(), DietType::cases());

    return [
        'main chat' => [AgentRunner::class, array_column($analysisReports, 0)],
        'meal planning' => [MealPlanSpecialist::class, $diets],
        'nutrition' => [NutritionSpecialist::class, [...$diets, 'usda-nutrition']],
    ];
});

it('loads analysis references separately from the skill instructions', function (string $skill, string $heading, string $path = 'report-examples.md'): void {
    $user = User::factory()->create();
    $conversation = Conversation::factory()->forUser($user)->create();
    AgentRunner::fake([
        new ToolCall('read-skill', 'LoadSkill', ['name' => $skill]),
        new ToolCall('read-reference', 'LoadSkill', ['name' => $skill, 'path' => $path]),
        'Report ready.',
    ])->preventStrayPrompts();

    $response = resolve(AgentRunner::class)->runSync(new AgentRequest(
        message: 'Prepare my report.',
        conversationId: $conversation->id,
    ), $user);
    $results = $response->toolResults->pluck('result', 'id');

    expect($results->get('read-skill'))->toContain('## Safety Guardrails', $path)->not->toContain($heading);
    expect($results->get('read-reference'))->toContain($heading);
})->with([
    ...$analysisReports,
    ['emergency-card', '# Emergency card formats', 'formats.md'],
    ['health-trend-analyzer', '# Choosing a trend method', 'algorithms.md'],
]);

it('reads the requested USDA reference through the nutrition specialist', function (string $file, string $heading): void {
    NutritionSpecialist::fake([
        new ToolCall('guide', 'LoadSkill', ['name' => 'usda-nutrition']),
        new ToolCall('reference', 'LoadSkill', ['name' => 'usda-nutrition', 'path' => $file]),
        'Reference retrieved.',
    ])->preventStrayPrompts();

    $response = resolve(NutritionSpecialist::class)->prompt('Look up the requested USDA reference.');
    $results = $response->toolResults->pluck('result', 'id');

    expect($results->get('guide'))->toContain($file);
    expect($results->get('reference'))->toContain($heading);
})->with([
    ['references/dietary-guidelines-usda.md', '# Dietary Guidelines for Americans'],
    ['references/daily-servings-by-calorie-level-usda.md', '# Daily Servings by Calorie Level'],
]);

it('names only tools that exist in Plate', function (): void {
    $registry = resolve(ToolRegistry::class);
    $specialists = $registry->getSubAgents();
    $tools = [
        ...$registry->getTools(),
        ...$registry->getImageTools([]),
        ...array_map(fn (Agent $specialist): AgentTool => new AgentTool($specialist), $specialists),
        ...collect($specialists)->flatMap(fn (Agent $specialist): array => $specialist instanceof HasTools ? [...$specialist->tools()] : []),
    ];
    $names = array_map(ToolNameResolver::resolve(...), $tools);

    foreach (glob(resource_path('skills/*/SKILL.md')) as $skill) {
        preg_match_all('/`([a-z]+(?:_[a-z]+)+)`/', (string) file_get_contents($skill), $named);

        expect(array_diff($named[1], $names, ['dietary_preferences']))->toBe([], 'A skill should reference only registered tools.');
    }
});
