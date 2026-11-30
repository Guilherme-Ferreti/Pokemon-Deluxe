<?php

declare(strict_types=1);

namespace App\Missions\Http\Web\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ClaimMissionRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'acceptOverflow' => ['sometimes', 'boolean'],
        ];
    }
}
