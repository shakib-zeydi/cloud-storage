<?php

namespace Modules\Storage\Http\Requests\File;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreFileRequest extends FormRequest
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
            'file' => ['required', 'file', 'max:102400'],
            'folder' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public static function nameRules(): array
    {
        return [
            'required', 'string', 'max:255',
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && (in_array($value, ['.', '..'], true) || strpbrk($value, '/\\') !== false || preg_match('/[\x00-\x1f\x7f]/', $value))) {
                    $fail('نام فایل معتبر نیست.');
                }
            },
        ];
    }
}
