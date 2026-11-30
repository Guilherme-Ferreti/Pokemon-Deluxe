import type { FilterOption, PaginatedList } from '@/shared/types';
import type { PokemonType } from '@/shared/types/enums';
import type { PokemonDetails } from '@/shared/types/response';
import type { ListingRules, PokemonToList } from '../PokemonToList';

export type TradeListingSummary = {
  id: string;
  pokemon: PokemonDetails;
  sellerName: string;
  offerCount: number;
  timeLeft: string;
};

export type TradedPokemon = {
  name: string;
  level: number;
  boost: number;
  isShiny: boolean;
};

export type RecentTrade = {
  id: string;
  sellerName: string;
  buyerName: string | null;
  listedPokemon: TradedPokemon;
  offeredPokemon: TradedPokemon[];
  offeredItems: string[];
  tradedAgo: string;
};

export type TradeListingFilters = {
  search: string | null;
  types: PokemonType[];
  isShiny: boolean;
  minBoost: number | null;
  minLevel: number | null;
};

export type ListablePokemon = PokemonToList & {
  unlistableReason: string | null;
};

export type TradeMarketIndexPageProps = {
  listablePokemon?: ListablePokemon[];
  listingRules: ListingRules;
  listings: PaginatedList<TradeListingSummary>;
  recentTrades: RecentTrade[];
  filters: {
    options: {
      types: FilterOption<PokemonType>[];
      minBoost: FilterOption<number>[];
      minLevel: FilterOption<number>[];
    };
    active: TradeListingFilters;
  };
};
