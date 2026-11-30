import type { ListingStatus, OfferStatus } from '@/shared/types/enums';

export type TradePokemonSummary = {
  name: string;
  portrait: string | null;
  isShiny: boolean;
  level: number;
  boost: number;
};

export type TextSegment = {
  text: string;
  isStrong: boolean;
};

export type MyTradesIndexPageProps = {
  listings: {
    id: string;
    pokemon: TradePokemonSummary;
    offerCount: number;
    timeLeft: string | null;
  }[];
  offers: {
    id: string;
    listingId: string;
    pokemon: TradePokemonSummary;
    sellerId: string;
    sellerName: string;
    offered: string;
  }[];
  history: {
    id: string;
    listingId: string;
    status: ListingStatus | OfferStatus;
    segments: TextSegment[];
    date: string;
  }[];
};
