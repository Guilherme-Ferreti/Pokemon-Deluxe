import type { PokemonGender, PokemonType } from '@/shared/types/enums';

export type PokemonToList = {
  id: string;
  name: string;
  gender: PokemonGender;
  portrait: string | null;
  isShiny: boolean;
  level: number;
  boost: number;
  types: PokemonType[];
};

export type ListingRules = {
  fee: number;
  days: number;
  lookingForMaxLength: number;
};

export type TradeCandidatePokemon = PokemonToList & {
  untradeableReason: string | null;
};
