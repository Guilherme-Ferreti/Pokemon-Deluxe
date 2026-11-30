<?php

declare(strict_types=1);

namespace App\Trading\Http\Web\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class MakeOfferRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pokemonIds'              => ['present', 'array', 'max:' . (int) config('game.trading.max_offer_pokemon')],
            'pokemonIds.*'            => ['required', 'string', 'distinct'],
            'items'                   => ['present', 'array', 'max:' . (int) config('game.trading.max_offer_items')],
            'items.*.inventoryItemId' => ['required', 'string', 'distinct'],
            'items.*.quantity'        => ['required', 'integer', 'min:1'],
        ];
    }
}
