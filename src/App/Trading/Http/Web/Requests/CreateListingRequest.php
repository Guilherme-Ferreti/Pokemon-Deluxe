<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CreateListingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pokemonId'  => ['required', 'string'],
            'lookingFor' => ['nullable', 'string', 'max:' . (int) config('game.trading.looking_for_max_length')],
        ];
    }
}
