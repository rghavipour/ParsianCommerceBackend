<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RequestOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            /** Iranian mobile number in 09xxxxxxxxx format (e.g. 09123456789) */
            'mobile' => ['required', 'string', 'regex:/^09\d{9}$/'],
        ];
    }
}
