<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVotingSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'candidate_user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->whereNot('role', 'admin'),
            ],
            'deadline' => ['required', 'date', 'after:now'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
