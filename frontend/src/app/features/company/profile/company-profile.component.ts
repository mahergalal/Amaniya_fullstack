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
import { environment } from '../../../../environments/environment';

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
      logo_url: [''],
      logo_path: [null as string | null]
    });
  }

  private async loadCompanyProfile(): Promise<void> {
    try {
      this.isLoading.set(true);
      
      // Load company profile data
      const companyResponse = await this.companyService.getMyCompany().toPromise();
      
      if (companyResponse?.data) {
        const company = companyResponse.data;
        
        // Update form with company data. Prefer building logo URL from logo_path using
        // environment.baseUrl so the image loads even when the backend asset() uses a different base.
        // Preserve existing logo_path/logo_url when API omits them (e.g. older backend or cached).
        const logoPath = company.logo_path ?? this.companyForm.get('logo_path')?.value ?? null;
        const base = environment?.baseUrl || (environment?.apiUrl || '').replace(/\/api\/v1\/?$/, '');
        const logoUrl = logoPath && base
          ? `${base}/storage/${logoPath}`
          : (company.logo_url || this.companyForm.get('logo_url')?.value || '');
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
          logo_url: logoUrl,
          logo_path: logoPath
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
          }
        } catch (statsError) {
         // console.warn('CompanyProfileComponent: Could not load additional statistics', statsError);
          // Statistics are optional, so we don't show error to user
        }
      }

    } catch (error) {
     // console.error('Error loading company profile:', error);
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
      if (result?.success && result?.data) {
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
    // API now returns enum values directly (e.g., 'corporate', 'startup', etc.)
    // No conversion needed! Prefer building logo_url from logo_path when available.
    const base = environment?.baseUrl || (environment?.apiUrl || '').replace(/\/api\/v1\/?$/, '');
    const logoUrl = (responseData.logo_path && base)
      ? `${base}/storage/${responseData.logo_path}`
      : (responseData.logo_url || this.companyForm.get('logo_url')?.value);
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
      logo_url: logoUrl,
      logo_path: responseData.logo_path ?? this.companyForm.get('logo_path')?.value
    };
    
    this.companyForm.patchValue(updateData);
    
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
      
      const formData = { ...this.companyForm.value };
      
      // Rename 'type' field to 'company_type' for API
      if (formData.type) {
        formData.company_type = formData.type;
        delete formData.type;
      }
      
      const response = await this.companyService.updateMyCompany(formData).toPromise();
      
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
     // console.error('Error updating company profile:', error);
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
      // Do not patch logo_url/logo_path here; saveLogo will set them from the API response.
      // Patching with a data URL would overwrite the current logo and break cancel/display.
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
        if (!response?.success) return;
        // Support both { data: { logo_path, logo_url } } and top-level { logo_path, logo_url }
        const d = response.data ?? response;
        const rawPath = d?.logo_path ?? (response as { logo_path?: string })?.logo_path;
        const path = (typeof rawPath === 'string' && rawPath.trim()) ? rawPath.trim() : null;
        const base = environment?.baseUrl || (environment?.apiUrl || '').replace(/\/api\/v1\/?$/, '');
        const rawUrl = d?.logo_url ?? (response as { logo_url?: string })?.logo_url;
        const url = path && base
          ? `${base}/storage/${path}?t=${Date.now()}`
          : (typeof rawUrl === 'string' && rawUrl)
            ? `${String(rawUrl).split('?')[0]}?t=${Date.now()}`
            : null;
        if (path || url) {
          this.companyForm.patchValue({
            logo_url: url || this.companyForm.get('logo_url')?.value || '',
            logo_path: path || this.companyForm.get('logo_path')?.value || null
          });
          this.cdr.detectChanges();
        }
        this.messageService.add({
          severity: 'success',
          summary: this.translateService.instant('common.success'),
          detail: this.translateService.instant('company_profile.messages.logo_upload_success')
        });
        this.isEditingLogo.set(false);
        this.selectedLogoFile = null;
        // Refetch company so UI stays in sync with server (handles any backend shape/caching)
        setTimeout(() => this.loadCompanyProfile(), 400);
      },
      error: (error) => {
       // console.error('Error uploading logo:', error);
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

  /**
   * Resolve company logo URL. Prefer building from logo_path using environment.baseUrl
   * so the image loads even when the backend asset() uses a different base.
   */
  getCompanyLogoUrl(): string | undefined {
    const path = this.companyForm.get('logo_path')?.value;
    const base = environment?.baseUrl || (environment?.apiUrl || '').replace(/\/api\/v1\/?$/, '');
    if (path && base) {
      return `${base}/storage/${path}`;
    }
    const url = this.companyForm.get('logo_url')?.value;
    return url && typeof url === 'string' ? url : undefined;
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

