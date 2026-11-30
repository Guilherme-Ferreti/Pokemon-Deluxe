export type MissionRewardItem = {
  name: string;
  sprite: string | null;
};

export type Mission = {
  id: string;
  difficulty: 'easy' | 'medium' | 'hard' | null;
  description: string;
  progress: number;
  target: number;
  isCompleted: boolean;
  isClaimed: boolean;
  reward: {
    money: number;
    items: MissionRewardItem[];
  };
};

export type MissionsIndexPageProps = {
  dailies: Mission[];
  streakBonuses: Mission[];
  resetsAt: string;
  streak: number;
  streakBonusEvery: number;
  isRerollUsed: boolean;
  maxStack: number;
};
