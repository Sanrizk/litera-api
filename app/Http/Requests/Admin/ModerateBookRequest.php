<?php

namespace App\Http\Requests\Admin;

use App\Models\Book;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([Book::STATUS_APPROVED, Book::STATUS_REJECTED])],
            'rejection_note' => ['nullable', 'string', 'required_if:status,'.Book::STATUS_REJECTED, 'max:1000'],
        ];
    }
}
