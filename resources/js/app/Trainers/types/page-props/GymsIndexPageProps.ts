import type {
  PokemonGender,
  PokemonType,
  Region,
  TrainerRole,
} from '@/shared/types/enums';

export type GymTeamMember = {
  id: string;
  name: string;
  portrait: string | null;
  level: number;
  isShiny: boolean;
};

export type Gym = {
  id: string;
  name: string;
  fullName: string;
  sprite: string | null;
  badgeName: string | null;
  gymType: PokemonType | null;
  position: number;
  payout: number;
  teamSize: number;
  team: GymTeamMember[];
  isWon: boolean;
};

export type EliteFourMember = {
  id: string;
  name: string;
  fullName: string;
  sprite: string | null;
  role: TrainerRole;
  position: number;
};

export type GymPartyPokemon = {
  id: string;
  name: string;
  gender: PokemonGender;
  portrait: string | null;
  level: number;
  isShiny: boolean;
};

export type GymsIndexPageProps = {
  region: Region;
  regions: { value: Region; label: string }[];
  gyms: Gym[];
  badgeCount: number;
  eliteFour: {
    members: EliteFourMember[];
    isChampionBeaten: boolean;
    championPrize: number;
    run: { stage: number } | null;
    activeRunRegion: Region | null;
  };
  party: GymPartyPokemon[];
  isBattleInProgress: boolean;
};
