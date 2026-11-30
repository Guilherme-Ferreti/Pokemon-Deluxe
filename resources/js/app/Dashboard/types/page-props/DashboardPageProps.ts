import type { RecentTrade } from '@/shared/types/response';
import type { WaitingItemKind } from '../enums/WaitingItemKind';

export type WaitingItem = {
  kind: WaitingItemKind;
  text: string;
  url: string;
  linkLabel: string;
};

export type DailyMissionSummary = {
  id: string;
  difficulty: 'easy' | 'medium' | 'hard' | null;
  description: string;
  progress: number;
  target: number;
  isCompleted: boolean;
};

export type CaptureFeedEntry = {
  id: string;
  playerId: string;
  playerName: string;
  verb: string;
  pokemonName: string;
  level: number;
  portrait: string | null;
  capturedAgo: string;
};

export type DashboardPageProps = {
  waitingItems: WaitingItem[];
  dailyMissions: {
    missions: DailyMissionSummary[];
    resetsAt: string;
    streak: number;
  };
  latestCaptures?: CaptureFeedEntry[];
  recentTrades?: RecentTrade[];
};
