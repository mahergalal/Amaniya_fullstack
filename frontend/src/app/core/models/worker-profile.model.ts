export enum Gender {
  MALE = 'male',
  FEMALE = 'female',
  OTHER = 'other'
}

export enum ProfessionalLevel {
  ENTRY = 'entry',
  JUNIOR = 'junior',
  MID_LEVEL = 'mid_level',
  SENIOR = 'senior',
  LEAD = 'lead',
  EXECUTIVE = 'executive'
}

export enum WorkerType {
  EMPLOYEE = 'employee',
  CONTRACTOR = 'contractor',
  FREELANCER = 'freelancer',
  CONSULTANT = 'consultant',
  INTERN = 'intern',
  STUDENT = 'student'
}

export interface EducationRecord {
  education_level: string;
  university: string;
  major: string;
  education_country: string;
  graduation_date: string;
}

export interface WorkExperience {
  job_title: string;
  company_name: string;
  company_industry: string;
  job_location: string;
  city: string;
  start_date: string;
  end_date?: string;
  is_current_job: boolean;
  description: string;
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
  profession?: string;
  profession_type?: 'skilled' | 'unskilled';
  worker_type?: WorkerType;
  education?: string;
  highest_education?: string;
  course?: string;
  specialization?: string;
  institute_location?: string;
  education_records?: EducationRecord[];
  experience?: number;
  work_experiences?: WorkExperience[];
  work_experience?: WorkExperience[]; // Alias for compatibility
  has_driver_license?: boolean;
  skills?: string[];
  keyskills?: string[];
  interests?: string[];
  languages?: string[] | { [key: string]: string };
  desired_professional_level?: ProfessionalLevel;
  desired_job_titles?: string[];
  desired_countries?: string[];
  desired_work_type?: string;
  expected_salary?: string;
  bio?: string;
  cv_path?: string;
  cv_url?: string;
  profile_photo_path?: string;
  profile_photo_url?: string;
  cover_photo_path?: string;
  has_cv?: boolean;
  email?: string;
  personal_information?: {
    first_name?: string;
    last_name?: string;
    phone?: string;
    date_of_birth?: string;
    location?: string;
    languages?: string[] | { [key: string]: string };
    nationality?: string;
    gender?: string;
  };
  job_preferences?: {
    expected_salary?: string;
  };
  created_at: string;
  updated_at: string;
  full_name?: string;
  experience_level?: string;
  // Subscription status
  has_active_subscription?: boolean;
  subscription_status?: 'active' | 'inactive';
  subscription_plan_name?: string;
  subscription_plan_slug?: string;
  subscription_priority_order?: number;
  show_to_companies?: boolean;
  subscription_tier?: 'platinum' | 'gold' | 'basic' | null;
  
  // User relationship (when loaded)
  user?: {
    id: number;
    name: string;
    email: string;
    first_name?: string;
    last_name?: string;
    phone_number?: string;
    phone_country_code?: string;
    birth_date?: string;
    gender?: string;
    country_of_residence?: string;
  };
}

