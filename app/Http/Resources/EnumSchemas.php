<?php

namespace App\Http\Resources;

/**
 * @OA\Schema(
 *     schema="UserRoleOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"worker", "company_admin", "hr_company", "super_admin"}, example="worker"),
 *     @OA\Property(property="label", type="string", example="Worker"),
 *     @OA\Property(property="description", type="string", example="Job seeker who can apply for positions and manage their profile")
 * )
 *
 * @OA\Schema(
 *     schema="UserStatusOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"active", "inactive", "pending"}, example="active"),
 *     @OA\Property(property="label", type="string", example="Active"),
 *     @OA\Property(property="description", type="string", example="User account is active and can access the system")
 * )
 *
 * @OA\Schema(
 *     schema="JobTypeOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"full_time", "part_time", "contract", "freelance", "internship"}, example="full_time"),
 *     @OA\Property(property="label", type="string", example="Full Time"),
 *     @OA\Property(property="description", type="string", example="Full-time employment with standard working hours")
 * )
 *
 * @OA\Schema(
 *     schema="JobStatusOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"active", "inactive", "closed"}, example="active"),
 *     @OA\Property(property="label", type="string", example="Active"),
 *     @OA\Property(property="description", type="string", example="Job is actively accepting applications")
 * )
 *
 * @OA\Schema(
 *     schema="ApplicationStatusOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"applied", "under_review", "accepted", "rejected"}, example="applied"),
 *     @OA\Property(property="label", type="string", example="Applied"),
 *     @OA\Property(property="description", type="string", example="Application has been submitted and is pending review")
 * )
 *
 * @OA\Schema(
 *     schema="CompanySizeOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"startup", "small", "medium", "large", "enterprise"}, example="medium"),
 *     @OA\Property(property="label", type="string", example="Medium"),
 *     @OA\Property(property="description", type="string", example="Medium-sized company with established processes and growing team"),
 *     @OA\Property(property="employee_range", type="string", example="51-200 employees")
 * )
 *
 * @OA\Schema(
 *     schema="GenderOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"male", "female"}, example="male"),
 *     @OA\Property(property="label", type="string", example="Male"),
 *     @OA\Property(property="description", type="string", example="Male gender")
 * )
 *
 * @OA\Schema(
 *     schema="EducationLevelOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"high_school", "diploma", "associate", "bachelor", "master", "phd", "certification", "bootcamp", "self_taught"}, example="bachelor"),
 *     @OA\Property(property="label", type="string", example="Bachelor's Degree"),
 *     @OA\Property(property="description", type="string", example="Bachelor's degree (4-year undergraduate program)"),
 *     @OA\Property(property="order", type="integer", example=4)
 * )
 *
 * @OA\Schema(
 *     schema="ProfessionalLevelOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"entry", "junior", "mid_level", "senior", "lead", "executive"}, example="mid_level"),
 *     @OA\Property(property="label", type="string", example="Mid-Level"),
 *     @OA\Property(property="description", type="string", example="3-5 years of experience, competent and independent"),
 *     @OA\Property(property="experience_range", type="string", example="3-5 years"),
 *     @OA\Property(property="order", type="integer", example=3)
 * )
 *
 * @OA\Schema(
 *     schema="NotificationTypeOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", enum={"welcome", "job_application", "application_status_update", "new_job_posting", "job_closed", "system_maintenance"}, example="job_application"),
 *     @OA\Property(property="label", type="string", example="Job Application"),
 *     @OA\Property(property="description", type="string", example="Notification when a new job application is received"),
 *     @OA\Property(property="priority", type="string", enum={"high", "medium", "low"}, example="medium")
 * )
 *
 * @OA\Schema(
 *     schema="LanguageOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", example="english"),
 *     @OA\Property(property="label", type="string", example="English"),
 *     @OA\Property(property="description", type="string", example="English language proficiency")
 * )
 *
 * @OA\Schema(
 *     schema="SkilledProfessionalOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", example="software_engineer"),
 *     @OA\Property(property="label", type="string", example="Software Engineer"),
 *     @OA\Property(property="description", type="string", example="Skilled professional position: Software Engineer")
 * )
 *
 * @OA\Schema(
 *     schema="UnskilledWorkerOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", example="field_crop_and_vegetable_grower"),
 *     @OA\Property(property="label", type="string", example="Field Crop and Vegetable Grower"),
 *     @OA\Property(property="description", type="string", example="Unskilled worker position: Field Crop and Vegetable Grower")
 * )
 *
 * @OA\Schema(
 *     schema="ProfessionOption",
 *     type="object",
 *     @OA\Property(property="value", type="string", example="software_engineer"),
 *     @OA\Property(property="label", type="string", example="Software Engineer"),
 *     @OA\Property(property="description", type="string", example="Professional occupation")
 * )
 *
 * @OA\Schema(
 *     schema="EnumsResponse",
 *     type="object",
 *     @OA\Property(property="success", type="boolean", example=true),
 *     @OA\Property(property="message", type="string", example="Enums retrieved successfully"),
 *     @OA\Property(
 *         property="data",
 *         type="object",
 *         @OA\Property(
 *             property="user_roles",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/UserRoleOption")
 *         ),
 *         @OA\Property(
 *             property="job_types",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/JobTypeOption")
 *         ),
 *         @OA\Property(
 *             property="job_statuses",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/JobStatusOption")
 *         ),
 *         @OA\Property(
 *             property="application_statuses",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/ApplicationStatusOption")
 *         ),
 *         @OA\Property(
 *             property="company_sizes",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/CompanySizeOption")
 *         ),
 *         @OA\Property(
 *             property="genders",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/GenderOption")
 *         ),
 *         @OA\Property(
 *             property="education_levels",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/EducationLevelOption")
 *         ),
 *         @OA\Property(
 *             property="professional_levels",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/ProfessionalLevelOption")
 *         ),
 *         @OA\Property(
 *             property="notification_types",
 *             type="array",
 *             @OA\Items(ref="#/components/schemas/NotificationTypeOption")
 *         )
 *     )
 * )
 */
class EnumSchemas
{
    // This class is only for Swagger documentation purposes
}

