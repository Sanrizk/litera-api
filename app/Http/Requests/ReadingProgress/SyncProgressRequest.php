<?php

namespace App\Http\Requests\ReadingProgress;

use App\Models\ReadingProgress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'last_page' => ['required', 'integer', 'min:1'],
            'percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['required', 'string', Rule::in([
                ReadingProgress::STATUS_READING,
                ReadingProgress::STATUS_FINISHED,
                ReadingProgress::STATUS_ON_HOLD,
            ])],
        ];
    }
}
