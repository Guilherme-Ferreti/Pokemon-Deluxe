import type { PokemonGender } from '@/shared/types/enums/PokemonGender';
import type { PokemonType } from '@/shared/types/enums/PokemonType';

export type PokemonDetailsMove = {
  id: string;
  name: string;
  type: PokemonType;
  power: number | null;
  isZMove: boolean;
  isDynamaxMove: boolean;
};

export type PokemonDetails = {
  id: string;
  name: string;
  frontSprite: string | null;
  gender: PokemonGender;
  types: PokemonType[];
  isShiny: boolean;
  level: number;
  boost: number;
  stats: {
    hp: number;
    attack: number;
    damageTaken: number;
  };
  activeMoves: PokemonDetailsMove[];
  knownMoves: PokemonDetailsMove[];
  pokeball: {
    name: string;
    sprite: string | null;
  };
  originalTrainerName: string | null;
};
