export type AppNotification = {
  id: string;
  message: string;
  url: string | null;
  isRead: boolean;
  timeAgo: string;
};
