<?php

namespace App\Http\Requests\Admin;

use App\Services\OrientalMindoroBoundary;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePartnershipRequest extends FormRequest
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
            'store_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'branch_address' => ['required', 'string', 'max:2000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'contact_phone' => ['nullable', 'string', 'max:255'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'business_permit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'operating_hours' => ['nullable', 'string', 'max:100'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'owner_password' => ['required', 'string', 'min:8', 'max:255'],
        ];
    }

    /**
     * Get the post-validation callbacks for the request.
     *
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['latitude', 'longitude'])) {
                    return;
                }

                if (! (new OrientalMindoroBoundary)->contains((float) $this->input('latitude'), (float) $this->input('longitude'))) {
                    $validator->errors()->add('latitude', OrientalMindoroBoundary::LOCATION_ERROR_MESSAGE);
                }
            },
        ];
    }
}
