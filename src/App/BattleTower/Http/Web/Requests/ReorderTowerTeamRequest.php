<?php

declare(strict_types=1);

namespace App\BattleTower\Http\Web\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ReorderTowerTeamRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pokemonIds'   => ['required', 'array', 'size:' . (int) config('game.battle_tower.player_team_size')],
            'pokemonIds.*' => ['required', 'string', 'distinct'],
        ];
    }
}
