import { WorkerProfile } from '../models';

/**
 * Calculate profile completion percentage
 * This matches the backend calculation in WorkerProfileResource::calculateProfileCompleteness()
 *
 * Fields checked (16 total):
 * 1. first_name (from user)
 * 2. last_name (from user)
 * 3. birth_date
 * 4. country_of_residence
 * 5. gender
 * 6. phone_number
 * 7. nationality
 * 8. worker_type
 * 9. education_records
 * 10. work_experiences
 * 11. desired_professional_level
 * 12. desired_job_titles
 * 13. desired_countries
 * 14. desired_work_type
 * 15. expected_salary
 * 16. skills
 * 17. cv_path
 */
export function calculateProfileCompletionPercentage(profile: WorkerProfile | null): number {
  if (!profile) return 0;

  const fields: { [key: string]: boolean } = {
    // Personal Information (8 fields)
    first_name: !!(profile.user?.first_name || profile.first_name),
    last_name: !!(profile.user?.last_name || profile.last_name),
    birth_date: !!profile.birth_date,
    country_of_residence: !!profile.country_of_residence,
    gender: !!profile.gender,
    phone_number: !!profile.phone_number,
    nationality: !!profile.nationality,
    worker_type: !!profile.worker_type,

    // Education (1 field)
    education_records: !!(profile.education_records && profile.education_records.length > 0),

    // Work Experience (1 field)
    work_experiences: !!(profile.work_experiences && profile.work_experiences.length > 0),

    // Job Preferences (5 fields)
    desired_professional_level: !!profile.desired_professional_level,
    desired_job_titles: !!(profile.desired_job_titles && profile.desired_job_titles.length > 0),
    desired_countries: !!(profile.desired_countries && profile.desired_countries.length > 0),
    desired_work_type: !!profile.desired_work_type,
    expected_salary: !!profile.expected_salary,

    // Skills and Additional Info (2 fields)
    skills: !!(profile.skills && profile.skills.length > 0),
    cv: !!(profile.cv_path || profile.has_cv),
  };

  const completedFields = Object.values(fields).filter(Boolean).length;
  const totalFields = Object.keys(fields).length;

  return Math.round((completedFields / totalFields) * 100);
}
