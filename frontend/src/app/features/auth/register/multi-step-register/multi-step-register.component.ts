import { Component, inject, signal, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule, FormArray } from '@angular/forms';
import { Router, RouterModule } from '@angular/router';
import { CardModule } from 'primeng/card';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { PasswordModule } from 'primeng/password';
import { MessageModule } from 'primeng/message';
import { DividerModule } from 'primeng/divider';
import { CheckboxModule } from 'primeng/checkbox';
import { DropdownModule } from 'primeng/dropdown';
import { ChipsModule } from 'primeng/chips';
import { FileUploadModule } from 'primeng/fileupload';
import { DialogModule } from 'primeng/dialog';
import { ProgressBarModule } from 'primeng/progressbar';
import { CalendarModule } from 'primeng/calendar';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { InputNumberModule } from 'primeng/inputnumber';
import { AuthService } from '../../../../core/services/auth.service';
import { UserRole } from '../../../../core/models';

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

export interface RegistrationData {
  // Step 1: Basic Info
  first_name: string;
  last_name: string;
  email: string;
  phoneCountryCode: string;
  phoneNumber: string;
  password: string;
  password_confirmation: string;
  birth_date?: Date;
  gender?: string;
  agreeToTerms: boolean;
  
  // Step 2: Education
  education_records: EducationRecord[];
  
  // Step 3: Work Experience
  work_experiences: WorkExperience[];
  
  // Step 4: Personal Details
  nationality: string;
  currentCountry: string;
  keyskills: string[];
  interests?: string[];
  bio?: string;
  
  // Step 5: Job Preferences
  desired_job_titles?: string[];
  desired_countries?: string[];
  
  // Step 6: Profile Photo
  profilePhoto?: File;
}

@Component({
  selector: 'app-multi-step-register',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    RouterModule,
    CardModule,
    InputTextModule,
    ButtonModule,
    PasswordModule,
    MessageModule,
    DividerModule,
    CheckboxModule,
    DropdownModule,
    ChipsModule,
    FileUploadModule,
    DialogModule,
    ProgressBarModule,
    CalendarModule,
    InputTextareaModule,
    InputNumberModule
  ],
  templateUrl: './multi-step-register.component.html',
  styleUrl: './multi-step-register.component.scss'
})
export class MultiStepRegisterComponent implements OnDestroy {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private router = inject(Router);

  currentStep = signal(1);
  totalSteps = 6;
  isLoading = this.authService.isLoading;
  errorMessage: string = '';
  showPhotoAdjustment = signal(false);
  imagePreviewUrl: string | null = null;
  maxDate = new Date(); // Current date for birth date validation
  
  // Form groups for each step
  step1Form!: FormGroup;
  step2Form!: FormGroup;
  step3Form!: FormGroup;
  step4Form!: FormGroup;
  step5Form!: FormGroup;
  
  // Data storage
  registrationData: Partial<RegistrationData> = {};
  
  // Options for dropdowns
  emailDomains = [
    'gmail.com',
    'yahoo.com',
    'hotmail.com',
    'outlook.com',
    'rediffmail.com',
    'ymail.com'
  ];

  countryCodes = [
    '+966', // Saudi Arabia
    '+971', // UAE
    '+974', // Qatar
    '+965', // Kuwait
    '+973', // Bahrain
    '+968', // Oman
    '+967', // Yemen
    '+20',  // Egypt
    '+962', // Jordan
    '+961', // Lebanon
    '+963', // Syria
    '+964', // Iraq
    '+91',  // India
    '+92',  // Pakistan
    '+880', // Bangladesh
    '+63',  // Philippines
    '+94',  // Sri Lanka
    '+977', // Nepal
    '+1',   // USA
    '+44',  // UK
    '+1',   // Canada
    '+61',  // Australia
    '+49',  // Germany
    '+33'   // France
  ];
  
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
  
  courses = [
    'Bachelor of Arts',
    'Bachelor of Business Administration',
    'Bachelor of Commerce',
    'Bachelor of Computer Science',
    'Bachelor of Engineering',
    'Bachelor of Technology',
    'Bachelor of Science',
    'Bachelor of Architecture',
    'Bachelor of Dental Surgery',
    'Master of Arts',
    'Master of Business Administration',
    'Master of Science',
    'Master of Technology',
    'Master of Engineering',
    'Doctor of Philosophy',
    'Diploma',
    'Certificate'
  ];

  specializations = [
    'Software Engineering',
    'Computer Science',
    'Information Technology',
    'Data Science',
    'Cybersecurity',
    'Artificial Intelligence',
    'Machine Learning',
    'Web Development',
    'Mobile Development',
    'Database Management',
    'Network Engineering',
    'Business Administration',
    'Marketing',
    'Finance',
    'Human Resources',
    'Project Management',
    'Digital Marketing',
    'Accounting',
    'Economics',
    'International Business',
    'Mechanical Engineering',
    'Electrical Engineering',
    'Civil Engineering',
    'Chemical Engineering',
    'Biomedical Engineering',
    'Aerospace Engineering',
    'Architecture',
    'Urban Planning',
    'Graphic Design',
    'Industrial Design',
    'Medicine',
    'Nursing',
    'Pharmacy',
    'Dentistry',
    'Psychology',
    'Education',
    'Law',
    'Journalism',
    'Communication',
    'English Literature',
    'History',
    'Political Science',
    'International Relations'
  ];
  
  countries = [
    'Saudi Arabia',
    'United Arab Emirates',
    'Qatar',
    'Kuwait',
    'Bahrain',
    'Oman',
    'Yemen',
    'Egypt',
    'Jordan',
    'Lebanon',
    'Syria',
    'Iraq',
    'India',
    'Pakistan',
    'Bangladesh',
    'Philippines',
    'Sri Lanka',
    'Nepal',
    'United States',
    'United Kingdom',
    'Canada',
    'Australia',
    'Germany',
    'France'
  ];
  
  nationalities = [
    'Saudi Arabian',
    'Emirati',
    'Qatari',
    'Kuwaiti',
    'Bahraini',
    'Omani',
    'Yemeni',
    'Egyptian',
    'Jordanian',
    'Lebanese',
    'Syrian',
    'Iraqi',
    'Indian',
    'Pakistani',
    'Bangladeshi',
    'Filipino',
    'Sri Lankan',
    'Nepalese',
    'American',
    'British',
    'Canadian',
    'Australian',
    'German',
    'French'
  ];

  constructor() {
    this.initializeForms();
  }

  private initializeForms(): void {
    // Step 1: Basic Information
    this.step1Form = this.fb.group({
      first_name: ['', [Validators.required, Validators.minLength(2), Validators.pattern(/^[a-zA-Z\s]+$/)]],
      last_name: ['', [Validators.required, Validators.minLength(2), Validators.pattern(/^[a-zA-Z\s]+$/)]],
      email: ['', [Validators.required, Validators.email]],
      phoneCountryCode: ['+966', [Validators.required]],
      phoneNumber: ['', [Validators.required, Validators.pattern(/^[0-9]+$/)]],
      birth_date: [''],
      gender: [''],
      password: ['', [
        Validators.required, 
        Validators.minLength(8),
        Validators.pattern(/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/)
      ]],
      password_confirmation: ['', [Validators.required]],
      agreeToTerms: [false, [Validators.requiredTrue]]
    }, {
      validators: this.passwordMatchValidator
    });

    // Step 2: Education
    this.step2Form = this.fb.group({
      education_records: this.fb.array([this.createEducationRecordForm()])
    });

    // Step 3: Work Experience
    this.step3Form = this.fb.group({
      work_experiences: this.fb.array([this.createWorkExperienceForm()])
    });

    // Step 4: Personal Details
    this.step4Form = this.fb.group({
      nationality: ['', [Validators.required]],
      currentCountry: ['', [Validators.required]],
      keyskills: [[], this.keyskillsValidator.bind(this)],
      interests: [[]],
      bio: ['', [Validators.maxLength(500)]]
    });

    // Step 5: Job Preferences
    this.step5Form = this.fb.group({
      desired_job_titles: [[]],
      desired_countries: [[]]
    });
  }

  passwordMatchValidator(group: FormGroup): any {
    const password = group.get('password')?.value;
    const confirmPassword = group.get('password_confirmation')?.value;
    return password === confirmPassword ? null : { passwordMismatch: true };
  }

  keyskillsValidator(control: any): any {
    const value = control.value;
    if (!value || (Array.isArray(value) && value.length === 0)) {
      return { required: true };
    }
    return null;
  }

  onKeyskillsChange(event: any): void {
    const value = event.value;
    this.step3Form.get('keyskills')?.setValue(value);
    this.step3Form.get('keyskills')?.markAsTouched();
  }

  nextStep(): void {
    if (this.validateCurrentStep()) {
      this.saveCurrentStepData();
      if (this.currentStep() < this.totalSteps) {
        this.currentStep.set(this.currentStep() + 1);
      }
    } else {
      // Mark all fields as touched to show validation errors
      this.markAllFieldsAsTouched();
    }
  }

  previousStep(): void {
    if (this.currentStep() > 1) {
      this.currentStep.set(this.currentStep() - 1);
    }
  }

  private validateCurrentStep(): boolean {
    let form: FormGroup;
    
    switch (this.currentStep()) {
      case 1:
        form = this.step1Form;
        break;
      case 2:
        form = this.step2Form;
        break;
      case 3:
        form = this.step3Form;
        break;
      case 4:
        form = this.step4Form;
        break;
      case 5:
        form = this.step5Form;
        break;
      default:
        return true;
    }

    if (form.invalid) {
      Object.keys(form.controls).forEach(key => {
        const control = form.get(key);
        control?.markAsTouched();
        // Field validation errors are handled by the template
      });
      return false;
    }
    
    return true;
  }

  private markAllFieldsAsTouched(): void {
    let form: FormGroup;
    
    switch (this.currentStep()) {
      case 1:
        form = this.step1Form;
        break;
      case 2:
        form = this.step2Form;
        break;
      case 3:
        form = this.step3Form;
        break;
      case 4:
        form = this.step4Form;
        break;
      case 5:
        form = this.step5Form;
        break;
      default:
        return;
    }

    Object.keys(form.controls).forEach(key => {
      const control = form.get(key);
      control?.markAsTouched();
    });
  }

  private saveCurrentStepData(): void {
    switch (this.currentStep()) {
      case 1:
        this.registrationData = { ...this.registrationData, ...this.step1Form.value };
        break;
      case 2:
        this.registrationData = { ...this.registrationData, ...this.step2Form.value };
        break;
      case 3:
        this.registrationData = { ...this.registrationData, ...this.step3Form.value };
        break;
      case 4:
        this.registrationData = { ...this.registrationData, ...this.step4Form.value };
        break;
      case 5:
        this.registrationData = { ...this.registrationData, ...this.step5Form.value };
        break;
    }
  }

  onFileSelect(event: any): void {
    const file = event.files[0];
    if (file) {
      this.registrationData.profilePhoto = file;
      this.updateImagePreview(file);
      this.showPhotoAdjustment.set(true);
    }
  }

  savePhoto(): void {
    this.showPhotoAdjustment.set(false);
    this.completeRegistration();
  }

  changePhoto(): void {
    this.showPhotoAdjustment.set(false);
    // Reset file input
    this.registrationData.profilePhoto = undefined;
  }

  completeRegistration(): void {
    this.errorMessage = '';
    
    // Validate all steps before final submission
    if (!this.step1Form.valid) {
      this.errorMessage = 'Please fix all errors in Step 1 before completing registration.';
      this.markAllFieldsAsTouched();
      this.currentStep.set(1);
      return;
    }
    
    if (!this.step2Form.valid) {
      this.errorMessage = 'Please fix all errors in Step 2 before completing registration.';
      this.markAllFieldsAsTouched();
      this.currentStep.set(2);
      return;
    }
    
    if (!this.step4Form.valid) {
      this.errorMessage = 'Please fix all errors in Step 4 before completing registration.';
      this.markAllFieldsAsTouched();
      this.currentStep.set(4);
      return;
    }
    
    // Format birth_date if provided
    let birthDateFormatted = null;
    if (this.registrationData.birth_date) {
      const date = new Date(this.registrationData.birth_date);
      birthDateFormatted = date.toISOString().split('T')[0]; // YYYY-MM-DD format
    }
    
    // Prepare registration data as JSON
    const registrationPayload = {
      // Basic info
      first_name: this.registrationData.first_name!,
      last_name: this.registrationData.last_name!,
      email: this.registrationData.email!,
      phoneNumber: (this.registrationData.phoneCountryCode || '') + (this.registrationData.phoneNumber || ''),
      password: this.registrationData.password!,
      password_confirmation: this.registrationData.password_confirmation!,
      birth_date: birthDateFormatted,
      gender: this.registrationData.gender || null,
      role: UserRole.WORKER,
      
      // Education information
      education_records: this.registrationData.education_records?.map((record: any) => ({
        education_level: record.education_level,
        university: record.university,
        major: record.major,
        education_country: record.education_country,
        graduation_date: record.graduation_date ? record.graduation_date.toISOString().split('T')[0] : null
      })) || [],
      
      // Work experience
      work_experiences: this.registrationData.work_experiences?.map((record: any) => ({
        job_title: record.job_title,
        company_name: record.company_name,
        company_industry: record.company_industry,
        job_location: record.job_location,
        city: record.city,
        start_date: record.start_date ? record.start_date.toISOString().split('T')[0] : null,
        end_date: record.end_date ? record.end_date.toISOString().split('T')[0] : null,
        is_current_job: record.is_current_job,
        description: record.description
      })) || [],
      
      // Personal information
      nationality: this.registrationData.nationality!,
      currentCountry: this.registrationData.currentCountry!,
      keyskills: this.registrationData.keyskills || [],
      interests: this.registrationData.interests || [],
      bio: this.registrationData.bio || null,
      
      // Job preferences
      desired_job_titles: this.registrationData.desired_job_titles || [],
      desired_countries: this.registrationData.desired_countries || [],
    };

    this.authService.multiStepRegister(registrationPayload).subscribe({
      next: (response) => {
        // Registration successful - user and worker profile created
        // Navigate to worker dashboard
        this.router.navigate(['/worker/dashboard']);
      },
      error: (error) => {
        this.errorMessage = error.error?.message || error.message || 'Registration failed. Please try again.';
        console.error('Registration error:', error);
      }
    });
  }

  private generateNameFromEmail(email: string): string {
    const localPart = email.split('@')[0];
    return localPart.replace(/[._-]/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
  }

  getProgressPercentage(): number {
    return Math.round((this.currentStep() / this.totalSteps) * 100);
  }

  isFieldInvalid(form: FormGroup | any, fieldName: string): boolean {
    const field = form.get ? form.get(fieldName) : form[fieldName];
    return !!(field && field.invalid && (field.dirty || field.touched));
  }

  getFieldError(form: FormGroup | any, fieldName: string): string {
    const field = form.get ? form.get(fieldName) : form[fieldName];
    if (field?.hasError('required')) {
      return `${this.capitalize(fieldName)} is required`;
    }
    if (field?.hasError('email')) {
      return 'Please enter a valid email address';
    }
    if (field?.hasError('minlength')) {
      const minLength = field.errors?.['minlength'].requiredLength;
      return `${this.capitalize(fieldName)} must be at least ${minLength} characters`;
    }
    if (fieldName === 'password_confirmation' && form.hasError('passwordMismatch')) {
      return 'Passwords do not match';
    }
    return '';
  }

  getPasswordError(form: FormGroup, fieldName: string): string {
    const field = form.get(fieldName);
    if (field?.hasError('required')) {
      return 'Password is required';
    }
    if (field?.hasError('minlength')) {
      return 'Password must be at least 8 characters';
    }
    if (field?.hasError('pattern')) {
      return 'Password must contain uppercase, lowercase, number, and special character';
    }
    return '';
  }

  // Password validation helper methods
  hasMinLength(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return password.length >= 8;
  }

  hasLowercase(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return /[a-z]/.test(password);
  }

  hasUppercase(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return /[A-Z]/.test(password);
  }

  hasNumber(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return /\d/.test(password);
  }

  hasSpecialChar(): boolean {
    const password = this.step1Form.get('password')?.value || '';
    return /[@$!%*?&]/.test(password);
  }

  private capitalize(str: string): string {
    return str.replace('_', ' ').split(' ').map(word => 
      word.charAt(0).toUpperCase() + word.slice(1)
    ).join(' ');
  }

  updateEmailDomain(domain: string): void {
    const currentEmail = this.step1Form.get('email')?.value || '';
    const localPart = currentEmail.split('@')[0] || '';
    this.step1Form.patchValue({
      email: localPart + '@' + domain
    });
  }

  getImagePreview(): string | null {
    return this.imagePreviewUrl;
  }

  updateImagePreview(file: File | null): void {
    // Clean up previous blob URL
    if (this.imagePreviewUrl) {
      URL.revokeObjectURL(this.imagePreviewUrl);
      this.imagePreviewUrl = null;
    }
    
    // Create new blob URL if file exists
    if (file) {
      this.imagePreviewUrl = URL.createObjectURL(file);
    }
  }

  ngOnDestroy(): void {
    // Clean up blob URL when component is destroyed
    if (this.imagePreviewUrl) {
      URL.revokeObjectURL(this.imagePreviewUrl);
    }
  }

  // Education Records Management
  get educationRecordsArray(): FormArray {
    return this.step2Form.get('education_records') as FormArray;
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
    const educationArray = this.step2Form.get('education_records') as FormArray;
    educationArray.push(this.createEducationRecordForm());
  }

  removeEducationRecord(index: number): void {
    const educationArray = this.step2Form.get('education_records') as FormArray;
    if (educationArray.length > 1) {
      educationArray.removeAt(index);
    }
  }

  // Work Experience Records Management
  get workExperienceArray(): FormArray {
    return this.step3Form.get('work_experiences') as FormArray;
  }

  private createWorkExperienceForm(record: any = {}): FormGroup {
    return this.fb.group({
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
  }

  addWorkExperienceRecord(): void {
    const workArray = this.step3Form.get('work_experiences') as FormArray;
    workArray.push(this.createWorkExperienceForm());
  }

  removeWorkExperienceRecord(index: number): void {
    const workArray = this.step3Form.get('work_experiences') as FormArray;
    if (workArray.length > 1) {
      workArray.removeAt(index);
    }
  }
}
