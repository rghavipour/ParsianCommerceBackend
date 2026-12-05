<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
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
            /** User mobile number in 09xxxxxxxxx format */
            'mobile' => ['required', 'string', 'regex:/^09\d{9}$/'],
            /** 6-digit one-time verification code sent via SMS */
            'code' => ['required', 'string', 'digits:'.config('parsian.otp.length', 6)],
        ];
    }
}
