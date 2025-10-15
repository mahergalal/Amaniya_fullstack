import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup } from '@angular/forms';
import { DynamicDialogRef, DynamicDialogConfig } from 'primeng/dynamicdialog';
import { MessageService } from 'primeng/api';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ButtonModule } from 'primeng/button';
import { COUNTRY_OPTIONS } from '../../../../core/models';
import { CompanyService } from '../../../../core/services/company.service';

@Component({
  selector: 'app-edit-location-dialog',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, InputTextModule, DropdownModule, ButtonModule],
  template: `
    <div class="edit-dialog">
      <form [formGroup]="form" (ngSubmit)="onSave()">
        <div class="form-row">
          <div class="form-field">
            <label for="city">City</label>
            <input pInputText id="city" formControlName="city" placeholder="Enter city" class="form-control">
          </div>
          <div class="form-field">
            <label for="country">Country</label>
            <p-dropdown id="country" formControlName="country" [options]="countries" 
              [filter]="true" filterBy="label" placeholder="Select country" styleClass="w-full"></p-dropdown>
          </div>
        </div>

        <div class="form-field">
          <label for="address">Address Details</label>
          <input pInputText id="address" formControlName="address" 
            placeholder="Street address, building, floor" class="form-control">
        </div>

        <div class="form-field">
          <label for="postal_code">Postal / Zip Code</label>
          <input pInputText id="postal_code" formControlName="postal_code" 
            placeholder="Enter postal code" class="form-control">
        </div>

        <div class="dialog-actions">
          <button pButton type="button" label="Cancel" class="p-button-text" (click)="onCancel()"></button>
          <button pButton type="submit" label="Save" [disabled]="isSaving" [loading]="isSaving" 
            class="save-btn"></button>
        </div>
      </form>
    </div>
  `,
  styles: [`
    .edit-dialog { padding: 1rem; }
    .form-field { margin-bottom: 1.25rem; display: flex; flex-direction: column; gap: 0.5rem; }
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem; }
    label { font-size: 0.875rem; font-weight: 500; color: #374151; }
    .form-control { width: 100%; padding: 0.625rem; border: 2px solid #e5e7eb; border-radius: 8px; transition: all 0.3s; }
    .form-control:hover { border-color: #fca5a5; }
    .form-control:focus { outline: none; border-color: #dc2626; box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1); }
    .dialog-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e5e7eb; }
    .save-btn { background: linear-gradient(135deg, #dc2626 0%, #f59e0b 100%) !important; border: none !important; }
    @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
  `]
})
export class EditLocationDialogComponent implements OnInit {
  private fb = inject(FormBuilder);
  private companyService = inject(CompanyService);
  private messageService = inject(MessageService);
  public ref = inject(DynamicDialogRef);
  public config = inject(DynamicDialogConfig);

  form!: FormGroup;
  isSaving = false;
  countries = COUNTRY_OPTIONS;

  ngOnInit(): void {
    const company = this.config.data?.company;
    this.form = this.fb.group({
      city: [company?.city || ''],
      country: [company?.country || ''],
      address: [company?.address || ''],
      postal_code: [company?.postal_code || '']
    });
  }

  onSave(): void {
    this.isSaving = true;
    const formData = { ...this.form.value };
    
    // No conversion needed - API now works with enum values directly

    this.companyService.updateMyCompany(formData).subscribe({
      next: (response) => {
        if (response?.data || response?.success) {
          this.messageService.add({ severity: 'success', summary: 'Success', detail: 'Location updated successfully' });
          this.ref.close({ success: true, data: response.data });
        } else {
          console.error('EditLocationDialog: No data in response:', response);
          this.messageService.add({ severity: 'error', summary: 'Error', detail: 'No data received from server' });
          this.isSaving = false;
        }
      },
      error: (error) => {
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

