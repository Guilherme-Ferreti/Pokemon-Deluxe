import type { ListingStatus, OfferStatus } from '@/shared/types/enums';
import type { PokemonDetails } from '@/shared/types/response';
import type { TradeCandidatePokemon } from '../PokemonToList';

export type OfferedItem = {
  name: string;
  sprite: string | null;
  quantity: number;
};

export type TradeOffer = {
  id: string;
  offererId: string;
  offererName: string;
  status: OfferStatus;
  madeAgo: string;
  isOwn: boolean;
  pokemon: PokemonDetails[];
  items: OfferedItem[];
};

export type TradeCandidateItem = {
  inventoryItemId: string;
  name: string;
  sprite: string | null;
  quantity: number;
};

export type TradeListingShowPageProps = {
  listing: {
    id: string;
    status: ListingStatus;
    pokemon: PokemonDetails;
    sellerId: string;
    sellerName: string;
    lookingFor: string | null;
    fee: number;
    isSeller: boolean;
    timeLeft: string | null;
    tradedToId: string | null;
    tradedTo: string | null;
    tradedOn: string | null;
  };
  offers: TradeOffer[];
  pendingOfferCount: number;
  canMakeOffer: boolean;
  offerLimits: {
    maxPokemon: number;
    maxItems: number;
  };
  offerablePokemon?: TradeCandidatePokemon[];
  offerableItems?: TradeCandidateItem[];
};
