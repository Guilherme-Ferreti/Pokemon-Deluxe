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

export type MissionAchievementGroup = {
  category: 'catching' | 'battling' | 'collection';
  label: string;
  completedCount: number;
  achievements: Mission[];
};

export type MissionsIndexPageProps = {
  dailies: Mission[];
  streakBonuses: Mission[];
  achievementGroups: MissionAchievementGroup[];
  resetsAt: string;
  streak: number;
  streakBonusEvery: number;
  isRerollUsed: boolean;
  maxStack: number;
};
