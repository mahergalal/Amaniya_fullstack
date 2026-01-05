import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { DynamicDialogRef, DynamicDialogConfig } from 'primeng/dynamicdialog';
import { MessageService } from 'primeng/api';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { CompanyService } from '../../../../core/services/company.service';

@Component({
  selector: 'app-edit-contact-dialog',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, InputTextModule, ButtonModule, TranslateModule],
  template: `
    <div class="modern-dialog">
      <!-- Header -->
      <div class="dialog-header">
        <div class="header-content">
          <div class="icon-wrapper">
            <i class="pi pi-phone"></i>
          </div>
          <div class="header-text">
            <h2 class="dialog-title">{{ 'company_profile.dialogs.edit_contact.title' | translate }}</h2>
            <p class="dialog-subtitle">{{ 'company_profile.dialogs.edit_contact.subtitle' | translate }}</p>
          </div>
        </div>
      </div>

      <!-- Form Content -->
      <div class="dialog-content">
        <form [formGroup]="form" (ngSubmit)="onSave()" class="modern-form">
          <div class="form-section">
            <div class="form-field enhanced">
              <label for="contact_person_name" class="field-label">
                <i class="pi pi-user field-icon"></i>
                {{ 'company_profile.dialogs.edit_contact.contact_person' | translate }}
              </label>
              <div class="input-wrapper">
                <input 
                  pInputText 
                  id="contact_person_name" 
                  formControlName="contact_person_name" 
                  [placeholder]="'company_profile.dialogs.edit_contact.contact_person_placeholder' | translate" 
                  class="modern-input">
                <div class="input-focus-border"></div>
              </div>
            </div>
          </div>

          <div class="form-section">
            <div class="form-field enhanced">
              <label for="contact_person_designation" class="field-label">
                <i class="pi pi-briefcase field-icon"></i>
                {{ 'company_profile.dialogs.edit_contact.designation' | translate }}
              </label>
              <div class="input-wrapper">
                <input 
                  pInputText 
                  id="contact_person_designation" 
                  formControlName="contact_person_designation" 
                  [placeholder]="'company_profile.dialogs.edit_contact.designation_placeholder' | translate" 
                  class="modern-input">
                <div class="input-focus-border"></div>
              </div>
            </div>
          </div>

          <div class="form-section">
            <div class="form-row">
              <div class="form-field enhanced">
                <label for="contact_phone" class="field-label">
                  <i class="pi pi-phone field-icon"></i>
                  {{ 'company_profile.dialogs.edit_contact.contact_number' | translate }}
                </label>
                <div class="input-wrapper">
                  <input 
                    pInputText 
                    id="contact_phone" 
                    formControlName="contact_phone" 
                    [placeholder]="'company_profile.dialogs.edit_contact.contact_number_placeholder' | translate" 
                    class="modern-input">
                  <div class="input-focus-border"></div>
                </div>
              </div>
              
              <div class="form-field enhanced">
                <label for="contact_email" class="field-label">
                  <i class="pi pi-envelope field-icon"></i>
                  {{ 'company_profile.dialogs.edit_contact.contact_email' | translate }}
                </label>
                <div class="input-wrapper">
                  <input 
                    pInputText 
                    id="contact_email" 
                    type="email" 
                    formControlName="contact_email" 
                    [placeholder]="'company_profile.dialogs.edit_contact.contact_email_placeholder' | translate" 
                    class="modern-input"
                    [class.error]="form.get('contact_email')?.invalid && form.get('contact_email')?.touched">
                  <div class="input-focus-border"></div>
                </div>
                <div class="error-message" *ngIf="form.get('contact_email')?.invalid && form.get('contact_email')?.touched">
                  <i class="pi pi-exclamation-triangle"></i>
                  {{ 'company_profile.dialogs.edit_contact.email_error' | translate }}
                </div>
              </div>
            </div>
          </div>
        </form>
      </div>

      <!-- Actions Footer -->
      <div class="dialog-footer">
        <div class="action-buttons">
          <button 
            pButton 
            type="button" 
            [label]="'common.cancel' | translate" 
            icon="pi pi-times"
            class="cancel-btn" 
            (click)="onCancel()">
          </button>
          <button 
            pButton 
            type="submit" 
            [label]="'common.save_changes' | translate" 
            icon="pi pi-check"
            [disabled]="form.invalid || isSaving" 
            [loading]="isSaving" 
            class="save-btn"
            (click)="onSave()">
          </button>
        </div>
      </div>
    </div>
  `,
  styles: [`
    /* Global text selection prevention for dialog */
    ::ng-deep .modern-dialog * {
      user-select: none !important;
      -webkit-user-select: none !important;
      -moz-user-select: none !important;
      -ms-user-select: none !important;
    }
    
    ::ng-deep .modern-dialog input,
    ::ng-deep .modern-dialog textarea {
      user-select: text !important;
      -webkit-user-select: text !important;
      -moz-user-select: text !important;
      -ms-user-select: text !important;
    }

    .modern-dialog {
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
      overflow: visible !important;
      animation: slideInUp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
      position: relative;
      z-index: 1;
      
      /* Hide scrollbar */
      scrollbar-width: none; /* Firefox */
      -ms-overflow-style: none; /* IE and Edge */
      
      &::-webkit-scrollbar {
        display: none; /* Chrome, Safari, Opera */
      }
      
      /* Prevent text selection globally */
      user-select: none !important;
      -webkit-user-select: none !important;
      -moz-user-select: none !important;
      -ms-user-select: none !important;
      
      /* Allow text selection only for input fields */
      input, textarea {
        user-select: text !important;
        -webkit-user-select: text !important;
        -moz-user-select: text !important;
        -ms-user-select: text !important;
      }
    }

    @keyframes slideInUp {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Header Styles */
    .dialog-header {
      background: linear-gradient(135deg, #dc2626 0%, #f59e0b 100%);
      padding: 2rem;
      color: white;
      position: relative;
      overflow: hidden;
      user-select: none;
      -webkit-user-select: none;
      -moz-user-select: none;
      -ms-user-select: none;
    }

    .dialog-header::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/><circle cx="10" cy="60" r="0.5" fill="rgba(255,255,255,0.1)"/><circle cx="90" cy="40" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
      opacity: 0.3;
    }

    .header-content {
      display: flex;
      align-items: center;
      gap: 1rem;
      position: relative;
      z-index: 1;
      
      /* Force no selection */
      user-select: none !important;
      -webkit-user-select: none !important;
      -moz-user-select: none !important;
      -ms-user-select: none !important;
    }

    .icon-wrapper {
      width: 60px;
      height: 60px;
      background: rgba(255, 255, 255, 0.2);
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .icon-wrapper i {
      font-size: 24px;
      color: white;
    }

    .dialog-title {
      font-size: 1.5rem;
      font-weight: 700;
      margin: 0;
      letter-spacing: -0.025em;
      user-select: none;
      -webkit-user-select: none;
      -moz-user-select: none;
      -ms-user-select: none;
    }

    .dialog-subtitle {
      font-size: 0.875rem;
      opacity: 0.9;
      margin: 0.25rem 0 0 0;
      font-weight: 400;
      user-select: none;
      -webkit-user-select: none;
      -moz-user-select: none;
      -ms-user-select: none;
    }

    /* Content Styles */
    .dialog-content {
      padding: 2rem;
      background: #fafbfc;
      overflow: visible !important;
      position: relative;
      z-index: 1;
      
      /* Hide scrollbar */
      scrollbar-width: none; /* Firefox */
      -ms-overflow-style: none; /* IE and Edge */
      
      &::-webkit-scrollbar {
        display: none; /* Chrome, Safari, Opera */
      }
    }

    .modern-form {
      display: flex;
      flex-direction: column;
      gap: 1.5rem;
      
      /* Hide scrollbar */
      scrollbar-width: none; /* Firefox */
      -ms-overflow-style: none; /* IE and Edge */
      
      &::-webkit-scrollbar {
        display: none; /* Chrome, Safari, Opera */
      }
    }

    .form-section {
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
      border: 1px solid #e1e5e9;
      transition: all 0.2s ease;
      overflow: visible !important;
      position: relative;
      z-index: 1;
    }

    .form-section:hover {
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      border-color: #d1d9e0;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1.5rem;
    }

    .form-field.enhanced {
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }

    .field-label {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.875rem;
      font-weight: 600;
      color: #374151;
      letter-spacing: -0.01em;
    }

    .field-icon {
      font-size: 14px;
      color: #6b7280;
    }

    /* Input Styles */
    .input-wrapper {
      position: relative;
    }

    .modern-input {
      width: 100%;
      padding: 0.875rem 1rem;
      border: 2px solid #e5e7eb;
      border-radius: 12px;
      font-size: 0.875rem;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      background: linear-gradient(135deg, #ffffff 0%, #fafbfc 100%);
      color: #111827;
      position: relative;
      overflow: hidden;
    }

    .modern-input:focus {
      outline: none;
      border-color: #dc2626;
      box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
    }

    .modern-input.error {
      border-color: #ef4444;
      box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }

    .input-focus-border {
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 2px;
      background: linear-gradient(90deg, #dc2626, #f59e0b);
      transform: scaleX(0);
      transition: transform 0.3s ease;
    }

    .modern-input:focus + .input-focus-border {
      transform: scaleX(1);
    }

    /* Error Message */
    .error-message {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      color: #ef4444;
      font-size: 0.8125rem;
      font-weight: 500;
      margin-top: 0.5rem;
    }

    .error-message i {
      font-size: 12px;
    }

    /* Footer Styles */
    .dialog-footer {
      background: white;
      padding: 1.5rem 2rem;
      border-top: 1px solid #e5e7eb;
    }

    .action-buttons {
      display: flex;
      justify-content: flex-end;
      gap: 1rem;
    }

    /* Button Styles */
    ::ng-deep .cancel-btn {
      background: #f8fafc !important;
      color: #64748b !important;
      border: 1px solid #e2e8f0 !important;
      border-radius: 8px !important;
      padding: 0.75rem 1.5rem !important;
      font-weight: 600 !important;
      transition: all 0.2s ease !important;
    }

    ::ng-deep .cancel-btn:hover {
      background: #f1f5f9 !important;
      border-color: #cbd5e1 !important;
      transform: translateY(-1px) !important;
    }

    ::ng-deep .save-btn {
      background: linear-gradient(135deg, #dc2626 0%, #f59e0b 100%) !important;
      border: none !important;
      border-radius: 8px !important;
      padding: 0.75rem 1.5rem !important;
      font-weight: 600 !important;
      color: white !important;
      transition: all 0.2s ease !important;
      box-shadow: 0 4px 12px rgba(220, 38, 38, 0.4) !important;
    }

    ::ng-deep .save-btn:hover:not(:disabled) {
      transform: translateY(-2px) !important;
      box-shadow: 0 8px 20px rgba(220, 38, 38, 0.5) !important;
    }

    ::ng-deep .save-btn:disabled {
      opacity: 0.6 !important;
      transform: none !important;
      box-shadow: 0 2px 6px rgba(220, 38, 38, 0.2) !important;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
      .dialog-header {
        padding: 1.5rem;
      }
      
      .dialog-content {
        padding: 1.5rem;
      }
      
      .dialog-footer {
        padding: 1rem 1.5rem;
      }
      
      .form-row {
        grid-template-columns: 1fr;
        gap: 1rem;
      }
      
      .header-content {
        flex-direction: column;
        text-align: center;
        gap: 0.75rem;
      }
      
      .icon-wrapper {
        width: 50px;
        height: 50px;
      }
      
      .dialog-title {
        font-size: 1.25rem;
      }
      
      .action-buttons {
        flex-direction: column-reverse;
        gap: 0.75rem;
      }
      
      ::ng-deep .cancel-btn,
      ::ng-deep .save-btn {
        width: 100% !important;
      }
    }

    @media (max-width: 480px) {
      .modern-dialog {
        margin: 1rem;
        border-radius: 12px;
      }
      
      .dialog-header,
      .dialog-content,
      .dialog-footer {
        padding: 1rem;
      }
    }
  `]
})
export class EditContactDialogComponent implements OnInit {
  private fb = inject(FormBuilder);
  private companyService = inject(CompanyService);
  private messageService = inject(MessageService);
  protected translateService = inject(TranslateService);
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
          this.messageService.add({ 
            severity: 'success', 
            summary: this.translateService.instant('common.success'), 
            detail: this.translateService.instant('company_profile.dialogs.edit_contact.success_message') 
          });
          this.ref.close({ success: true, data: response.data });
        } else {
         // console.error('EditContactDialog: No data in response:', response);
          this.messageService.add({ 
            severity: 'error', 
            summary: this.translateService.instant('common.error'), 
            detail: this.translateService.instant('company_profile.dialogs.edit_contact.no_data_error') 
          });
          this.isSaving = false;
        }
      },
      error: (error) => {
        this.messageService.add({ 
          severity: 'error', 
          summary: this.translateService.instant('common.error'), 
          detail: error?.error?.message || this.translateService.instant('company_profile.dialogs.edit_contact.update_error') 
        });
        this.isSaving = false;
      },
      complete: () => { this.isSaving = false; }
    });
  }

  onCancel(): void {
    this.ref.close({ success: false });
  }
}

