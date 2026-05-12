<?php

namespace App\Http\Requests;

use App\Enums\AdjustmentStatus;
use App\Models\Invoice;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdjustmentInvoiceRequest extends FormRequest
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

            'adjustment_ids' => ['required', 'array', 'min:1'],
            'adjustment_ids.*' => [
                'integer',
                Rule::exists('adjustments', 'id')
                    ->where('project_id', $project->id)
                    ->where('team_id', $this->user()->team_id)
                    ->where('status', AdjustmentStatus::Proposed->value),
            ],
        ];
    }
}
