import type { PokemonDetails } from '@/shared/types/response/PokemonDetails';

export type TradeListingCard = {
  id: string;
  pokemon: PokemonDetails;
  sellerId: string;
  sellerName: string;
  offerCount: number;
  timeLeft: string;
};
