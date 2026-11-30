import type { PokemonGender } from '@/shared/types/enums';

export type TowerPickablePokemon = {
  id: string;
  name: string;
  gender: PokemonGender;
  portrait: string | null;
  level: number;
  isShiny: boolean;
};

export type TowerRunTeamMember = {
  pokemonId: string;
  name: string;
  gender: PokemonGender;
  portrait: string | null;
  isShiny: boolean;
  level: number;
  boost: number;
  currentHp: number;
  maxHp: number;
};

export type TowerActiveRun = {
  floor: number;
  floorsClimbed: number;
  battlePointsEarned: number;
  previousCheckpoint: number;
  nextCheckpoint: number;
  isCheckpointReached: boolean;
  opponentLevel: number;
  opponentBoost: number;
  opponentTeamSize: number;
  isBattleOngoing: boolean;
  team: TowerRunTeamMember[];
};

export type TowerEndedRunTeamMember = {
  pokemonId: string;
  name: string;
  gender: PokemonGender;
  portrait: string | null;
  isShiny: boolean;
  experienceEarned: number;
  fromLevel: number | null;
  toLevel: number | null;
};

export type TowerEndedRun = {
  floor: number;
  floorsClimbed: number;
  battlePointsEarned: number;
  isNewBest: boolean;
  team: TowerEndedRunTeamMember[];
};

export type BattleTowerIndexPageProps = {
  bestFloor: number;
  battlePoints: number;
  topFloor: number;
  teamSize: number;
  activeRun: TowerActiveRun | null;
  endedRun: TowerEndedRun | null;
  party: TowerPickablePokemon[];
  boxPokemon?: TowerPickablePokemon[];
  boxPickerSize: number;
};
