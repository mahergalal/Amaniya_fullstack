import { Component, OnInit, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { DynamicDialogRef, DynamicDialogConfig } from 'primeng/dynamicdialog';
import { MessageService } from 'primeng/api';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { ButtonModule } from 'primeng/button';
import { CompanyService } from '../../../../core/services/company.service';

@Component({
  selector: 'app-edit-about-dialog',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule, InputTextareaModule, ButtonModule],
  template: `
    <div class="edit-dialog">
      <form [formGroup]="form" (ngSubmit)="onSave()">
        <div class="form-field">
          <label for="description">Company Description</label>
          <textarea pInputTextarea id="description" formControlName="description" 
            rows="8" placeholder="Tell us about your company..." class="form-control"></textarea>
          <small class="char-count">{{ form.get('description')?.value?.length || 0 }} characters</small>
          <small class="error" *ngIf="form.get('description')?.invalid && form.get('description')?.touched">
            Description should be at least 20 characters
          </small>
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
    .form-field { display: flex; flex-direction: column; gap: 0.5rem; }
    label { font-size: 0.875rem; font-weight: 500; color: #374151; }
    .form-control { width: 100%; padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; 
      font-family: inherit; transition: all 0.3s; resize: vertical; min-height: 200px; }
    .form-control:hover { border-color: #fca5a5; }
    .form-control:focus { outline: none; border-color: #dc2626; box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1); }
    .char-count { color: #6b7280; font-size: 0.8125rem; }
    .error { color: #dc2626; font-size: 0.8125rem; }
    .dialog-actions { display: flex; justify-content: flex-end; gap: 0.75rem; margin-top: 1.5rem; 
      padding-top: 1rem; border-top: 1px solid #e5e7eb; }
    .save-btn { background: linear-gradient(135deg, #dc2626 0%, #f59e0b 100%) !important; border: none !important; }
  `]
})
export class EditAboutDialogComponent implements OnInit {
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
      description: [company?.description || '', [Validators.minLength(20)]]
    });
  }

  onSave(): void {
    if (this.form.invalid) return;
    
    this.isSaving = true;
    this.companyService.updateMyCompany(this.form.value).subscribe({
      next: (response) => {
        if (response?.data || response?.success) {
          this.messageService.add({ severity: 'success', summary: 'Success', detail: 'Company description updated successfully' });
          this.ref.close({ success: true, data: response.data });
        } else {
          console.error('EditAboutDialog: No data in response:', response);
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

