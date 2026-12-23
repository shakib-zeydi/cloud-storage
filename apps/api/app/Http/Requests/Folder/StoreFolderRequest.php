<?php

namespace App\Http\Requests\Folder;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFolderRequest extends FormRequest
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
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('folders', 'id')->where('user_id', $this->user()->id)->whereNull('deleted_at'),
            ],
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/\A\p{L}+(?:-\p{L}+)*\z/u',
                'unique:folders,name',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'وارد کردن :attribute الزامی است.',
            'name.string' => ':attribute باید متن باشد.',
            'name.max' => ':attribute باید حداکثر 255 کاراکتر باشد.',
            'name.regex' => ':attribute باید فقط شامل حروف باشد و کلمات با یک خط تیره (-) از هم جدا شوند.',
        ];
    }
}
