import type { PokemonType, TrainerCategory } from '@/shared/types/enums';

export type TrainerTeamMember = {
  id: string;
  name: string;
  portrait: string | null;
  level: number;
  types: PokemonType[];
  isShiny: boolean;
};

export type TrainerListItem = {
  id: string;
  name: string;
  trainerClass: string;
  fullName: string;
  sprite: string | null;
  category: TrainerCategory | null;
  teamSize: number;
  lowestLevel: number;
  highestLevel: number;
  types: PokemonType[];
  hasShiny: boolean;
  payout: number;
  estimatedPayout: number;
  team: TrainerTeamMember[];
};

export type TrainersIndexPageProps = {
  trainers: TrainerListItem[];
  isBattleInProgress: boolean;
};
