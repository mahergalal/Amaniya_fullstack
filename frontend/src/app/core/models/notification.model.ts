export enum NotificationType {
  WELCOME = 'welcome',
  JOB_APPLICATION = 'job_application',
  APPLICATION_STATUS = 'application_status',
  MAINTENANCE = 'maintenance',
  SYSTEM = 'system'
}

export interface Notification {
  id: string;
  type: NotificationType;
  notifiable_id: number;
  notifiable_type: string;
  data: any;
  read_at?: string;
  created_at: string;
  updated_at: string;
}

export interface NotificationsResponse {
  success: boolean;
  message: string;
  data: Notification[];
  meta?: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}

