import { Component, OnInit, inject, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ButtonModule } from 'primeng/button';
import { ToastModule } from 'primeng/toast';
import { SkeletonModule } from 'primeng/skeleton';
import { MessageService } from 'primeng/api';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { firstValueFrom } from 'rxjs';
import { CompanyHeaderComponent } from '../../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { ApiService } from '../../../core/services/api.service';
import { CompanySubscriptionService } from '../../../core/services/company-subscription.service';
import { CompanySubscriptionPlan } from '../../../core/models/company-subscription.model';
import { COUNTRY_OPTIONS } from '../../../core/models/company-enums';
import { LanguageService } from '../../../core/services/language.service';

@Component({
  selector: 'app-employer-home',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    InputTextModule,
    DropdownModule,
    ButtonModule,
    ToastModule,
    SkeletonModule,
    TranslateModule,
    CompanyHeaderComponent,
    FooterComponent,
  ],
  providers: [MessageService],
  templateUrl: './employer-home.component.html',
  styleUrl: './employer-home.component.scss',
})
export class EmployerHomeComponent implements OnInit {
  private fb = inject(FormBuilder);
  private apiService = inject(ApiService);
  private subscriptionService = inject(CompanySubscriptionService);
  private messageService = inject(MessageService);
  private translateService = inject(TranslateService);
  public languageService = inject(LanguageService);

  requestDemoForm: FormGroup;
  isLoading = signal(false);
  countryOptions = COUNTRY_OPTIONS;
  plans = signal<CompanySubscriptionPlan[]>([]);
  isLoadingPlans = signal(false);

  industryOptions = computed(() => [
    { label: this.translateService.instant('employer_home.industry_it'), value: 'it' },
    { label: this.translateService.instant('employer_home.industry_construction'), value: 'construction' },
    { label: this.translateService.instant('employer_home.industry_healthcare'), value: 'healthcare' },
    { label: this.translateService.instant('employer_home.industry_retail'), value: 'retail' },
  ]);

  constructor() {
    this.requestDemoForm = this.fb.group({
      name: ['', Validators.required],
      phone: ['', Validators.required],
      email: ['', [Validators.required, Validators.email]],
      city: [''],
      country: [''],
      company: ['', Validators.required],
      interest: ['it'],
    });
  }

  ngOnInit(): void {
    this.loadPlans();
  }

  async loadPlans(): Promise<void> {
    this.isLoadingPlans.set(true);
    try {
      const plans = await this.subscriptionService.getActivePlans().toPromise();
      this.plans.set(plans || []);
    } catch (error) {
      //console.error('Failed to load subscription plans:', error);
    } finally {
      this.isLoadingPlans.set(false);
    }
  }

  getPlanColor(plan: CompanySubscriptionPlan): string {
    const colors: { [key: string]: string } = {
      basic: '#3b82f6', // blue
      standard: '#8b5cf6', // purple
      premium: '#f59e0b', // amber
      enterprise: '#10b981', // green
    };
    return colors[plan.slug] || '#ef4444';
  }

  async submitRequest(): Promise<void> {
    if (this.requestDemoForm.invalid) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('employer_home.form_validation_error'),
        detail: this.translateService.instant('employer_home.form_validation_detail'),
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
        industry: formValue.interest,
      };

      const response = await firstValueFrom(this.apiService.post<any>('/demo-requests', payload));

      if (response.success) {
        this.messageService.add({
          severity: 'success',
          summary: this.translateService.instant('employer_home.form_success'),
          detail: this.translateService.instant('employer_home.form_success_detail'),
        });

        // Reset form
        this.requestDemoForm.reset({
          interest: 'it',
          country: '',
        });
      }
    } catch (error: any) {
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('employer_home.form_error'),
        detail: error?.error?.message || this.translateService.instant('employer_home.form_error_detail'),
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
        block: 'start',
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
