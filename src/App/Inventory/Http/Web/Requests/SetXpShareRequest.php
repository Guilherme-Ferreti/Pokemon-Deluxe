<?php

declare(strict_types=1);

namespace App\Inventory\Http\Web\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SetXpShareRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'isEnabled' => ['required', 'boolean'],
        ];
    }
}
