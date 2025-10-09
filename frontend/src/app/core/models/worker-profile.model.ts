export enum Gender {
  MALE = 'male',
  FEMALE = 'female',
  OTHER = 'other'
}

export enum ProfessionalLevel {
  ENTRY = 'entry',
  JUNIOR = 'junior',
  MID = 'mid',
  SENIOR = 'senior',
  LEAD = 'lead',
  EXECUTIVE = 'executive'
}

export interface EducationRecord {
  institution: string;
  degree: string;
  field_of_study: string;
  start_date: string;
  end_date?: string;
  description?: string;
}

export interface WorkExperience {
  company: string;
  position: string;
  location: string;
  start_date: string;
  end_date?: string;
  description: string;
  current?: boolean;
}

export interface WorkerProfile {
  id: number;
  user_id: number;
  first_name: string;
  last_name: string;
  birth_date?: string;
  country_of_residence?: string;
  gender?: Gender;
  phone_number?: string;
  phone_country_code?: string;
  nationality?: string;
  education?: string;
  education_records?: EducationRecord[];
  experience?: number;
  work_experiences?: WorkExperience[];
  skills?: string[];
  interests?: string[];
  desired_professional_level?: ProfessionalLevel;
  desired_job_titles?: string[];
  desired_countries?: string[];
  bio?: string;
  cv_path?: string;
  profile_photo_path?: string;
  cover_photo_path?: string;
  created_at: string;
  updated_at: string;
  full_name?: string;
  experience_level?: string;
}

