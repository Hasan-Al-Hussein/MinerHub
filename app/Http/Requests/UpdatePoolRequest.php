<?php

namespace App\Http\Requests;

use App\Rules\StratumUrl;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdatePoolRequest extends FormRequest
{
    /** Ownership is checked before validation; non-owners receive 404. */
    public function authorize(): Response
    {
        return Gate::inspect('update', $this->route('miner'));
    }

    /** Only pool_url is accepted; any other submitted field (worker_name, user_id...) is ignored. */
    public function rules(): array
    {
        return [
            'pool_url' => ['required', new StratumUrl],
        ];
    }
}
