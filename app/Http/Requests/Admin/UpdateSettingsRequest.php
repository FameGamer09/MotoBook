<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'global_delivery_fee' => ['required', 'numeric', 'min:0', 'max:100000'],
            'bulk_min_orders' => ['required', 'integer', 'min:1', 'max:10000'],
            'bulk_discount_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'delay_threshold_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'max_refund_amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
        ];
    }
}
