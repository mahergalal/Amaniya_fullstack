import { Component, OnInit, AfterViewInit, inject, signal, ChangeDetectorRef, ViewChild, ElementRef } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup, Validators, FormArray } from '@angular/forms';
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
import { CheckboxModule } from 'primeng/checkbox';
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
import { TooltipModule } from 'primeng/tooltip';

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
    CheckboxModule,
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
    TooltipModule,
    HeaderComponent,
    FooterComponent
  ],
  providers: [MessageService],
  templateUrl: './worker-profile.component.html',
  styleUrl: './worker-profile.component.scss'
})
export class WorkerProfileComponent implements OnInit, AfterViewInit {
  private workerProfileService = inject(WorkerProfileService);
  private authService = inject(AuthService);
  private fb = inject(FormBuilder);
  private messageService = inject(MessageService);
  private cdr = inject(ChangeDetectorRef);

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
  profileSummaryForm!: FormGroup;
  personalInformationForm!: FormGroup;

  // Edit states for different sections
  editingSection = signal<string | null>(null);
  
  // Track if form has been modified
  private originalFormData: any = {};
  hasFormChanged = signal<boolean>(false);
  
  // Cache profile completion percentage to prevent change detection errors
  private _profileCompletionPercentage = signal<number>(0);
  private _isInitialized = signal<boolean>(false);

  // File upload
  cvFile: File | null = null;
  profilePhotoFile: File | null = null;

  // ViewChild for file input
  @ViewChild('photoInput', { static: false }) photoInput!: ElementRef<HTMLInputElement>;

  // Dropdown options
  genders = [
    { label: 'Male', value: 'male' },
    { label: 'Female', value: 'female' },
    { label: 'Other', value: 'other' }
  ];

  educationLevels = [
    { label: 'High School', value: 'high_school' },
    { label: 'Diploma', value: 'diploma' },
    { label: 'Bachelor\'s Degree', value: 'bachelor' },
    { label: 'Master\'s Degree', value: 'masters' },
    { label: 'Doctorate', value: 'doctorate' }
  ];

  professionalLevels = [
    { label: 'Entry Level', value: 'entry' },
    { label: 'Mid Level', value: 'mid' },
    { label: 'Senior Level', value: 'senior' },
    { label: 'Executive', value: 'executive' }
  ];

  genderOptions = [
    { label: 'Male', value: 'male' },
    { label: 'Female', value: 'female' },
    { label: 'Other', value: 'other' },
    { label: 'Prefer not to say', value: 'prefer_not_to_say' }
  ];

  ngOnInit(): void {
    console.log('WorkerProfileComponent: Initializing...');
    this.initializeForms();
    this.loadProfile();
  }

  ngAfterViewInit(): void {
    // Mark as initialized after view is ready
    this._isInitialized.set(true);
    // Update profile completion percentage after view is initialized
    this.updateProfileCompletionPercentage();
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
      education_records: this.fb.array([])
    });

    // Work Experience Form
    this.workExperienceForm = this.fb.group({
      work_experiences: this.fb.array([])
    });

    // Job Preferences Form
    this.jobPreferencesForm = this.fb.group({
      desired_professional_level: [''],
      desired_job_titles: [[]],
      desired_countries: [[]]
    });

    // Profile Summary Form
    this.profileSummaryForm = this.fb.group({
      bio: ['']
    });

    // Personal Information Form
    this.personalInformationForm = this.fb.group({
      personal_information: this.fb.array([this.createPersonalInformationForm()])
    });
  }

  private loadProfile(): void {
    console.log('WorkerProfileComponent: Loading profile...');
    this.workerProfileService.getMyProfile().subscribe({
      next: (response: any) => {
        console.log('WorkerProfileComponent: Profile loaded:', response);
        if (response.data) {
          this.populateForms(response.data);
          
          // Update completion percentage after a delay to avoid change detection errors
          setTimeout(() => {
            this.safeUpdateProfileCompletionPercentage();
            this.cdr.detectChanges();
          }, 0);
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
    this.populateEducationForm(profile.education_records || []);

    // Populate work experience form
    this.populateWorkExperienceForm(profile.work_experiences || []);

    // Populate job preferences form
    this.jobPreferencesForm.patchValue({
      desired_professional_level: profile.desired_professional_level || '',
      desired_job_titles: profile.desired_job_titles || [],
      desired_countries: profile.desired_countries || []
    });

    // Populate profile summary form
    this.profileSummaryForm.patchValue({
      bio: profile.bio || ''
    });

    // Populate personal information form
    const personalInfo = profile.personal_information ? 
      (Array.isArray(profile.personal_information) ? profile.personal_information : [profile.personal_information]) :
      this.getPersonalInformationRecords();
    this.populatePersonalInformationForm(personalInfo);

    // Profile completion percentage will be updated in ngAfterViewInit
  }

  // Profile completion calculation
  getProfileCompletionPercentage(): number {
    return this._profileCompletionPercentage();
  }

  // Calculate and cache profile completion percentage
  private calculateProfileCompletionPercentage(): number {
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
    if (profile.profile_photo_url || profile.profile_photo_path) completedFields++;
    if (profile.cv_path || profile.has_cv) completedFields++;
    if (profile.desired_job_titles && profile.desired_job_titles.length > 0) completedFields++;

    return Math.round((completedFields / totalFields) * 100);
  }

  // Update profile completion percentage
  private updateProfileCompletionPercentage(): void {
    // Only update if component is initialized to avoid change detection errors
    if (!this._isInitialized()) {
      return;
    }
    
    // Calculate and update immediately
    const percentage = this.calculateProfileCompletionPercentage();
    this._profileCompletionPercentage.set(percentage);
  }

  // Safe method to update profile completion percentage
  private safeUpdateProfileCompletionPercentage(): void {
    if (this._isInitialized()) {
      this.updateProfileCompletionPercentage();
    }
  }

  // Section editing methods
  startEditing(section: string): void {
    this.editingSection.set(section);
    this.saveOriginalFormData(section);
    this.hasFormChanged.set(false);
    // Profile completion percentage will be updated when needed
  }

  cancelEditing(): void {
    // Only reload if form was actually changed
    if (this.hasFormChanged()) {
      this.loadProfile(); // Reload to reset forms
    }
    this.editingSection.set(null);
    this.hasFormChanged.set(false);
    this.originalFormData = {};
  }

  private saveOriginalFormData(section: string): void {
    let formData: any;
    switch (section) {
      case 'work-experience':
        formData = JSON.parse(JSON.stringify(this.workExperienceForm.value));
        break;
      case 'education':
        formData = JSON.parse(JSON.stringify(this.educationForm.value));
        break;
      case 'personal':
        formData = JSON.parse(JSON.stringify(this.personalInfoForm.value));
        break;
      case 'job-preferences':
        formData = JSON.parse(JSON.stringify(this.jobPreferencesForm.value));
        break;
      case 'profile-summary':
        formData = JSON.parse(JSON.stringify(this.profileSummaryForm.value));
        break;
      case 'personal-information':
        formData = JSON.parse(JSON.stringify(this.personalInformationForm.value));
        break;
    }
    this.originalFormData = formData;
  }

  checkFormChanges(): void {
    const currentSection = this.editingSection();
    if (!currentSection) return;

    let currentFormData: any;
    switch (currentSection) {
      case 'work-experience':
        currentFormData = this.workExperienceForm.value;
        break;
      case 'education':
        currentFormData = this.educationForm.value;
        break;
      case 'personal':
        currentFormData = this.personalInfoForm.value;
        break;
      case 'job-preferences':
        currentFormData = this.jobPreferencesForm.value;
        break;
      case 'profile-summary':
        currentFormData = this.profileSummaryForm.value;
        break;
      case 'personal-information':
        currentFormData = this.personalInformationForm.value;
        break;
    }

    const hasChanged = JSON.stringify(currentFormData) !== JSON.stringify(this.originalFormData);
    this.hasFormChanged.set(hasChanged);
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
        formData = {
          education_records: this.educationForm.value.education_records.map((record: any) => ({
            education_level: record.education_level,
            university: record.university,
            major: record.major,
            education_country: record.education_country,
            graduation_date: record.graduation_date ? record.graduation_date.toISOString().split('T')[0] : null
          }))
        };
        break;
      case 'work-experience':
        updateMethod = this.workerProfileService.updateWorkExperience;
        formData = {
          work_experiences: this.workExperienceForm.value.work_experiences.map((record: any) => ({
            job_title: record.job_title,
            company_name: record.company_name,
            company_industry: record.company_industry,
            job_location: record.job_location,
            city: record.city,
            start_date: record.start_date ? record.start_date.toISOString().split('T')[0] : null,
            end_date: record.end_date ? record.end_date.toISOString().split('T')[0] : null,
            is_current_job: record.is_current_job,
            description: record.description
          }))
        };
        break;
      case 'job-preferences':
        updateMethod = this.workerProfileService.updateJobPreferences;
        formData = this.jobPreferencesForm.value;
        break;
      case 'profile-summary':
        updateMethod = this.workerProfileService.updatePersonalInformation;
        formData = { bio: this.profileSummaryForm.value.bio };
        break;
      case 'personal-information':
        updateMethod = this.workerProfileService.updatePersonalInformation;
        formData = {
          personal_information: this.personalInformationForm.value.personal_information.map((record: any) => ({
            date_of_birth: record.date_of_birth ? record.date_of_birth.toISOString().split('T')[0] : null,
            gender: record.gender,
            nationality: record.nationality,
            location: record.location,
            languages: record.languages
          }))
        };
        break;
      default:
        return;
    }

    updateMethod.call(this.workerProfileService, formData).subscribe({
      next: (response: any) => {
        if (response.success) {
          this.workerProfileService.profile.set(response.data);
          this.safeUpdateProfileCompletionPercentage(); // Update cached percentage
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
  addSkillFromInput(inputElement: HTMLInputElement): void {
    const skill = inputElement.value.trim();
    if (skill) {
      this.addSkill(skill);
      inputElement.value = ''; // Clear the input
    }
  }

  addSkill(skill: string): void {
    if (!skill.trim()) return;

    const skillToAdd = skill.trim();
    console.log('Adding skill:', skillToAdd);

    this.workerProfileService.addSkill(skillToAdd).subscribe({
      next: (response) => {
        console.log('Add skill response:', response);
        if (response.success && response.data) {
          // Update only the skills in the profile signal
          const currentProfile = this.workerProfileService.profile();
          if (currentProfile) {
            const updatedProfile = {
              ...currentProfile,
              skills: response.data.skills || response.data.keyskills || [],
              keyskills: response.data.keyskills || response.data.skills || []
            };
            
            // Update the profile signal directly
            this.workerProfileService.profile.set(updatedProfile);
            
            // Update completion percentage in next tick
            setTimeout(() => {
              this.safeUpdateProfileCompletionPercentage();
            }, 0);
            
            console.log('Skills updated:', updatedProfile.skills);
          }
          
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
    // Ensure we have a valid skill to remove
    if (!skill || !skill.trim()) {
      return;
    }

    console.log('Removing skill:', skill);

    this.workerProfileService.removeSkill(skill).subscribe({
      next: (response) => {
        console.log('Remove skill response:', response);
        if (response.success && response.data) {
          // Update only the skills in the profile signal
          const currentProfile = this.workerProfileService.profile();
          if (currentProfile) {
            const updatedProfile = {
              ...currentProfile,
              skills: response.data.skills || response.data.keyskills || [],
              keyskills: response.data.keyskills || response.data.skills || []
            };
            
            // Update the profile signal directly
            this.workerProfileService.profile.set(updatedProfile);
            
            // Update completion percentage in next tick
            setTimeout(() => {
              this.safeUpdateProfileCompletionPercentage();
            }, 0);
            
            console.log('Skills updated:', updatedProfile.skills);
          }
          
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
          this.safeUpdateProfileCompletionPercentage(); // Update cached percentage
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
            console.log('Photo upload response:', response);
            
            // Update the profile immediately with the new photo data
            const currentProfile = this.workerProfileService.profile();
            if (currentProfile) {
              const updatedProfile = {
                ...currentProfile,
                profile_photo_path: response.data.profile_photo_path,
                profile_photo_url: response.data.profile_photo_url
              };
              this.workerProfileService.profile.set(updatedProfile);
            }
            
            // Update completion percentage
            this.safeUpdateProfileCompletionPercentage();
            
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

  // New method to trigger photo upload from profile icon
  triggerPhotoUpload(): void {
    if (this.photoInput) {
      this.photoInput.nativeElement.click();
    }
  }

  // New method to handle file selection from hidden input
  onPhotoFileSelected(event: any): void {
    const file = event.target.files[0];
    if (file) {
      // Validate file size (2MB max)
      if (file.size > 2000000) {
        this.messageService.add({
          severity: 'error',
          summary: 'File Too Large',
          detail: 'Please select an image smaller than 2MB'
        });
        return;
      }

      // Validate file type
      if (!file.type.startsWith('image/')) {
        this.messageService.add({
          severity: 'error',
          summary: 'Invalid File Type',
          detail: 'Please select a valid image file (JPG, PNG, etc.)'
        });
        return;
      }

      // Upload the file
      this.workerProfileService.uploadProfilePhoto(file).subscribe({
        next: (response) => {
          if (response.success) {
            console.log('Photo upload response:', response);
            
            // Update the profile immediately with the new photo data
            const currentProfile = this.workerProfileService.profile();
            if (currentProfile) {
              const updatedProfile = {
                ...currentProfile,
                profile_photo_path: response.data.profile_photo_path,
                profile_photo_url: response.data.profile_photo_url
              };
              this.workerProfileService.profile.set(updatedProfile);
              
              console.log('Updated profile with photo:', {
                path: response.data.profile_photo_path,
                url: response.data.profile_photo_url
              });
            }
            
            // Update completion percentage
            this.safeUpdateProfileCompletionPercentage();
            
            // Also reload the profile from the server to ensure consistency
            setTimeout(() => {
              this.loadProfile();
            }, 500);
            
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

      // Clear the input so the same file can be selected again if needed
      event.target.value = '';
    }
  }

  // Handle image loading errors
  onImageError(event: any): void {
    console.error('Failed to load profile image:', event);
    // The template will automatically fall back to the placeholder
    // since the condition checks for the presence of profile_photo_url/path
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
    const profile = this.workerProfileService.profile();
    return !!(profile?.skills && profile.skills.length > 0) || !!(profile?.keyskills && profile.keyskills.length > 0);
  }

  getSkills(): string[] {
    const profile = this.workerProfileService.profile();
    return profile?.skills || profile?.keyskills || [];
  }

  // Force refresh skills display
  private refreshSkillsDisplay(): void {
    // Force immediate change detection
    this.cdr.markForCheck();
    this.cdr.detectChanges();
  }

  // Force complete component refresh
  private forceComponentRefresh(): void {
    // Mark all components for check and trigger change detection
    this.cdr.markForCheck();
    this.cdr.detectChanges();
    
    // Also trigger a microtask to ensure all updates are processed
    setTimeout(() => {
      this.cdr.detectChanges();
    }, 0);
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

  // Education Records Management
  get educationRecordsArray(): FormArray {
    return this.educationForm.get('education_records') as FormArray;
  }

  private populateEducationForm(educationRecords: any[]): void {
    const educationArray = this.educationForm.get('education_records') as FormArray;
    educationArray.clear();

    if (educationRecords && educationRecords.length > 0) {
      educationRecords.forEach(record => {
        educationArray.push(this.createEducationRecordForm(record));
      });
    } else {
      // Add one empty record if none exist
      educationArray.push(this.createEducationRecordForm());
    }
  }

  private createEducationRecordForm(record: any = {}): FormGroup {
    return this.fb.group({
      education_level: [record.education_level || '', Validators.required],
      university: [record.university || '', Validators.required],
      major: [record.major || '', Validators.required],
      education_country: [record.education_country || '', Validators.required],
      graduation_date: [record.graduation_date ? new Date(record.graduation_date) : null, Validators.required]
    });
  }

  addEducationRecord(): void {
    const educationArray = this.educationForm.get('education_records') as FormArray;
    educationArray.push(this.createEducationRecordForm());
    setTimeout(() => this.checkFormChanges(), 0);
  }

  removeEducationRecord(index: number): void {
    const educationArray = this.educationForm.get('education_records') as FormArray;
    if (educationArray.length > 1) {
      educationArray.removeAt(index);
      setTimeout(() => this.checkFormChanges(), 0);
    }
  }

  // Updated education display methods
  getEducationDisplay(): string {
    const profile = this.profile();
    if (!profile) return 'Not specified';
    
    // Try education_records first
    if (profile.education_records && profile.education_records.length > 0) {
      const highestEducation = profile.education_records.reduce((highest: any, current: any) => {
        const levels = ['high_school', 'diploma', 'bachelor', 'masters', 'doctorate'];
        const currentIndex = levels.indexOf(current.education_level);
        const highestIndex = levels.indexOf(highest.education_level);
        return currentIndex > highestIndex ? current : highest;
      });
      
      return `${highestEducation.education_level.replace('_', ' ')} in ${highestEducation.major}`;
    }
    
    // Fallback to legacy education field
    if (profile.education) return profile.education;
    
    // Try to build from legacy parts
    const parts = [];
    if (profile.highest_education) parts.push(profile.highest_education);
    if (profile.course) parts.push(profile.course);
    if (profile.specialization) parts.push(profile.specialization);
    
    return parts.length > 0 ? parts.join(' in ') : 'Not specified';
  }

  hasEducationRecords(): boolean {
    const profile = this.profile();
    return !!(profile?.education_records && profile.education_records.length > 0);
  }

  getEducationRecords(): any[] {
    const profile = this.profile();
    return profile?.education_records || [];
  }

  // Work Experience Records Management
  hasWorkExperienceRecords(): boolean {
    const profile = this.profile();
    return !!(profile?.work_experiences && profile.work_experiences.length > 0);
  }

  getWorkExperienceRecords(): any[] {
    const profile = this.profile();
    return profile?.work_experiences || [];
  }

  getWorkExperienceDuration(record: any): string {
    if (!record.start_date) return 'Duration not specified';
    
    const startDate = new Date(record.start_date);
    const endDate = record.end_date ? new Date(record.end_date) : new Date();
    
    const years = endDate.getFullYear() - startDate.getFullYear();
    const months = endDate.getMonth() - startDate.getMonth();
    
    let duration = '';
    if (years > 0) {
      duration += years === 1 ? '1 year' : `${years} years`;
    }
    if (months > 0) {
      if (duration) duration += ' ';
      duration += months === 1 ? '1 month' : `${months} months`;
    }
    
    return duration || 'Less than 1 month';
  }

  // Work Experience Form Management
  get workExperienceArray(): FormArray {
    return this.workExperienceForm.get('work_experiences') as FormArray;
  }

  private populateWorkExperienceForm(workExperiences: any[]): void {
    const workArray = this.workExperienceForm.get('work_experiences') as FormArray;
    workArray.clear();

    if (workExperiences && workExperiences.length > 0) {
      workExperiences.forEach(record => {
        workArray.push(this.createWorkExperienceForm(record));
      });
    } else {
      // Add one empty record if none exist
      workArray.push(this.createWorkExperienceForm());
    }
  }

  private createWorkExperienceForm(record: any = {}): FormGroup {
    const form = this.fb.group({
      job_title: [record.job_title || '', Validators.required],
      company_name: [record.company_name || '', Validators.required],
      company_industry: [record.company_industry || '', Validators.required],
      job_location: [record.job_location || '', Validators.required],
      city: [record.city || '', Validators.required],
      start_date: [record.start_date ? new Date(record.start_date) : null, Validators.required],
      end_date: [record.end_date ? new Date(record.end_date) : null],
      is_current_job: [record.is_current_job || false],
      description: [record.description || '']
    });

    // Set initial disabled state for end_date based on is_current_job
    if (form.get('is_current_job')?.value) {
      form.get('end_date')?.disable();
    }

    // Subscribe to is_current_job changes to enable/disable end_date
    form.get('is_current_job')?.valueChanges.subscribe(isCurrent => {
      if (isCurrent) {
        form.get('end_date')?.disable();
        form.get('end_date')?.setValue(null);
      } else {
        form.get('end_date')?.enable();
      }
      // Use setTimeout to avoid change detection errors
      setTimeout(() => this.checkFormChanges(), 0);
    });

    return form;
  }

  addWorkExperienceRecord(): void {
    const workArray = this.workExperienceForm.get('work_experiences') as FormArray;
    workArray.push(this.createWorkExperienceForm());
    setTimeout(() => this.checkFormChanges(), 0);
  }

  removeWorkExperienceRecord(index: number): void {
    const workArray = this.workExperienceForm.get('work_experiences') as FormArray;
    if (workArray.length > 1) {
      workArray.removeAt(index);
      setTimeout(() => this.checkFormChanges(), 0);
    }
  }

  // Profile Summary Management
  hasProfileSummary(): boolean {
    const profile = this.profile();
    return !!(profile?.bio && profile.bio.trim().length > 0);
  }

  getProfileSummary(): string {
    const profile = this.profile();
    return profile?.bio || '';
  }

  getLastUpdated(): string {
    const profile = this.profile();
    if (profile?.updated_at) {
      return new Date(profile.updated_at).toLocaleDateString();
    }
    return 'Recently';
  }

  getSummaryViews(): number {
    // This would come from analytics data
    return Math.floor(Math.random() * 100) + 10;
  }

  // Personal Information Management
  hasPersonalInformation(): boolean {
    const profile = this.profile();
    return !!(profile?.personal_information || 
             (profile?.birth_date || profile?.gender || profile?.nationality || profile?.current_country));
  }

  getPersonalInformationRecords(): any[] {
    const profile = this.profile();
    
    // If we have structured personal_information, use it
    if (profile?.personal_information) {
      return [profile.personal_information];
    }
    
    // Otherwise, create a record from individual fields
    const record = {
      date_of_birth: profile?.birth_date,
      gender: profile?.gender,
      nationality: profile?.nationality,
      location: profile?.current_country,
      languages: profile?.interests || [] // Using interests as languages for now
    };
    
    // Only return if we have at least one field
    if (record.date_of_birth || record.gender || record.nationality || record.location) {
      return [record];
    }
    
    return [];
  }

  // Job Preferences Management
  hasJobPreferences(): boolean {
    const profile = this.profile();
    return !!(profile?.job_preferences || 
             profile?.desired_professional_level || 
             (profile?.desired_job_titles && profile.desired_job_titles.length > 0) ||
             (profile?.desired_countries && profile.desired_countries.length > 0));
  }

  getJobPreferencesRecords(): any[] {
    const profile = this.profile();
    
    // If we have structured job_preferences, use it
    if (profile?.job_preferences) {
      const records = Array.isArray(profile.job_preferences) ? profile.job_preferences : [profile.job_preferences];
      return records.map(pref => ({
        professional_level: pref.professional_level || profile?.desired_professional_level,
        expected_salary: pref.expected_salary,
        job_titles: pref.job_titles || profile?.desired_job_titles || [],
        countries: pref.countries || profile?.desired_countries || [],
        work_type: pref.work_type || 'Full-time'
      }));
    }
    
    // Otherwise, create a record from individual fields
    const record = {
      professional_level: profile?.desired_professional_level,
      expected_salary: profile?.job_preferences?.expected_salary || 'Not specified',
      job_titles: profile?.desired_job_titles || [],
      countries: profile?.desired_countries || [],
      work_type: 'Full-time'
    };
    
    // Only return if we have at least one field
    if (record.professional_level || record.job_titles.length > 0 || record.countries.length > 0) {
      return [record];
    }
    
    return [];
  }

  // Personal Information Form Management
  get personalInformationArray(): FormArray {
    return this.personalInformationForm.get('personal_information') as FormArray;
  }

  private populatePersonalInformationForm(personalInformation: any[]): void {
    const personalArray = this.personalInformationForm.get('personal_information') as FormArray;
    personalArray.clear();

    if (personalInformation && personalInformation.length > 0) {
      personalInformation.forEach(record => {
        personalArray.push(this.createPersonalInformationForm(record));
      });
    } else {
      // Add one empty record if none exist
      personalArray.push(this.createPersonalInformationForm());
    }
  }

  private createPersonalInformationForm(record: any = {}): FormGroup {
    return this.fb.group({
      date_of_birth: [record.date_of_birth ? new Date(record.date_of_birth) : null],
      gender: [record.gender || ''],
      nationality: [record.nationality || ''],
      location: [record.location || ''],
      languages: [record.languages || []]
    });
  }

  addPersonalInformationRecord(): void {
    const personalArray = this.personalInformationForm.get('personal_information') as FormArray;
    personalArray.push(this.createPersonalInformationForm());
    setTimeout(() => this.checkFormChanges(), 0);
  }

  removePersonalInformationRecord(index: number): void {
    const personalArray = this.personalInformationForm.get('personal_information') as FormArray;
    if (personalArray.length > 1) {
      personalArray.removeAt(index);
      setTimeout(() => this.checkFormChanges(), 0);
    }
  }

  // Helper method for dialog title
  getDialogTitle(): string {
    const section = this.editingSection();
    switch (section) {
      case 'personal':
        return 'Edit Personal Information';
      case 'education':
        return 'Edit Education Records';
      case 'work-experience':
        return 'Edit Work Experience';
      case 'job-preferences':
        return 'Edit Job Preferences';
      case 'profile-summary':
        return 'Edit Professional Summary';
      case 'personal-information':
        return 'Edit Personal Information';
      default:
        return 'Edit Profile';
    }
  }

  // Dialog event handlers
  onDialogShow(): void {
    // Dialog is shown, ensure form state is properly initialized
    console.log('Dialog shown for section:', this.editingSection());
  }

  closeDialog(): void {
    this.cancelEditing();
  }
}

