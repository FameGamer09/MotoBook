<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class StoreRiderSecurityTopUpRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isRider() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:100000'],
            'payment_method' => ['required', 'in:gcash,cash'],
            'payment_reference' => ['nullable', 'string', 'max:100', 'required_if:payment_method,gcash'],
            'payment_proof' => [
                'nullable',
                'required_if:payment_method,gcash',
                File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max('5mb'),
            ],
        ];
    }
}
