import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { DynamicDialogRef, DynamicDialogConfig } from 'primeng/dynamicdialog';
import { MessageService } from 'primeng/api';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { CompanyService } from '../../../../core/services/company.service';

@Component({
  selector: 'app-edit-contact-dialog',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, InputTextModule, ButtonModule],
  template: `
    <div class="edit-dialog">
      <form [formGroup]="form" (ngSubmit)="onSave()">
        <div class="form-field">
          <label for="contact_person_name">Contact Person</label>
          <input pInputText id="contact_person_name" formControlName="contact_person_name" 
            placeholder="Enter full name" class="form-control">
        </div>

        <div class="form-field">
          <label for="contact_person_designation">Designation</label>
          <input pInputText id="contact_person_designation" formControlName="contact_person_designation" 
            placeholder="e.g., HR Manager, Recruitment Specialist" class="form-control">
        </div>

        <div class="form-row">
          <div class="form-field">
            <label for="contact_phone">Contact Number</label>
            <input pInputText id="contact_phone" formControlName="contact_phone" 
              placeholder="+1234567890" class="form-control">
          </div>
          <div class="form-field">
            <label for="contact_email">Contact Email</label>
            <input pInputText id="contact_email" type="email" formControlName="contact_email" 
              placeholder="contact@company.com" class="form-control">
            <small class="error" *ngIf="form.get('contact_email')?.invalid && form.get('contact_email')?.touched">
              Please enter a valid email address
            </small>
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
    .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem; }
    label { font-size: 0.875rem; font-weight: 500; color: #374151; }
    .form-control { width: 100%; padding: 0.625rem; border: 2px solid #e5e7eb; border-radius: 8px; transition: all 0.3s; }
    .form-control:hover { border-color: #fca5a5; }
    .form-control:focus { outline: none; border-color: #dc2626; box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1); }
    .error { color: #dc2626; font-size: 0.8125rem; }
    .dialog-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e5e7eb; }
    .save-btn { background: linear-gradient(135deg, #dc2626 0%, #f59e0b 100%) !important; border: none !important; }
    @media (max-width: 640px) { .form-row { grid-template-columns: 1fr; } }
  `]
})
export class EditContactDialogComponent implements OnInit {
  private fb = inject(FormBuilder);
  private companyService = inject(CompanyService);
  private messageService = inject(MessageService);
  public ref = inject(DynamicDialogRef);
  public config = inject(DynamicDialogConfig);

  form!: FormGroup;
  isSaving = false;

  ngOnInit(): void {
    const company = this.config.data?.company;
    this.form = this.fb.group({
      contact_person_name: [company?.contact_person_name || ''],
      contact_person_designation: [company?.contact_person_designation || ''],
      contact_phone: [company?.contact_phone || ''],
      contact_email: [company?.contact_email || '', [Validators.email]]
    });
  }

  onSave(): void {
    if (this.form.invalid) return;
    
    this.isSaving = true;
    this.companyService.updateMyCompany(this.form.value).subscribe({
      next: (response) => {
        if (response?.data || response?.success) {
          this.messageService.add({ severity: 'success', summary: 'Success', detail: 'Contact information updated successfully' });
          this.ref.close({ success: true, data: response.data });
        } else {
          console.error('EditContactDialog: No data in response:', response);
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

