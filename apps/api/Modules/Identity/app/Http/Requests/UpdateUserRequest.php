<?php

namespace Modules\Identity\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'current_password' => [
                Rule::requiredIf(fn () => $this->requiresCurrentPassword()),
                'nullable',
                'string',
                'current_password',
            ],
        ];
    }

    private function requiresCurrentPassword(): bool
    {
        return ($this->filled('email') && $this->input('email') !== $this->user()->email) || $this->filled('password');
    }
}
