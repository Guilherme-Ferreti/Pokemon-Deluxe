import type { PokemonToList } from '@/shared/types/response';

export type { ListingRules, PokemonToList } from '@/shared/types/response';

export type TradeCandidatePokemon = PokemonToList & {
  untradeableReason: string | null;
};
