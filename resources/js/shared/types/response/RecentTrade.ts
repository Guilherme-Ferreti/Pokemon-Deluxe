export type TradedPokemon = {
  name: string;
  level: number;
  boost: number;
  isShiny: boolean;
};

export type RecentTrade = {
  id: string;
  sellerId: string;
  sellerName: string;
  buyerId: string | null;
  buyerName: string | null;
  listedPokemon: TradedPokemon;
  offeredPokemon: TradedPokemon[];
  offeredItems: string[];
  tradedAgo: string;
};
