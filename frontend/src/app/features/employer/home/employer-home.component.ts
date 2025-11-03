import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ButtonModule } from 'primeng/button';
import { ToastModule } from 'primeng/toast';
import { MessageService } from 'primeng/api';
import { firstValueFrom } from 'rxjs';
import { CompanyHeaderComponent } from '../../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { ApiService } from '../../../core/services/api.service';
import { COUNTRY_OPTIONS } from '../../../core/models/company-enums';

@Component({
  selector: 'app-employer-home',
  standalone: true,
  imports: [CommonModule, RouterModule, ReactiveFormsModule, InputTextModule, DropdownModule, ButtonModule, ToastModule, CompanyHeaderComponent, FooterComponent],
  providers: [MessageService],
  templateUrl: './employer-home.component.html',
  styleUrl: './employer-home.component.scss'
})
export class EmployerHomeComponent {
  private fb = inject(FormBuilder);
  private apiService = inject(ApiService);
  private messageService = inject(MessageService);

  requestDemoForm: FormGroup;
  isLoading = signal(false);
  countryOptions = COUNTRY_OPTIONS;

  industryOptions = [
    { label: 'IT & Software', value: 'it' },
    { label: 'Construction', value: 'construction' },
    { label: 'Healthcare', value: 'healthcare' },
    { label: 'Retail', value: 'retail' }
  ];

  constructor() {
    this.requestDemoForm = this.fb.group({
      name: ['', Validators.required],
      phone: ['', Validators.required],
      email: ['', [Validators.required, Validators.email]],
      city: [''],
      country: [''],
      company: ['', Validators.required],
      interest: ['it']
    });
  }

  async submitRequest(): Promise<void> {
    if (this.requestDemoForm.invalid) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please fill in all required fields correctly'
      });
      return;
    }

    this.isLoading.set(true);

    try {
      const formValue = this.requestDemoForm.value;
      const payload = {
        full_name: formValue.name,
        contact_number: formValue.phone,
        email: formValue.email,
        city: formValue.city || null,
        country: formValue.country || null,
        organization_name: formValue.company,
        industry: formValue.interest
      };

      const response = await firstValueFrom(
        this.apiService.post<any>('/demo-requests', payload)
      );

      if (response.success) {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Demo request submitted successfully! We will contact you soon.'
        });

        // Reset form
        this.requestDemoForm.reset({
          interest: 'it',
          country: ''
        });
      }
    } catch (error: any) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: error?.error?.message || 'Failed to submit demo request. Please try again.'
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  scrollToDemoForm(): void {
    const element = document.getElementById('request-demo');
    if (element) {
      element.scrollIntoView({ 
        behavior: 'smooth', 
        block: 'start' 
      });
      
      // Optional: Focus on the first input field after scroll
      setTimeout(() => {
        const firstInput = element.querySelector('input');
        if (firstInput) {
          firstInput.focus();
        }
      }, 500);
    }
  }
}


