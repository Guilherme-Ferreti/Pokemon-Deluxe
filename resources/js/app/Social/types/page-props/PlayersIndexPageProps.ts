import type { PaginatedList } from '@/shared/types/pagination';

export type PlayerRow = {
  id: string;
  name: string;
  joinedOn: string | null;
  isJoinedToday: boolean;
  pokedexPercentage: number;
};

export type PlayersIndexPageProps = {
  players: PaginatedList<PlayerRow>;
  search: string | null;
};
