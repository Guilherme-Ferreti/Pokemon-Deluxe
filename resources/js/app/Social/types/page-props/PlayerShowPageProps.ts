import type { Region } from '@/shared/types/enums';
import type { TradeListingCard } from '@/shared/types/response';

export type RegionBadges = {
  region: Region;
  label: string;
  badges: { name: string; isEarned: boolean }[];
  hasBeatenEliteFour: boolean;
  isChampion: boolean;
};

export type PlayerShowPageProps = {
  player: {
    id: string;
    name: string;
    joinedOn: string | null;
    isJoinedToday: boolean;
    isOwnProfile: boolean;
    pokedexCount: number;
    speciesCount: number;
    shinyCount: number;
    bestTowerFloor: number;
    regions: RegionBadges[];
    listings: TradeListingCard[];
  };
};
