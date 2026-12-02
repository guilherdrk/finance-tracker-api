<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100', Rule::unique('categories')
                ->where(fn ($query) => $query->where('user_id', $this->user()->id)
                    ->where('type', $this->input('type')))
                ->ignore($this->route('category'))],
            'type' => ['required', Rule::enum(TransactionType::class)],
        ];
    }
}
