<?php

namespace App\Http\Requests;

use App\Enums\DiscountType;
use App\Models\Invoice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [Invoice::class, $this->route('project')]) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $project = $this->route('project');

        return [
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'discount_type' => ['nullable', Rule::enum(DiscountType::class)],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'required_with:discount_type'],
            'discount_label' => ['nullable', 'string', 'max:255'],

            'feature_ids' => ['required', 'array', 'min:1'],
            'feature_ids.*' => [
                'integer',
                Rule::exists('features', 'id')
                    ->where('team_id', $this->user()->team_id)
                    ->where(function ($q) use ($project): void {
                        $q->whereIn(
                            'category_id',
                            $project->categories()->pluck('id'),
                        );
                    }),
            ],

            'milestones' => ['array'],
            'milestones.*.name' => ['required_with:milestones', 'string', 'max:255'],
            'milestones.*.amount' => ['required_with:milestones', 'numeric', 'min:0'],
            'milestones.*.due_date' => ['nullable', 'date'],
        ];
    }
}
