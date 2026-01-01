import { Component, inject, signal, computed } from '@angular/core';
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
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { LanguageService } from '../../core/services/language.service';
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
    TranslateModule,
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
  translateService = inject(TranslateService);
  languageService = inject(LanguageService);

  contactForm: FormGroup;
  isLoading = signal(false);
  countryOptions = COUNTRY_OPTIONS;

  // Reactive to language changes
  subjectOptions = computed(() => {
    // Access currentLanguage to trigger recomputation on language change
    this.languageService.currentLanguage();

    return [
      { label: this.translateService.instant('contact.subject_options.general'), value: 'general' },
      { label: this.translateService.instant('contact.subject_options.support'), value: 'support' },
      { label: this.translateService.instant('contact.subject_options.sales'), value: 'sales' },
      {
        label: this.translateService.instant('contact.subject_options.partnership'),
        value: 'partnership',
      },
      {
        label: this.translateService.instant('contact.subject_options.feedback'),
        value: 'feedback',
      },
      { label: this.translateService.instant('contact.subject_options.other'), value: 'other' },
    ];
  });

  contactInfo = computed(() => {
    // Access currentLanguage to trigger recomputation on language change
    this.languageService.currentLanguage();

    return [
      {
        icon: 'pi pi-map-marker',
        title: this.translateService.instant('contact.office_address'),
        content: 'Dubai, United Arab Emirates',
        link: null,
      },
      {
        icon: 'pi pi-phone',
        title: this.translateService.instant('contact.phone_label'),
        content: '+971509359276',
        link: 'https://wa.me/971509359276',
      },
      {
        icon: 'pi pi-envelope',
        title: this.translateService.instant('contact.email_label'),
        content: 'info@amaniyaworkers.com',
        link: 'mailto:info@amaniyaworkers.com',
      },
      {
        icon: 'pi pi-clock',
        title: this.translateService.instant('contact.business_hours'),
        content: 'Sunday - Thursday: 9:00 AM - 6:00 PM',
        link: null,
      },
    ];
  });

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
        summary: this.translateService.instant('contact.validation_error'),
        detail: this.translateService.instant('contact.fill_required_fields'),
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
          summary: this.translateService.instant('common.success'),
          detail: this.translateService.instant('contact.message_sent'),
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
        summary: this.translateService.instant('common.error'),
        detail: error?.error?.message || this.translateService.instant('contact.message_failed'),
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
