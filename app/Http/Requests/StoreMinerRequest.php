<?php

namespace App\Http\Requests;

use App\Rules\StratumUrl;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMinerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'ip_address' => [
                'required', 'ip',
                Rule::unique('miners')->where('user_id', $this->user()->id),
            ],
            'pool_url' => ['required', new StratumUrl],
            'worker_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-z0-9._-]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'ip_address.unique' => 'You already registered a miner with this IP address.',
            'worker_name.regex' => 'The worker name may only contain letters, numbers, dots, dashes and underscores.',
        ];
    }
}
