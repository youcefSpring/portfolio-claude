<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreTagRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() && ($this->user()->isAdmin() || $this->user()->isTeacher());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        $tag = $this->route('tag');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('tags')->ignore($tag)],
            // The last rule keeps slugs clear of the fixed /admin/tags/... URLs
            'slug' => [Rule::requiredIf($this->filled('name')), 'nullable', 'string', 'max:100', Rule::unique('tags')->ignore($tag), Rule::notIn(['create', 'bulk-delete-unused'])],
        ];
    }

    /**
     * Get the custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Tag name is required.',
            'name.max' => 'Tag name cannot exceed 100 characters.',
            'name.unique' => 'A tag with this name already exists.',
            'slug.required' => 'Please enter a slug using letters or numbers.',
            'slug.not_in' => 'This slug is reserved. Please choose a different one.',
            'slug.unique' => 'This slug is already taken. Please choose a different one.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $tag = $this->route('tag');
        $name = (string) $this->input('name');
        $slug = (string) $this->input('slug');

        // Follow the name unless the user typed a slug of their own
        $renamed = $tag && $slug === $tag->slug && $name !== $tag->name;

        $this->merge(['slug' => Str::slug($slug === '' || $renamed ? $name : $slug)]);
    }
}