<?php

declare(strict_types=1);

namespace App\Actions;

use App\Ai\Agents\NutritionLabelMatcherAgent;
use App\Data\Billing\PhotoModel;
use App\Data\FoodAnalysisData;
use App\Data\NutritionLabelColumnData;
use App\Data\NutritionLabelData;
use App\Models\User;
use App\Utilities\Base64Image;
use Carbon\CarbonInterface;
use Laravel\Ai\Files\Base64Image as Attachment;
use Throwable;

final readonly class MatchNutritionLabel
{
    public function __construct(private ApplyNutritionLabel $apply, private NutritionLabelMatcherAgent $agent) {}

    /**
     * @param  array<string, mixed>  $panel
     */
    public function handle(FoodAnalysisData $baseline, array $panel, string $foodBase64, string $foodMimeType, Base64Image $labelPhoto, ?PhotoModel $model = null, ?User $user = null, ?CarbonInterface $deadline = null): FoodAnalysisData
    {
        $applied = [];
        $first = $this->apply->handle($baseline, $panel, appliedColumns: $applied);
        $pending = array_diff_key($baseline->items->items(), $applied);
        $label = NutritionLabelData::from($panel);
        $agent = $this->agent->forModelUser($user)->withDeadline($deadline);
        if ($pending === [] || $label->productAliases === [] || ! array_any($label->columns, fn (NutritionLabelColumnData $column): bool => $column->hasSupportedBasis()) || ! $agent->hasTimeLeft()) {
            return $first;
        }

        $items = [];
        foreach ($baseline->items as $index => $item) {
            $items[] = ['item_index' => $index, 'name' => $item->name, 'match_name' => $item->matchName, 'portion' => $item->portion,
                'count' => $item->count, 'count_unit' => $item->countUnit, 'count_kind' => $item->countKind];
        }

        $columns = [];
        foreach ($label->columns as $key => $column) {
            $columns[] = ['column_index' => $key, 'flavor' => $column->flavor, 'flavor_aliases' => $column->flavorAliases,
                'shared_flavors' => $column->sharedFlavors, 'basis_kind' => $column->basisKind,
                'printed_basis' => $column->basisText, 'inner_units' => $column->innerUnitAliases, 'printed_pack_equivalence' => $column->packageCountText];
        }

        try {
            $request = ['requested_item_indices' => array_keys($pending), 'fixed_items' => $items,
                'product_aliases' => $label->productAliases, 'declarations' => $columns];
            $response = $agent->prompt(
                'Match the requested indices in this JSON: '.json_encode($request, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                attachments: [new Attachment($foodBase64, $foodMimeType), new Attachment($labelPhoto->base64(), $labelPhoto->mimeType)],
                provider: ($model ?? PhotoModel::standard())->providers(),
            )->toArray();
            $decisions = $response['decisions'] ?? [];
            if (! is_array($decisions)) {
                return $first;
            }

            $byItem = [];
            foreach ($decisions as $decision) {
                if (is_array($decision) && is_int($index = $decision['item_index'] ?? null) && isset($pending[$index])) {
                    $byItem[$index][] = $decision;
                }
            }

            $matches = [];
            $used = array_values($applied);
            foreach ($byItem as $index => $candidates) {
                if (count($candidates) !== 1) {
                    continue;
                }

                $choice = $candidates[0];
                $decision = $choice['decision'] ?? null;
                $column = $choice['column_index'] ?? null;
                $foodEvidence = $choice['food_evidence'] ?? null;
                $labelEvidence = $choice['label_evidence'] ?? null;
                if (! is_string($decision)) {
                    continue;
                }

                if (! is_string($foodEvidence)) {
                    continue;
                }

                if (! is_string($labelEvidence)) {
                    continue;
                }

                if (! is_int($column)) {
                    continue;
                }

                if (! isset($label->columns[$column])) {
                    continue;
                }

                if (mb_trim($foodEvidence) === '') {
                    continue;
                }

                if (mb_trim($labelEvidence) === '') {
                    continue;
                }

                if (! $this->acceptsDeclaration($decision, $label->columns[$column], $label)) {
                    continue;
                }

                if ($decision === 'single_declaration' && count($items) > 1) {
                    continue;
                }

                $matches[$index] = ['column' => $column, 'same_unit' => ($choice['same_unit'] ?? null) === true];
                $used[] = $column;
            }

            $reuse = array_count_values($used);
            foreach ($matches as $index => $match) {
                if ($reuse[$match['column']] > 1 && ! $label->hasOneReusableColumn()) {
                    unset($matches[$index]);
                }
            }

            return $matches === [] ? $first : $this->apply->handle($baseline, $panel, $matches);
        } catch (Throwable $throwable) {
            report($throwable);

            return $first;
        }
    }

    private function acceptsDeclaration(string $decision, NutritionLabelColumnData $column, NutritionLabelData $label): bool
    {
        return match ($decision) {
            'flavor_declaration' => $column->flavor !== null,
            'shared_declaration', 'single_declaration' => $label->hasOneCommonColumn(),
            default => false,
        };
    }
}
