<?php

namespace App\Http\Requests;

use App\Enums\AdjustmentKind;
use App\Models\Adjustment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [Adjustment::class, $this->route('project')]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'kind' => ['required', Rule::enum(AdjustmentKind::class)],
            'source_feature_id' => [
                'nullable',
                'integer',
                Rule::exists('features', 'id')
                    ->where('team_id', $this->user()->team_id)
                    ->where(function ($q) use ($project): void {
                        $q->whereIn(
                            'category_id',
                            $project->categories()->pluck('id'),
                        );
                    }),
                // Add adjustments shouldn't reference an existing feature
                Rule::prohibitedIf(fn () => $this->input('kind') === AdjustmentKind::Add->value),
            ],
            'name_en' => ['required', 'string', 'max:255'],
            'name_ar' => ['required', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:-99999999.99', 'max:99999999.99'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
