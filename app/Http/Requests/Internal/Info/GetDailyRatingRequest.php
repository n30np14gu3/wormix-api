<?php

namespace App\Http\Requests\Internal\Info;

use Illuminate\Foundation\Http\FormRequest;

class GetDailyRatingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'Yesterday' => 'required|boolean',
        ];
    }
}
