import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { DynamicDialogRef, DynamicDialogConfig } from 'primeng/dynamicdialog';
import { MessageService } from 'primeng/api';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ButtonModule } from 'primeng/button';
import { COMPANY_TYPE_OPTIONS, CompanySize } from '../../../../core/models';
import { CompanyService } from '../../../../core/services/company.service';

@Component({
  selector: 'app-edit-identity-dialog',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, InputTextModule, DropdownModule, ButtonModule],
  template: `
    <div class="edit-dialog">
      <form [formGroup]="form" (ngSubmit)="onSave()">
        <div class="form-field">
          <label for="name">Company Name <span class="required">*</span></label>
          <input pInputText id="name" formControlName="name" placeholder="Enter company name" class="form-control">
          <small class="error" *ngIf="form.get('name')?.invalid && form.get('name')?.touched">
            Company name is required (minimum 2 characters)
          </small>
        </div>

        <div class="form-row">
          <div class="form-field">
            <label for="type">Company Type</label>
            <p-dropdown id="type" formControlName="type" [options]="companyTypes" 
              placeholder="Select type" styleClass="w-full"></p-dropdown>
          </div>
          <div class="form-field">
            <label for="size">Company Size</label>
            <p-dropdown id="size" formControlName="size" [options]="companySizes" 
              placeholder="Select size" styleClass="w-full"></p-dropdown>
          </div>
        </div>

        <div class="form-row">
          <div class="form-field">
            <label for="industry">Industry</label>
            <p-dropdown id="industry" formControlName="industry" [options]="industries" 
              [filter]="true" placeholder="Select industry" styleClass="w-full"></p-dropdown>
          </div>
          <div class="form-field">
            <label for="website_url">Website</label>
            <input pInputText id="website_url" formControlName="website_url" 
              placeholder="https://www.example.com" class="form-control">
          </div>
        </div>

        <div class="dialog-actions">
          <button pButton type="button" label="Cancel" class="p-button-text" (click)="onCancel()"></button>
          <button pButton type="submit" label="Save" [disabled]="form.invalid || isSaving" [loading]="isSaving" 
            class="save-btn"></button>
        </div>
      </form>
    </div>
  `,
  styles: [`
    .edit-dialog { padding: 1rem; }
    .form-field { margin-bottom: 1.25rem; display: flex; flex-direction: column; gap: 0.5rem; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
    label { font-size: 0.875rem; font-weight: 500; color: #374151; }
    .required { color: #dc2626; }
    .form-control { width: 100%; padding: 0.625rem; border: 2px solid #e5e7eb; border-radius: 8px; transition: all 0.3s; }
    .form-control:hover { border-color: #fca5a5; }
    .form-control:focus { outline: none; border-color: #dc2626; box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1); }
    .error { color: #dc2626; font-size: 0.8125rem; }
    .dialog-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e5e7eb; }
    .save-btn { background: linear-gradient(135deg, #dc2626 0%, #f59e0b 100%) !important; border: none !important; }
    @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
  `]
})
export class EditIdentityDialogComponent implements OnInit {
  private fb = inject(FormBuilder);
  private companyService = inject(CompanyService);
  private messageService = inject(MessageService);
  public ref = inject(DynamicDialogRef);
  public config = inject(DynamicDialogConfig);

  form!: FormGroup;
  isSaving = false;

  companyTypes = COMPANY_TYPE_OPTIONS;
  companySizes = [
    { label: '1-10 employees', value: CompanySize.STARTUP },
    { label: '11-50 employees', value: CompanySize.SMALL },
    { label: '51-200 employees', value: CompanySize.MEDIUM },
    { label: '201-1000 employees', value: CompanySize.LARGE },
    { label: '1000+ employees', value: CompanySize.ENTERPRISE }
  ];
  industries = [
    { label: 'Information Technology', value: 'information_technology' },
    { label: 'Healthcare', value: 'healthcare' },
    { label: 'Finance', value: 'finance' },
    { label: 'Education', value: 'education' },
    { label: 'Manufacturing', value: 'manufacturing' },
    { label: 'Construction', value: 'construction' },
    { label: 'Retail', value: 'retail' },
    { label: 'Hospitality', value: 'hospitality' },
    { label: 'Other', value: 'other' }
  ];

  ngOnInit(): void {
    const company = this.config.data?.company;
    this.form = this.fb.group({
      name: [company?.name || '', [Validators.required, Validators.minLength(2)]],
      type: [company?.type || 'corporate'],
      industry: [company?.industry || ''],
      size: [company?.size || CompanySize.SMALL],
      website_url: [company?.website_url || '']
    });
  }

  onSave(): void {
    if (this.form.invalid) return;
    
    this.isSaving = true;
    const formData = { ...this.form.value };
    console.log('EditIdentityDialog: Form data before sending:', formData);
    
    // Rename 'type' field to 'company_type' for API
    if (formData.type) {
      formData.company_type = formData.type;
      delete formData.type;
      console.log('EditIdentityDialog: Renamed type -> company_type:', formData.company_type);
    }
    
    console.log('EditIdentityDialog: Sending to API:', formData);

    this.companyService.updateMyCompany(formData).subscribe({
      next: (response) => {
        console.log('EditIdentityDialog: Update response:', response);
        if (response?.data || response?.success) {
          this.messageService.add({ severity: 'success', summary: 'Success', detail: 'Company identity updated successfully' });
          this.ref.close({ success: true, data: response.data });
        } else {
          console.error('EditIdentityDialog: No data in response:', response);
          this.messageService.add({ severity: 'error', summary: 'Error', detail: 'No data received from server' });
          this.isSaving = false;
        }
      },
      error: (error) => {
        console.error('EditIdentityDialog: Update error:', error);
        this.messageService.add({ severity: 'error', summary: 'Error', detail: error?.error?.message || 'Failed to update' });
        this.isSaving = false;
      },
      complete: () => { this.isSaving = false; }
    });
  }

  onCancel(): void {
    this.ref.close({ success: false });
  }
}

