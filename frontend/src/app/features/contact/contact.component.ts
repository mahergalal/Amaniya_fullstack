import { Component, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { ButtonModule } from 'primeng/button';
import { ToastModule } from 'primeng/toast';
import { MessageService } from 'primeng/api';
import { firstValueFrom } from 'rxjs';
import { CompanyHeaderComponent } from '../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../shared/components/footer/footer.component';
import { ApiService } from '../../core/services/api.service';
import { COUNTRY_OPTIONS } from '../../core/models/company-enums';

@Component({
  selector: 'app-contact',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    ButtonModule,
    ToastModule,
    CompanyHeaderComponent,
    FooterComponent,
  ],
  providers: [MessageService],
  templateUrl: './contact.component.html',
  styleUrl: './contact.component.scss',
})
export class ContactComponent {
  private fb = inject(FormBuilder);
  private apiService = inject(ApiService);
  private messageService = inject(MessageService);

  contactForm: FormGroup;
  isLoading = signal(false);
  countryOptions = COUNTRY_OPTIONS;

  subjectOptions = [
    { label: 'General Inquiry', value: 'general' },
    { label: 'Support Request', value: 'support' },
    { label: 'Sales Inquiry', value: 'sales' },
    { label: 'Partnership', value: 'partnership' },
    { label: 'Feedback', value: 'feedback' },
    { label: 'Other', value: 'other' },
  ];

  contactInfo = [
    {
      icon: 'pi pi-map-marker',
      title: 'Office Address',
      content: 'Dubai, United Arab Emirates',
      link: null,
    },
    {
      icon: 'pi pi-phone',
      title: 'Phone',
      content: '+971509359276',
      link: 'https://wa.me/971509359276',
    },

    {
      icon: 'pi pi-envelope',
      title: 'Email',
      content: 'info@amaniyaworkers.com',
      link: 'mailto:info@amaniyaworkers.com',
    },
    {
      icon: 'pi pi-clock',
      title: 'Business Hours',
      content: 'Sunday - Thursday: 9:00 AM - 6:00 PM',
      link: null,
    },
  ];

  constructor() {
    this.contactForm = this.fb.group({
      name: ['', Validators.required],
      email: ['', [Validators.required, Validators.email]],
      phone: ['', Validators.required],
      country: [''],
      subject: ['general', Validators.required],
      message: ['', [Validators.required, Validators.minLength(10)]],
    });
  }

  async submitContactForm(): Promise<void> {
    if (this.contactForm.invalid) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please fill in all required fields correctly',
      });
      return;
    }

    this.isLoading.set(true);

    try {
      const formValue = this.contactForm.value;
      const payload = {
        full_name: formValue.name,
        email: formValue.email,
        contact_number: formValue.phone,
        country: formValue.country || null,
        subject: formValue.subject,
        message: formValue.message,
      };

      const response = await firstValueFrom(
        this.apiService.post<any>('/contact-requests', payload)
      );

      if (response.success) {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Your message has been sent successfully! We will get back to you soon.',
        });

        // Reset form
        this.contactForm.reset({
          subject: 'general',
          country: '',
        });
      }
    } catch (error: any) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: error?.error?.message || 'Failed to send message. Please try again.',
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  scrollToContactForm(): void {
    const element = document.getElementById('contact-form');
    if (element) {
      element.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
      });

      setTimeout(() => {
        const firstInput = element.querySelector('input');
        if (firstInput) {
          firstInput.focus();
        }
      }, 500);
    }
  }
}
