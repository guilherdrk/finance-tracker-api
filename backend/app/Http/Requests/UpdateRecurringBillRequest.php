<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\BillingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRecurringBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $this->user()->id)],
            'name' => ['required', 'string', 'max:120'],
            'billing_type' => ['required', Rule::enum(BillingType::class)],
            'default_amount_cents' => ['required', 'integer', 'min:1'],
            'due_day' => ['required', 'integer', 'between:1,31'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
