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
 * 17. cv (cv_path, has_cv, or cv_url)
 */
export function calculateProfileCompletionPercentage(profile: WorkerProfile | null): number {
  if (!profile) return 0;

  const hasArray = (arr: unknown): boolean =>
    Array.isArray(arr) && arr.length > 0;

  const fields: { [key: string]: boolean } = {
    // Personal Information (8 fields)
    first_name: !!(profile.user?.first_name ?? profile.first_name),
    last_name: !!(profile.user?.last_name ?? profile.last_name),
    birth_date: !!profile.birth_date,
    country_of_residence: !!profile.country_of_residence,
    gender: !!profile.gender,
    phone_number: !!profile.phone_number,
    nationality: !!profile.nationality,
    worker_type: !!profile.worker_type,

    // Education (1 field)
    education_records: hasArray(profile.education_records),

    // Work Experience (1 field)
    work_experiences: hasArray(profile.work_experiences),

    // Job Preferences (5 fields)
    desired_professional_level: !!profile.desired_professional_level,
    desired_job_titles: hasArray(profile.desired_job_titles),
    desired_countries: hasArray(profile.desired_countries),
    desired_work_type: !!profile.desired_work_type,
    expected_salary: !!profile.expected_salary,

    // Skills and Additional Info (2 fields)
    skills: hasArray(profile.skills),
    // CV: count as complete if any of path, flag, or URL is present (API may return only one)
    cv: !!(profile.cv_path || profile.has_cv || profile.cv_url),
  };

  const completedFields = Object.values(fields).filter(Boolean).length;
  const totalFields = Object.keys(fields).length;

  return Math.round((completedFields / totalFields) * 100);
}
