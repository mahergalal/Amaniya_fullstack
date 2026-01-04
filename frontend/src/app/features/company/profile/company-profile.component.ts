import { Component, OnInit, OnDestroy, inject, signal, ChangeDetectorRef } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { RouterModule } from '@angular/router';

// PrimeNG Modules
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { FileUploadModule } from 'primeng/fileupload';
import { MessageModule } from 'primeng/message';
import { ProgressSpinnerModule } from 'primeng/progressspinner';
import { DialogService, DynamicDialogModule } from 'primeng/dynamicdialog';

// Components
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { CompanyEditDialogComponent } from './edit-dialog/company-edit-dialog.component';
import { EditIdentityDialogComponent } from './dialogs/edit-identity-dialog.component';
import { EditAboutDialogComponent } from './dialogs/edit-about-dialog.component';
import { EditLocationDialogComponent } from './dialogs/edit-location-dialog.component';
import { EditContactDialogComponent } from './dialogs/edit-contact-dialog.component';

// Services
import { CompanyService } from '../../../core/services/company.service';
import { AuthService } from '../../../core/services/auth.service';
import { MessageService } from 'primeng/api';
import { ToastModule } from 'primeng/toast';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

// Models
import { Company, CompanySize, COMPANY_TYPE_OPTIONS, COUNTRY_OPTIONS, CompanyType } from '../../../core/models';

@Component({
  selector: 'app-company-profile',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    RouterModule,
    CardModule,
    ButtonModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    FileUploadModule,
    MessageModule,
    ToastModule,
    ProgressSpinnerModule,
    DynamicDialogModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent
  ],
  providers: [MessageService, DialogService],
  templateUrl: './company-profile.component.html',
  styleUrl: './company-profile.component.scss'
})
export class CompanyProfileComponent implements OnInit, OnDestroy {
  private fb = inject(FormBuilder);
  private companyService = inject(CompanyService);
  private authService = inject(AuthService);
  private messageService = inject(MessageService);
  private dialogService = inject(DialogService);
  private cdr = inject(ChangeDetectorRef);
  protected translateService = inject(TranslateService);

  // Form and State
  companyForm!: FormGroup;
  isEditing = signal<boolean>(false);
  isEditingLogo = signal<boolean>(false);
  isSaving = signal<boolean>(false);
  isLoading = signal<boolean>(true);
  
  // Data
  selectedLogoFile: File | null = null;
  companyStats: any = null;

  // Dropdown Options - Using imported enums
  companyTypes = COMPANY_TYPE_OPTIONS;
  countries = COUNTRY_OPTIONS;

  industries = signal<Array<{ label: string; value: string }>>([]);
  companySizes = signal<Array<{ label: string; value: CompanySize }>>([]);

  ngOnInit(): void {
    console.log('CompanyProfileComponent: ngOnInit called');
    
    // Initialize industries with translations
    this.industries.set([
      { label: this.translateService.instant('company_profile.industries.information_technology'), value: 'information_technology' },
      { label: this.translateService.instant('company_profile.industries.healthcare'), value: 'healthcare' },
      { label: this.translateService.instant('company_profile.industries.finance'), value: 'finance' },
      { label: this.translateService.instant('company_profile.industries.education'), value: 'education' },
      { label: this.translateService.instant('company_profile.industries.manufacturing'), value: 'manufacturing' },
      { label: this.translateService.instant('company_profile.industries.construction'), value: 'construction' },
      { label: this.translateService.instant('company_profile.industries.retail'), value: 'retail' },
      { label: this.translateService.instant('company_profile.industries.hospitality'), value: 'hospitality' },
      { label: this.translateService.instant('company_profile.industries.transportation'), value: 'transportation' },
      { label: this.translateService.instant('company_profile.industries.real_estate'), value: 'real_estate' },
      { label: this.translateService.instant('company_profile.industries.energy'), value: 'energy' },
      { label: this.translateService.instant('company_profile.industries.telecommunications'), value: 'telecommunications' },
      { label: this.translateService.instant('company_profile.industries.media_entertainment'), value: 'media_entertainment' },
      { label: this.translateService.instant('company_profile.industries.consulting'), value: 'consulting' },
      { label: this.translateService.instant('company_profile.industries.other'), value: 'other' }
    ]);

    // Initialize company sizes with translations
    this.companySizes.set([
      { label: this.translateService.instant('company_profile.sizes.startup'), value: CompanySize.STARTUP },
      { label: this.translateService.instant('company_profile.sizes.small'), value: CompanySize.SMALL },
      { label: this.translateService.instant('company_profile.sizes.medium'), value: CompanySize.MEDIUM },
      { label: this.translateService.instant('company_profile.sizes.large'), value: CompanySize.LARGE },
      { label: this.translateService.instant('company_profile.sizes.enterprise'), value: CompanySize.ENTERPRISE }
    ]);
    
    this.initializeForm();
    this.loadCompanyProfile();
  }

  ngOnDestroy(): void {
    // Cleanup if needed
  }

  private initializeForm(): void {
    console.log('CompanyProfileComponent: Initializing form');
    this.companyForm = this.fb.group({
      id: [null],
      name: ['', [Validators.required, Validators.minLength(2)]],
      type: ['corporate'],
      industry: [''],
      website_url: [''],
      description: [''],
      city: [''],
      country: [''],
      address: [''],
      postal_code: [''],
      contact_email: ['', [Validators.email]],
      contact_person_name: [''],
      contact_person_designation: [''],
      contact_phone: [''],
      size: [CompanySize.SMALL],
      logo_url: ['']
    });
    console.log('CompanyProfileComponent: Form initialized', this.companyForm);
  }

  private async loadCompanyProfile(): Promise<void> {
    try {
      console.log('CompanyProfileComponent: Loading company profile');
      this.isLoading.set(true);
      
      // Load company profile data
      const companyResponse = await this.companyService.getMyCompany().toPromise();
      console.log('CompanyProfileComponent: Company API response', companyResponse);
      
      if (companyResponse?.data) {
        const company = companyResponse.data;
        console.log('CompanyProfileComponent: Company data loaded', company);
        
        // Update form with company data
        this.companyForm.patchValue({
          id: company.id || null,
          name: company.name || '',
          type: company.company_type || 'corporate', // API returns 'company_type'
          industry: company.industry || '',
          website_url: company.website_url || '',
          description: company.description || '',
          city: company.city || '',
          country: company.country || '',
          address: company.address || '',
          postal_code: company.postal_code || '',
          contact_email: company.contact_email || '',
          contact_person_name: company.contact_person_name || '',
          contact_person_designation: company.contact_person_designation || '',
          contact_phone: company.contact_phone || '',
          size: company.size || CompanySize.SMALL,
          logo_url: company.logo_url || company.logo_path || ''
        });
        
        // Set company statistics if available
        if (company.detailed_statistics) {
          this.companyStats = {
            total_jobs: (company.detailed_statistics.jobs_by_status?.active || 0) + 
                       (company.detailed_statistics.jobs_by_status?.inactive || 0) + 
                       (company.detailed_statistics.jobs_by_status?.closed || 0),
            active_jobs: company.detailed_statistics.jobs_by_status?.active || 0,
            total_applications: company.detailed_statistics.total_applications || 0,
            pending_applications: company.detailed_statistics.pending_applications || 0,
            views: 0 // This might not be available in the current API
          };
        }
      } else {
        console.log('CompanyProfileComponent: No company data found, using defaults');
        // Set default values if no company profile exists
        this.companyForm.patchValue({
          name: '',
          type: 'corporate',
          industry: '',
          description: '',
          contact_email: this.getCurrentUser()?.email || ''
        });
      }

      // Load additional company statistics if not already loaded from main response
      if (!this.companyStats) {
        try {
          const statsResponse = await this.companyService.getCompanyStatistics().toPromise();
          if (statsResponse?.success) {
            this.companyStats = statsResponse.data;
            console.log('CompanyProfileComponent: Additional statistics loaded', this.companyStats);
          }
        } catch (statsError) {
          console.warn('CompanyProfileComponent: Could not load additional statistics', statsError);
          // Statistics are optional, so we don't show error to user
        }
      }

    } catch (error) {
      console.error('Error loading company profile:', error);
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('common.error'),
        detail: this.translateService.instant('company_profile.errors.load_error')
      });
      
      // Set default values on error
      this.companyForm.patchValue({
        name: '',
        type: 'corporate',
        industry: '',
        description: '',
        contact_email: this.getCurrentUser()?.email || ''
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  startEditing(): void {
    // Open dialog instead of inline editing
    this.openEditDialog();
  }

  openEditDialog(): void {
    const ref = this.dialogService.open(CompanyEditDialogComponent, {
      header: this.translateService.instant('company_profile.dialogs.edit_profile'),
      width: '900px',
      height: 'auto',
      modal: true,
      breakpoints: {
        '960px': '90vw',
        '640px': '95vw'
      },
      data: {
        company: this.companyForm.value
      }
    });

    ref.onClose.subscribe((result: any) => {
      if (result?.success) {
        this.loadCompanyProfile();
      }
    });
  }

  openIdentityDialog(): void {
    const ref = this.dialogService.open(EditIdentityDialogComponent, {
      width: '700px',
      modal: true,
      breakpoints: { '960px': '90vw', '640px': '95vw' },
      data: { company: this.companyForm.value }
    });

    ref.onClose.subscribe((result: any) => {
      console.log('CompanyProfileComponent: Identity dialog closed with result:', result);
      if (result?.success && result?.data) {
        console.log('CompanyProfileComponent: Updating form directly with response data:', result.data);
        this.updateFormWithResponseData(result.data);
      }
    });
  }

  openAboutDialog(): void {
    const ref = this.dialogService.open(EditAboutDialogComponent, {
      width: '600px',
      modal: true,
      breakpoints: { '960px': '90vw', '640px': '95vw' },
      data: { company: this.companyForm.value }
    });

    ref.onClose.subscribe((result: any) => {
      if (result?.success && result?.data) {
        console.log('CompanyProfileComponent: Updating form directly with response data:', result.data);
        this.updateFormWithResponseData(result.data);
      }
    });
  }

  openLocationDialog(): void {
    const ref = this.dialogService.open(EditLocationDialogComponent, {
      width: '600px',
      modal: true,
      breakpoints: { '960px': '90vw', '640px': '95vw' },
      data: { company: this.companyForm.value }
    });

    ref.onClose.subscribe((result: any) => {
      if (result?.success && result?.data) {
        console.log('CompanyProfileComponent: Updating form directly with response data:', result.data);
        this.updateFormWithResponseData(result.data);
      }
    });
  }

  openContactDialog(): void {
    const ref = this.dialogService.open(EditContactDialogComponent, {
      width: '600px',
      modal: true,
      breakpoints: { '960px': '90vw', '640px': '95vw' },
      data: { company: this.companyForm.value }
    });

    ref.onClose.subscribe((result: any) => {
      if (result?.success && result?.data) {
        console.log('CompanyProfileComponent: Updating form directly with response data:', result.data);
        this.updateFormWithResponseData(result.data);
      }
    });
  }

  cancelEditing(): void {
    this.isEditing.set(false);
    this.loadCompanyProfile(); // Reload original data
  }

  /**
   * Update form directly with response data (like worker profile)
   * This provides immediate UI updates without full page reload
   */
  private updateFormWithResponseData(responseData: any): void {
    console.log('CompanyProfileComponent: Updating form with response data:', responseData);
    console.log('CompanyProfileComponent: Current form values before update:', this.companyForm.value);
    
    // API now returns enum values directly (e.g., 'corporate', 'startup', etc.)
    // No conversion needed!
    const updateData = {
      id: responseData.id || this.companyForm.get('id')?.value,
      name: responseData.name || this.companyForm.get('name')?.value,
      type: responseData.company_type || this.companyForm.get('type')?.value, // Use company_type from API
      industry: responseData.industry || this.companyForm.get('industry')?.value,
      website_url: responseData.website_url || this.companyForm.get('website_url')?.value,
      description: responseData.description || this.companyForm.get('description')?.value,
      city: responseData.city || this.companyForm.get('city')?.value,
      country: responseData.country || this.companyForm.get('country')?.value,
      address: responseData.address || this.companyForm.get('address')?.value,
      postal_code: responseData.postal_code || this.companyForm.get('postal_code')?.value,
      contact_email: responseData.contact_email || this.companyForm.get('contact_email')?.value,
      contact_person_name: responseData.contact_person_name || this.companyForm.get('contact_person_name')?.value,
      contact_person_designation: responseData.contact_person_designation || this.companyForm.get('contact_person_designation')?.value,
      contact_phone: responseData.contact_phone || this.companyForm.get('contact_phone')?.value,
      size: responseData.size || this.companyForm.get('size')?.value,
      logo_url: responseData.logo_url || this.companyForm.get('logo_url')?.value
    };
    
    console.log('CompanyProfileComponent: Data to update form with:', updateData);
    
    this.companyForm.patchValue(updateData);
    
    console.log('CompanyProfileComponent: Form values after update:', this.companyForm.value);
    console.log('CompanyProfileComponent: Form updated successfully');
    
    // Force change detection to ensure UI updates
    this.cdr.detectChanges();
  }

  async saveProfile(): Promise<void> {
    if (this.companyForm.invalid) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('company_profile.validation_error'),
        detail: this.translateService.instant('company_profile.fill_required_fields')
      });
      return;
    }

    try {
      this.isSaving.set(true);
      console.log('CompanyProfileComponent: Saving profile data');
      
      const formData = { ...this.companyForm.value };
      
      // Rename 'type' field to 'company_type' for API
      if (formData.type) {
        formData.company_type = formData.type;
        delete formData.type;
      }
      
      console.log('CompanyProfileComponent: Form data to save', formData);
      
      const response = await this.companyService.updateMyCompany(formData).toPromise();
      console.log('CompanyProfileComponent: Save response', response);
      
      if (response?.data || response?.success) {
        this.messageService.add({
          severity: 'success',
          summary: this.translateService.instant('common.success'),
          detail: this.translateService.instant('company_profile.messages.update_success')
        });
        this.isEditing.set(false);
        
        // Update form directly with response data (like worker profile)
        if (response?.data) {
          this.updateFormWithResponseData(response.data);
        }
      } else {
        throw new Error(response?.message || 'Update failed');
      }

    } catch (error) {
      console.error('Error updating company profile:', error);
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('common.error'),
        detail: this.translateService.instant('company_profile.messages.update_error')
      });
    } finally {
      this.isSaving.set(false);
    }
  }

  startLogoEdit(): void {
    this.isEditingLogo.set(true);
  }

  cancelLogoEdit(): void {
    this.isEditingLogo.set(false);
    this.selectedLogoFile = null;
  }

  onLogoSelect(event: any): void {
    const file = event.files[0];
    if (file) {
      this.selectedLogoFile = file;
      
      // Preview the image
      const reader = new FileReader();
      reader.onload = (e) => {
        this.companyForm.patchValue({
          logo_url: e.target?.result as string
        });
      };
      reader.readAsDataURL(file);
    }
  }

  saveLogo(): void {
    if (!this.selectedLogoFile) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('common.warning'),
        detail: this.translateService.instant('company_profile.select_logo_file')
      });
      return;
    }

    this.isSaving.set(true);
    
    this.companyService.uploadLogo(this.selectedLogoFile).subscribe({
      next: (response) => {
        if (response.success) {
          console.log('Logo upload response:', response);
          
          // Update the form with the new logo URL
          if (response.data?.logo_url) {
            // Add cache-busting parameter to force browser to reload image
            const cacheBustedUrl = `${response.data.logo_url}?t=${Date.now()}`;
            this.companyForm.patchValue({
              logo_url: cacheBustedUrl
            });
          }
          
          this.messageService.add({
            severity: 'success',
            summary: this.translateService.instant('common.success'),
            detail: this.translateService.instant('company_profile.messages.logo_upload_success')
          });
          
          this.isEditingLogo.set(false);
          this.selectedLogoFile = null;
          
          console.log('CompanyProfileComponent: Logo updated directly in form');
        }
      },
      error: (error) => {
        console.error('Error uploading logo:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: error?.error?.message || this.translateService.instant('company_profile.messages.logo_upload_error')
        });
      },
      complete: () => {
        this.isSaving.set(false);
      }
    });
  }

  getCurrentUser(): any {
    return this.authService.getCurrentUser();
  }

  getCompanyType(): string {
    const type = this.companyForm.get('type')?.value;
    return this.companyTypes.find(t => t.value === type)?.label || this.translateService.instant('company_profile.not_mentioned');
  }

  getCompanySize(): string {
    const size = this.companyForm.get('size')?.value;
    return this.companySizes().find(s => s.value === size)?.label || this.translateService.instant('company_profile.not_specified');
  }

  getIndustry(): string {
    const industry = this.companyForm.get('industry')?.value;
    return this.industries().find(i => i.value === industry)?.label || this.translateService.instant('company_profile.not_mentioned');
  }

  getCountry(): string {
    const country = this.companyForm.get('country')?.value;
    return this.countries.find(c => c.value === country)?.label || this.translateService.instant('company_profile.not_specified');
  }
}

