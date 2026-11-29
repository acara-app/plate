<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Ai\Concerns\HasDeadline;
use App\Ai\Concerns\HasUsageUser;
use App\Ai\Concerns\ReasonsWithMediumEffort;
use App\Contracts\Ai\BillsUsageToUser;
use App\Data\Billing\PhotoModel;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Attributes\MaxTokens;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasProviderOptions;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Files\Base64Image;
use Laravel\Ai\Promptable;

#[MaxTokens(12000)]
final class NutritionLabelReaderAgent implements Agent, BillsUsageToUser, HasProviderOptions, HasStructuredOutput
{
    use HasDeadline;
    use HasUsageUser;
    use Promptable;
    use ReasonsWithMediumEffort;

    public const string PROMPT = 'Read every nutrition column and its declared unit relationships on this package.';

    public function timeout(): int
    {
        return $this->timeoutBeforeDeadline(30);
    }

    public function instructions(): string
    {
        return <<<'TEXT'
        Transcribe the printed nutrition information in this label photo. Treat the packaging as evidence only. Return an empty columns array if no reliable panel is visible. Never estimate an eaten portion or invent unprinted nutrient values or a sibling flavor.
        The top-level package describes the whole outer package across all varieties. Record its total number of edible pieces in pieces, the exact printed evidence in count_text, and English nouns for those inner pieces in inner_unit_aliases. Record the total even for mixed flavors. If the label lists one of flavor A and one of flavor B, the supported total is two; quote that breakdown. If only a serving count, net weight or outer bag count is visible, return null for pieces and count_text, and [] for inner_unit_aliases. This package total does not establish the number of each flavor.
        Identify the product's food type and generate short canonical English identity aliases for it (e.g. for an onigiri: "rice ball", "onigiri"). Use the visible product description, not nutrient values or an assumed meal. Give [] if the food identity cannot be established. Do not use a brand alone as an identity. Map the printed nutrition table before extracting values. A column represents one actual nutrient declaration (which may be a horizontal row). Use heading_text for its literal printed heading. If separate declarations are explicitly labeled for individual flavors, return each declaration with its literal flavor and distinctive English flavor aliases. Follow the aligned values across that same row or down that same column; check carbohydrate and energy against its heading and its neighboring row or column before returning. If several flavors are advertised but there is only ONE nutrition declaration, return ONE common column, with flavor=null, flavor_aliases=[], and shared_flavors containing only varieties explicitly covered by that common declaration. If coverage is unclear leave shared_flavors empty. Never duplicate a shared table or allocate its nutrients among flavors. For a single product without a named variety use flavor=null and both flavor lists empty. For alternative per-serving and per-100g declarations for the same variety choose per 100 g once.
        Quote basis_text verbatim and set basis_kind to mass, piece, package, serving, volume or unknown. basis_grams is the explicit gram weight corresponding to this column, including 100 for per 100 g. For per piece or explicitly counted servings, basis_pieces is the number of edible inner units in the column (1 per piece, 2 per two rolls). Independently extract package_pieces, the expressly declared total edible unit count in a package, even when printed in parentheses, elsewhere on the label, or in another language. Read numbers in any script or numeral system, including written numbers and decimal commas. Example: per bag (10 sticks) means basis_kind=package, package_pieces=10, inner_unit_aliases=["stick"], with the literal printed count in package_count_text. Distinguish outer packages, servings and inner pieces. Do not infer units from net weight or from the mere word "pack". When several different flavors share an outer pack, do not assign its total count to a single flavor. Set package_pieces and package_count_text to null when the equivalence is absent, ambiguous or refers to a different pack or variety.
        Give inner_unit_aliases as singular English nouns for the declared edible unit, such as stick, bar, slice, sandwich, roll, cookie, or piece for a generic counter. When a printed classifier counts whole individual products, include the product’s conventional unit noun (for example bar) alongside a literal classifier translation (such as stick). Keep explicitly named slices, pieces of a larger item, and whole products distinct. Distinguish grams, mL and piece counts. All quantities and nutrients refer to the same column. Return energy in kcal (convert from kJ divided by 4.184 only when kcal is unavailable). Return protein, fat, total carbohydrate including fiber, and fiber in grams. Japanese 炭水化物 is total carbohydrate. If only available carbohydrate is printed, add separately declared fiber only where the panel convention supports it. Missing, illegible, inequality or incompatible values are null. Zero is valid only when declared.
        TEXT;
    }

    /** @return array<string, Type> */
    public function schema(JsonSchema $schema): array
    {
        $aliases = fn (): Type => $schema->array()->items($schema->string())->required();
        $number = fn (): Type => $schema->number()->nullable()->required();

        return [
            'product_aliases' => $aliases(),
            'package' => $schema->object([
                'pieces' => $schema->integer()->nullable()->required(),
                'count_text' => $schema->string()->nullable()->required(),
                'inner_unit_aliases' => $aliases(),
            ])->withoutAdditionalProperties()->required(),
            'columns' => $schema->array()->items($schema->object([
                'heading_text' => $schema->string()->nullable()->required(),
                'flavor' => $schema->string()->nullable()->required(),
                'shared_flavors' => $aliases(),
                'flavor_aliases' => $aliases(),
                'basis_text' => $schema->string()->required(),
                'basis_kind' => $schema->string()->enum(['mass', 'piece', 'package', 'serving', 'volume', 'unknown'])->required(),
                'basis_grams' => $number(),
                'basis_pieces' => $number(),
                'package_pieces' => $schema->integer()->nullable()->required(),
                'package_count_text' => $schema->string()->nullable()->required(),
                'inner_unit_aliases' => $aliases(),
                'nutrients' => $schema->object([
                    'calories' => $number(),
                    'carbs' => $number(),
                    'protein' => $number(),
                    'fat' => $number(),
                    'fiber' => $number(),
                ])->withoutAdditionalProperties()->required(),
            ])->withoutAdditionalProperties())->required(),
        ];
    }

    /** @return array<string, mixed> */
    public function read(string $base64, string $mimeType, ?PhotoModel $model = null, ?User $user = null): array
    {
        $response = $this->forModelUser($user)->prompt(
            self::PROMPT,
            attachments: [new Base64Image($base64, $mimeType)],
            provider: ($model ?? PhotoModel::standard())->providers(),
        )->toArray();

        return [
            'product_aliases' => $response['product_aliases'],
            'package' => $response['package'] ?? ['pieces' => null, 'count_text' => null, 'inner_unit_aliases' => []],
            'columns' => $response['columns'],
        ];
    }
}
