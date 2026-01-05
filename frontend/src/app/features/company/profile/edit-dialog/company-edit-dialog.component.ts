import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { DynamicDialogRef, DynamicDialogConfig } from 'primeng/dynamicdialog';
import { MessageService } from 'primeng/api';

// PrimeNG Modules
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { ButtonModule } from 'primeng/button';
import { ProgressSpinnerModule } from 'primeng/progressspinner';

// Models
import { COMPANY_TYPE_OPTIONS, COUNTRY_OPTIONS, CompanySize } from '../../../../core/models';
import { CompanyService } from '../../../../core/services/company.service';

@Component({
  selector: 'app-company-edit-dialog',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    ButtonModule,
    ProgressSpinnerModule
  ],
  templateUrl: './company-edit-dialog.component.html',
  styleUrl: './company-edit-dialog.component.scss'
})
export class CompanyEditDialogComponent implements OnInit {
  private fb = inject(FormBuilder);
  private companyService = inject(CompanyService);
  private messageService = inject(MessageService);
  public ref = inject(DynamicDialogRef);
  public config = inject(DynamicDialogConfig);

  companyForm!: FormGroup;
  isSaving = false;

  // Dropdown options
  companyTypes = COMPANY_TYPE_OPTIONS;
  countries = COUNTRY_OPTIONS;
  
  industries = [
    { label: 'Information Technology', value: 'information_technology' },
    { label: 'Healthcare', value: 'healthcare' },
    { label: 'Finance', value: 'finance' },
    { label: 'Education', value: 'education' },
    { label: 'Manufacturing', value: 'manufacturing' },
    { label: 'Construction', value: 'construction' },
    { label: 'Retail', value: 'retail' },
    { label: 'Hospitality', value: 'hospitality' },
    { label: 'Transportation', value: 'transportation' },
    { label: 'Real Estate', value: 'real_estate' },
    { label: 'Energy', value: 'energy' },
    { label: 'Telecommunications', value: 'telecommunications' },
    { label: 'Media & Entertainment', value: 'media_entertainment' },
    { label: 'Consulting', value: 'consulting' },
    { label: 'Other', value: 'other' }
  ];

  companySizes = [
    { label: '1-10 employees', value: CompanySize.STARTUP },
    { label: '11-50 employees', value: CompanySize.SMALL },
    { label: '51-200 employees', value: CompanySize.MEDIUM },
    { label: '201-1000 employees', value: CompanySize.LARGE },
    { label: '1000+ employees', value: CompanySize.ENTERPRISE }
  ];

  ngOnInit(): void {
    this.initializeForm();
    if (this.config.data?.company) {
      this.loadCompanyData(this.config.data.company);
    }
  }

  private initializeForm(): void {
    this.companyForm = this.fb.group({
      name: ['', [Validators.required, Validators.minLength(2)]],
      company_type: ['corporate'],
      industry: [''],
      website_url: ['', [Validators.pattern('https?://.+')]],
      description: ['', [Validators.minLength(20)]],
      city: [''],
      country: [''],
      address: [''],
      postal_code: [''],
      contact_email: ['', [Validators.email]],
      contact_person_name: [''],
      contact_person_designation: [''],
      contact_phone: [''],
      size: [CompanySize.SMALL],
      location: ['']
    });
  }

  private loadCompanyData(company: any): void {
    this.companyForm.patchValue({
      name: company.name || '',
      company_type: company.company_type || 'corporate',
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
      location: company.location || ''
    });
  }

  onSave(): void {
    if (this.companyForm.invalid) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please fill in all required fields correctly'
      });
      return;
    }

    this.isSaving = true;
    const formData = { ...this.companyForm.value };
    
    // Convert country label back to enum value for API
    if (formData.country) {
      const countryOption = COUNTRY_OPTIONS.find(c => c.label === formData.country);
      if (countryOption) {
        formData.country = countryOption.value;
      }
    }
    
    // Convert company type label back to enum value for API
    if (formData.company_type) {
      const typeOption = COMPANY_TYPE_OPTIONS.find(t => t.label === formData.company_type);
      if (typeOption) {
        formData.company_type = typeOption.value;
      }
    }

    this.companyService.updateMyCompany(formData).subscribe({
      next: (response) => {
        if (response?.success) {
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Company profile updated successfully'
          });
          this.ref.close({ success: true, data: response.data });
        }
      },
      error: (error) => {
       // console.error('Error updating company:', error);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: error?.error?.message || 'Failed to update company profile'
        });
        this.isSaving = false;
      },
      complete: () => {
        this.isSaving = false;
      }
    });
  }

  onCancel(): void {
    this.ref.close({ success: false });
  }
}

