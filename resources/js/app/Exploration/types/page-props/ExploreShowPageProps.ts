import type {
  EncounterKind,
  PokemonGender,
  PokemonType,
} from '@/shared/types/enums';
import type { ExploreArea } from './ExploreIndexPageProps';

export type ExploreWildEncounter = {
  kind: EncounterKind.POKEMON;
  sprite: string;
  name: string;
  gender: PokemonGender;
  level: number;
  types: [PokemonType, PokemonType?];
  isShiny: boolean;
  isLegendary: boolean;
  isMythical: boolean;
};

export type ExploreTrainerEncounterMember = {
  name: string;
  portrait: string | null;
  isShiny: boolean;
};

export type ExploreTrainerEncounter = {
  kind: EncounterKind.TRAINER;
  name: string;
  teamSize: number;
  lowestLevel: number;
  highestLevel: number;
  payout: number;
  team: ExploreTrainerEncounterMember[];
};

export type ExploreEncounter = ExploreWildEncounter | ExploreTrainerEncounter;

export type AreaSpecies = {
  slug: string;
  name: string;
  portrait: string | null;
  types: [PokemonType, PokemonType?];
};

export type ExploreShowPageProps = {
  area: ExploreArea;
  encounter: ExploreEncounter | null;
  isBattleInProgress: boolean;
  areaSpecies?: AreaSpecies[];
};
