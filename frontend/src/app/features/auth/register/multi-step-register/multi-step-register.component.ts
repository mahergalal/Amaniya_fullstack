import { Component, inject, signal, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormBuilder, FormGroup, Validators, ReactiveFormsModule } from '@angular/forms';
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
import { AuthService } from '../../../../core/services/auth.service';
import { UserRole } from '../../../../core/models';

export interface RegistrationData {
  // Step 1: Basic Info
  name: string;
  email: string;
  phoneCountryCode: string;
  phoneNumber: string;
  password: string;
  password_confirmation: string;
  agreeToTerms: boolean;
  
  // Step 2: Education
  highestEducation: string;
  course: string;
  specialization: string;
  instituteLocation: string;
  
  // Step 3: Personal Details
  nationality: string;
  currentCountry: string;
  keyskills: string[];
  
  // Step 4: Profile Photo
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
    ProgressBarModule
  ],
  templateUrl: './multi-step-register.component.html',
  styleUrl: './multi-step-register.component.scss'
})
export class MultiStepRegisterComponent implements OnDestroy {
  private fb = inject(FormBuilder);
  private authService = inject(AuthService);
  private router = inject(Router);

  currentStep = signal(1);
  totalSteps = 4;
  isLoading = this.authService.isLoading;
  errorMessage: string = '';
  showPhotoAdjustment = signal(false);
  imagePreviewUrl: string | null = null;
  
  // Form groups for each step
  step1Form!: FormGroup;
  step2Form!: FormGroup;
  step3Form!: FormGroup;
  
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
  
  educationLevels = [
    { label: 'Basic (Bachelors/Diploma/School)', value: 'basic' },
    { label: 'Masters', value: 'masters' },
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
      name: ['', [Validators.required, Validators.minLength(2), Validators.pattern(/^[a-zA-Z\s]+$/)]],
      email: ['', [Validators.required, Validators.email]],
      phoneCountryCode: ['+966', [Validators.required]],
      phoneNumber: ['', [Validators.required, Validators.pattern(/^[0-9]+$/)]],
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
      highestEducation: ['', [Validators.required]],
      course: ['', [Validators.required]],
      specialization: ['', [Validators.required]],
      instituteLocation: ['', [Validators.required]]
    });

    // Step 3: Personal Details
    this.step3Form = this.fb.group({
      nationality: ['', [Validators.required]],
      currentCountry: ['', [Validators.required]],
      keyskills: [[], this.keyskillsValidator.bind(this)]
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
    
    if (!this.step3Form.valid) {
      this.errorMessage = 'Please fix all errors in Step 3 before completing registration.';
      this.markAllFieldsAsTouched();
      this.currentStep.set(3);
      return;
    }
    
    // Prepare FormData for file upload
    const formData = new FormData();
    
    // Add all form data
    formData.append('name', this.registrationData.name!);
    formData.append('email', this.registrationData.email!);
    formData.append('phoneNumber', this.registrationData.phoneCountryCode! + this.registrationData.phoneNumber!);
    formData.append('password', this.registrationData.password!);
    formData.append('password_confirmation', this.registrationData.password_confirmation!);
    formData.append('role', UserRole.WORKER);
    
    // Education information
    formData.append('highestEducation', this.registrationData.highestEducation || '');
    formData.append('course', this.registrationData.course || '');
    formData.append('specialization', this.registrationData.specialization || '');
    formData.append('instituteLocation', this.registrationData.instituteLocation || '');
    
    // Personal information
    formData.append('nationality', this.registrationData.nationality || '');
    formData.append('currentCountry', this.registrationData.currentCountry || '');
    
    // Handle keyskills array
    if (this.registrationData.keyskills && this.registrationData.keyskills.length > 0) {
      formData.append('keyskills', JSON.stringify(this.registrationData.keyskills));
    }
    
    // Handle profile photo file (optional for now)
    // if (this.registrationData.profilePhoto) {
    //   formData.append('profilePhoto', this.registrationData.profilePhoto);
    // }

    this.authService.multiStepRegister(formData).subscribe({
      next: (response) => {
        // Handle successful registration
        this.router.navigate(['/worker/dashboard']);
      },
      error: (error) => {
        this.errorMessage = error.message || 'Registration failed. Please try again.';
      }
    });
  }

  private generateNameFromEmail(email: string): string {
    const localPart = email.split('@')[0];
    return localPart.replace(/[._-]/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
  }

  getProgressPercentage(): number {
    return (this.currentStep() / this.totalSteps) * 100;
  }

  isFieldInvalid(form: FormGroup, fieldName: string): boolean {
    const field = form.get(fieldName);
    return !!(field && field.invalid && (field.dirty || field.touched));
  }

  getFieldError(form: FormGroup, fieldName: string): string {
    const field = form.get(fieldName);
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
}
