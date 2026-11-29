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
use Laravel\Ai\Files\Base64Image as Attachment;
use Throwable;

final readonly class MatchNutritionLabel
{
    public function __construct(private ApplyNutritionLabel $apply, private NutritionLabelMatcherAgent $agent) {}

    /**
     * @param  array<string, mixed>  $panel
     * @param  array<int, array<string, mixed>>  $trace
     */
    public function handle(FoodAnalysisData $baseline, array $panel, string $foodBase64, string $foodMimeType, Base64Image $labelPhoto, ?PhotoModel $model = null, ?User $user = null, array &$trace = []): FoodAnalysisData
    {
        $first = $this->apply->handle($baseline, $panel, $trace);
        $pending = array_filter($trace, fn (array $row): bool => $row['status'] === 'fallback');
        $label = NutritionLabelData::from($panel);
        if ($pending === [] || $label->columns === [] || $label->productAliases === []) {
            return $first;
        }

        $items = [];
        foreach ($baseline->items as $index => $item) {
            $items[] = ['item_index' => $index, 'name' => $item->name, 'match_name' => $item->matchName, 'portion' => $item->portion];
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
            $response = $this->agent->forModelUser($user)->prompt(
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
            $observations = [];
            $used = [];
            foreach ($trace as $row) {
                if (is_int($selected = $row['column_index'] ?? null)) {
                    $used[] = $selected;
                }
            }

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

                $observations[$index] = ['decision' => $decision, 'food_evidence' => $foodEvidence, 'label_evidence' => $labelEvidence];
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

                if (! $this->acceptsDeclaration($decision, $label->columns[$column], count($columns))) {
                    continue;
                }

                if ($decision === 'single_declaration' && count($items) > 1) {
                    $observations[$index]['rejection'] = 'whole_product_scope_ambiguous';

                    continue;
                }

                $unit = $choice['same_inner_unit'] ?? null;
                $matches[$index] = ['column' => $column, 'unit' => is_string($unit) ? $unit : null];
                $used[] = $column;
            }

            $reuse = array_count_values($used);
            foreach ($matches as $index => $match) {
                $column = $label->columns[$match['column']];
                if ($reuse[$match['column']] > 1 && (count($columns) !== 1 || $column->flavor !== null
                    || ! in_array($column->basisKind, ['mass', 'piece', 'serving'], true))) {
                    unset($matches[$index]);
                }
            }

            $result = $matches === [] ? $first : $this->apply->handle($baseline, $panel, $trace, $matches);
            foreach ($observations as $index => $observation) {
                $trace[$index]['visual_match'] = $observation;
                if (isset($observation['rejection'])) {
                    $trace[$index]['reason'] = $observation['rejection'];
                }
            }

            return $result;
        } catch (Throwable $throwable) {
            report($throwable);

            return $first;
        }
    }

    private function acceptsDeclaration(string $decision, NutritionLabelColumnData $column, int $count): bool
    {
        return match ($decision) {
            'flavor_declaration' => $column->flavor !== null,
            'shared_declaration', 'single_declaration' => $count === 1 && $column->flavor === null,
            default => false,
        };
    }
}
