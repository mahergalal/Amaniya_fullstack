import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { RouterModule } from '@angular/router';

// PrimeNG Modules
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { ChipsModule } from 'primeng/chips';
import { CalendarModule } from 'primeng/calendar';
import { InputNumberModule } from 'primeng/inputnumber';
import { FileUploadModule } from 'primeng/fileupload';
import { ProgressBarModule } from 'primeng/progressbar';
import { TagModule } from 'primeng/tag';
import { DividerModule } from 'primeng/divider';
import { DialogModule } from 'primeng/dialog';
import { MessageModule } from 'primeng/message';
import { ToastModule } from 'primeng/toast';
import { TabViewModule } from 'primeng/tabview';
import { AvatarModule } from 'primeng/avatar';
import { BadgeModule } from 'primeng/badge';

import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { WorkerProfileService } from '../../../core/services/worker-profile.service';
import { AuthService } from '../../../core/services/auth.service';
import { WorkerProfile, EducationRecord, WorkExperience } from '../../../core/models';
import { MessageService } from 'primeng/api';

@Component({
  selector: 'app-worker-profile',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    ReactiveFormsModule,
    RouterModule,
    CardModule,
    ButtonModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    ChipsModule,
    CalendarModule,
    InputNumberModule,
    FileUploadModule,
    ProgressBarModule,
    TagModule,
    DividerModule,
    DialogModule,
    MessageModule,
    ToastModule,
    TabViewModule,
    AvatarModule,
    BadgeModule,
    HeaderComponent,
    FooterComponent
  ],
  providers: [MessageService],
  templateUrl: './worker-profile.component.html',
  styleUrl: './worker-profile.component.scss'
})
export class WorkerProfileComponent implements OnInit {
  private workerProfileService = inject(WorkerProfileService);
  private authService = inject(AuthService);
  private fb = inject(FormBuilder);
  private messageService = inject(MessageService);

  // Signals for reactive state
  profile = this.workerProfileService.profile; // Use service's profile signal
  isLoading = this.workerProfileService.isLoading; // Use service's loading signal
  isEditing = signal<boolean>(false);
  showEmployerView = signal<boolean>(false);

  // Form groups for different sections
  personalInfoForm!: FormGroup;
  educationForm!: FormGroup;
  workExperienceForm!: FormGroup;
  jobPreferencesForm!: FormGroup;

  // Edit states for different sections
  editingSection = signal<string | null>(null);

  // File upload
  cvFile: File | null = null;
  profilePhotoFile: File | null = null;

  // Dropdown options
  genders = [
    { label: 'Male', value: 'male' },
    { label: 'Female', value: 'female' },
    { label: 'Other', value: 'other' }
  ];

  educationLevels = [
    { label: 'High School', value: 'high_school' },
    { label: 'Associate Degree', value: 'associate' },
    { label: 'Bachelor\'s Degree', value: 'bachelor' },
    { label: 'Master\'s Degree', value: 'master' },
    { label: 'Doctorate', value: 'doctorate' },
    { label: 'Professional Degree', value: 'professional' }
  ];

  professionalLevels = [
    { label: 'Entry Level', value: 'entry' },
    { label: 'Mid Level', value: 'mid' },
    { label: 'Senior Level', value: 'senior' },
    { label: 'Executive', value: 'executive' }
  ];

  ngOnInit(): void {
    console.log('WorkerProfileComponent: Initializing...');
    this.initializeForms();
    this.loadProfile();
  }

  private initializeForms(): void {
    // Personal Information Form
    this.personalInfoForm = this.fb.group({
      first_name: ['', [Validators.required]],
      last_name: ['', [Validators.required]],
      birth_date: [''],
      gender: [''],
      phone_number: [''],
      nationality: [''],
      current_country: [''],
      bio: ['', [Validators.maxLength(500)]]
    });

    // Education Form
    this.educationForm = this.fb.group({
      highest_education: [''],
      course: [''],
      specialization: [''],
      institute_location: ['']
    });

    // Work Experience Form
    this.workExperienceForm = this.fb.group({
      experience: [0],
      work_experiences: [[]]
    });

    // Job Preferences Form
    this.jobPreferencesForm = this.fb.group({
      desired_professional_level: [''],
      desired_job_titles: [[]],
      desired_countries: [[]]
    });
  }

  private loadProfile(): void {
    console.log('WorkerProfileComponent: Loading profile...');
    this.workerProfileService.getMyProfile().subscribe({
      next: (response: any) => {
        console.log('WorkerProfileComponent: Profile loaded:', response);
        if (response.data) {
          this.populateForms(response.data);
        }
      },
      error: (error: any) => {
        console.error('WorkerProfileComponent: Error loading profile:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to load profile'
        });
      }
    });
  }

  private populateForms(profile: WorkerProfile): void {
    // Populate personal info form
    this.personalInfoForm.patchValue({
      first_name: profile.first_name || '',
      last_name: profile.last_name || '',
      birth_date: profile.birth_date ? new Date(profile.birth_date) : null,
      gender: profile.gender || '',
      phone_number: profile.phone_number || '',
      nationality: profile.nationality || '',
      current_country: profile.current_country || '',
      bio: profile.bio || ''
    });

    // Populate education form
    this.educationForm.patchValue({
      highest_education: profile.highest_education || '',
      course: profile.course || '',
      specialization: profile.specialization || '',
      institute_location: profile.institute_location || ''
    });

    // Populate work experience form
    this.workExperienceForm.patchValue({
      experience: profile.experience || 0,
      work_experiences: profile.work_experiences || []
    });

    // Populate job preferences form
    this.jobPreferencesForm.patchValue({
      desired_professional_level: profile.desired_professional_level || '',
      desired_job_titles: profile.desired_job_titles || [],
      desired_countries: profile.desired_countries || []
    });
  }

  // Profile completion calculation
  getProfileCompletionPercentage(): number {
    const profile = this.profile();
    if (!profile) return 0;

    let completedFields = 0;
    const totalFields = 15; // Total number of fields we're tracking

    // Basic info (5 fields)
    if (profile.full_name || profile.user?.name) completedFields++;
    if (profile.phone_number) completedFields++;
    if (profile.email || profile.user?.email) completedFields++;
    if (profile.birth_date) completedFields++;
    if (profile.gender) completedFields++;

    // Professional info (4 fields)
    if (profile.education || profile.highest_education) completedFields++;
    if (profile.experience !== undefined && profile.experience > 0) completedFields++;
    if ((profile.skills && profile.skills.length > 0) || (profile.keyskills && profile.keyskills.length > 0)) completedFields++;
    if (profile.interests && profile.interests.length > 0) completedFields++;

    // Location info (2 fields)
    if (profile.nationality) completedFields++;
    if (profile.current_country || profile.country_of_residence) completedFields++;

    // Additional info (4 fields)
    if (profile.bio) completedFields++;
    if (profile.profile_photo_path) completedFields++;
    if (profile.cv_path || profile.has_cv) completedFields++;
    if (profile.desired_job_titles && profile.desired_job_titles.length > 0) completedFields++;

    return Math.round((completedFields / totalFields) * 100);
  }

  // Section editing methods
  startEditing(section: string): void {
    this.editingSection.set(section);
  }

  cancelEditing(): void {
    this.editingSection.set(null);
    this.loadProfile(); // Reload to reset forms
  }

  saveSection(): void {
    const section = this.editingSection();
    if (!section) return;

    let updateMethod: any;
    let formData: any;

    switch (section) {
      case 'personal':
        updateMethod = this.workerProfileService.updatePersonalInformation;
        formData = this.personalInfoForm.value;
        break;
      case 'education':
        updateMethod = this.workerProfileService.updateEducation;
        formData = this.educationForm.value;
        break;
      case 'work-experience':
        updateMethod = this.workerProfileService.updateWorkExperience;
        formData = this.workExperienceForm.value;
        break;
      case 'job-preferences':
        updateMethod = this.workerProfileService.updateJobPreferences;
        formData = this.jobPreferencesForm.value;
        break;
      default:
        return;
    }

    updateMethod.call(this.workerProfileService, formData).subscribe({
      next: (response: any) => {
        if (response.success) {
          this.workerProfileService.profile.set(response.data);
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Profile updated successfully'
          });
          this.editingSection.set(null);
        }
      },
      error: (error: any) => {
        console.error('Error updating profile:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to update profile'
        });
      }
    });
  }

  // Skill management
  addSkill(skill: string): void {
    if (!skill.trim()) return;

    this.workerProfileService.addSkill(skill.trim()).subscribe({
      next: (response) => {
        if (response.success) {
          this.loadProfile(); // Reload to get updated skills
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Skill added successfully'
          });
        }
      },
      error: (error) => {
        console.error('Error adding skill:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to add skill'
        });
      }
    });
  }

  removeSkill(skill: string): void {
    this.workerProfileService.removeSkill(skill).subscribe({
      next: (response) => {
        if (response.success) {
          this.loadProfile(); // Reload to get updated skills
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Skill removed successfully'
          });
        }
      },
      error: (error) => {
        console.error('Error removing skill:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: 'Failed to remove skill'
        });
      }
    });
  }

  // File upload methods
  onCVUpload(event: any): void {
    const file = event.files[0];
    if (file) {
      this.workerProfileService.uploadCV(file).subscribe({
        next: (response) => {
          if (response.success) {
            this.loadProfile(); // Reload to get updated CV path
            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'CV uploaded successfully'
            });
          }
        },
        error: (error) => {
          console.error('Error uploading CV:', error);
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to upload CV'
          });
        }
      });
    }
  }

  onProfilePhotoUpload(event: any): void {
    const file = event.files[0];
    if (file) {
      this.workerProfileService.uploadProfilePhoto(file).subscribe({
        next: (response) => {
          if (response.success) {
            this.loadProfile(); // Reload to get updated photo path
            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'Profile photo uploaded successfully'
            });
          }
        },
        error: (error) => {
          console.error('Error uploading profile photo:', error);
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to upload profile photo'
          });
        }
      });
    }
  }

  // Helper methods
  getFullName(): string {
    const profile = this.profile();
    if (!profile) return '';
    // Try full_name first, then combine first_name + last_name, then user.name
    return profile.full_name || 
           `${profile.first_name || ''} ${profile.last_name || ''}`.trim() ||
           profile.user?.name || 
           'Not specified';
  }

  getEducationDisplay(): string {
    const profile = this.profile();
    if (!profile) return 'Not specified';
    
    // Try education field first, then build from parts
    if (profile.education) return profile.education;
    
    const parts = [];
    if (profile.highest_education) parts.push(profile.highest_education);
    if (profile.course) parts.push(profile.course);
    if (profile.specialization) parts.push(profile.specialization);
    
    return parts.length > 0 ? parts.join(' in ') : 'Not specified';
  }

  getLocationDisplay(): string {
    const profile = this.profile();
    if (!profile) return 'Not specified';
    
    const parts = [];
    if (profile.current_country) parts.push(profile.current_country);
    if (profile.nationality) parts.push(profile.nationality);
    
    return parts.length > 0 ? parts.join(', ') : 'Not specified';
  }

  getExperienceDisplay(): string {
    const profile = this.profile();
    if (!profile || !profile.experience || profile.experience === 0) {
      return 'No Experience';
    }
    
    const years = profile.experience;
    return years === 1 ? '1 year' : `${years} years`;
  }

  getCVHeadline(): string {
    const profile = this.profile();
    if (!profile) return 'Complete your profile to create a compelling headline';
    
    const experience = this.getExperienceDisplay();
    const education = profile.education || profile.highest_education || 'Professional';
    const location = profile.current_country || profile.country_of_residence || 'Available for remote work';
    
    return `${experience} professional with ${education} in ${location}`;
  }

  toggleEmployerView(): void {
    this.showEmployerView.set(!this.showEmployerView());
  }

  // Helper methods for template safety
  hasSkills(): boolean {
    const profile = this.profile();
    return !!(profile?.skills && profile.skills.length > 0) || !!(profile?.keyskills && profile.keyskills.length > 0);
  }

  getSkills(): string[] {
    const profile = this.profile();
    return profile?.skills || profile?.keyskills || [];
  }

  hasDesiredJobTitles(): boolean {
    const profile = this.profile();
    return !!(profile?.desired_job_titles && profile.desired_job_titles.length > 0);
  }

  hasDesiredCountries(): boolean {
    const profile = this.profile();
    return !!(profile?.desired_countries && profile.desired_countries.length > 0);
  }

  hasExperience(): boolean {
    const profile = this.profile();
    return !!(profile?.experience && profile.experience > 0);
  }
}

