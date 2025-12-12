import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { SkeletonModule } from 'primeng/skeleton';
import { DialogModule } from 'primeng/dialog';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ToastModule } from 'primeng/toast';
import { MessageService } from 'primeng/api';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { CompanyHeaderComponent } from '../../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { CompanySubscriptionService } from '../../../core/services/company-subscription.service';
import { SystemSettingsService } from '../../../core/services/system-settings.service';
import { SubscriptionRequestService } from '../../../core/services/subscription-request.service';
import { AuthService } from '../../../core/services/auth.service';
import { CompanyService } from '../../../core/services/company.service';
import { EnumService, EnumOption } from '../../../core/services/enum.service';
import { CompanySubscriptionPlan } from '../../../core/models/company-subscription.model';

@Component({
  selector: 'app-company-products',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    TagModule,
    SkeletonModule,
    DialogModule,
    InputTextModule,
    DropdownModule,
    ToastModule,
    HeaderComponent,
    CompanyHeaderComponent,
    FooterComponent,
  ],
  templateUrl: './products.component.html',
  styleUrls: ['./products.component.scss', './products-dialog-styles.scss'],
  providers: [MessageService],
})
export class CompanyProductsComponent implements OnInit {
  private subscriptionService = inject(CompanySubscriptionService);
  private systemSettingsService = inject(SystemSettingsService);
  private subscriptionRequestService = inject(SubscriptionRequestService);
  authService = inject(AuthService); // Make public for template access
  private companyService = inject(CompanyService);
  private enumService = inject(EnumService);
  private messageService = inject(MessageService);
  private router = inject(Router);
  private fb = inject(FormBuilder);

  // Signals
  plans = signal<CompanySubscriptionPlan[]>([]);
  isLoadingPlans = signal(false);
  jobPostingRequiresSubscription = signal(false);
  showRequestDialog = signal(false);
  selectedPlanForRequest = signal<CompanySubscriptionPlan | null>(null);
  isSubmittingRequest = signal(false);
  countries = signal<EnumOption[]>([]);
  activeSubscription = signal<any>(null);
  isLoadingSubscription = signal(false);
  pendingRequests = signal<any[]>([]);

  // Request Form
  requestForm: FormGroup;

  constructor() {
    // Initialize request form
    this.requestForm = this.fb.group({
      contact_name: ['', [Validators.required, Validators.maxLength(255)]],
      contact_email: ['', [Validators.required, Validators.email, Validators.maxLength(255)]],
      contact_phone: ['', [Validators.required, Validators.maxLength(50)]],
      country: ['', [Validators.required]],
      city: ['', [Validators.required, Validators.maxLength(255)]],
    });
  }

  growthPlanItems = [
    {
      icon: 'pi pi-target',
      title: 'Target CV Collection',
      description: '1,700–2,500 completed CVs in first 90 days',
    },
    {
      icon: 'pi pi-percentage',
      title: 'Launch Offer',
      description: '50% discount for first 2 months',
    },
    {
      icon: 'pi pi-upload',
      title: 'Free CV Upload',
      description: 'Free CV upload for the first 1,000 users',
    },
    {
      icon: 'pi pi-users',
      title: 'Partnerships',
      description: 'Universities and training centers',
    },
    {
      icon: 'pi pi-gift',
      title: 'Referral System',
      description: 'Invite a friend = free upgrade',
    },
  ];

  recommendations = [
    {
      icon: 'pi pi-chart-line',
      title: 'Strong Balance',
      description: 'Perfect balance between market attraction and operational sustainability',
    },
    {
      icon: 'pi pi-arrow-up',
      title: 'Growth Strategy',
      description: 'Price increase by 20% once platform reaches 10,000 CVs and 50 paying clients',
    },
    {
      icon: 'pi pi-check-circle',
      title: 'Market Ready',
      description: "Strategic readiness for Amaniya Workers' market entry and early-stage scaling",
    },
  ];

  ngOnInit(): void {
    this.loadPlans();
    this.loadJobPostingSetting();
    this.loadCountries();
    this.loadActiveSubscription();
    this.loadPendingRequests();
    this.prefillFormWithUserData();
  }

  async loadPlans(): Promise<void> {
    this.isLoadingPlans.set(true);
    try {
      const plans = await this.subscriptionService.getActivePlans().toPromise();
      this.plans.set(plans || []);
    } catch (error) {
      console.error('Failed to load subscription plans:', error);
    } finally {
      this.isLoadingPlans.set(false);
    }
  }

  async loadJobPostingSetting(): Promise<void> {
    try {
      const response = await this.systemSettingsService.getCompanyJobPostingSetting().toPromise();
      this.jobPostingRequiresSubscription.set(response?.value || false);
    } catch (error) {
      console.error('Failed to load job posting setting:', error);
      this.jobPostingRequiresSubscription.set(false);
    }
  }

  async loadActiveSubscription(): Promise<void> {
    const user = this.authService.currentUser();
    if (!user) {
      console.log('Products: No user logged in');
      return;
    }

    this.isLoadingSubscription.set(true);
    try {
      // Get company ID
      const response = await this.companyService.getMyCompany().toPromise();
      const companyId = response?.data?.id;
      console.log('Products: Company ID:', companyId);

      if (companyId) {
        const subscriptionResponse = await this.subscriptionService
          .getCompanyActiveSubscription(companyId)
          .toPromise();
        console.log('Products: Subscription Response:', subscriptionResponse);

        // Extract subscription from response (API returns { data: subscription })
        const subscription = (subscriptionResponse as any)?.data || subscriptionResponse;
        console.log('Products: Active Subscription:', subscription);
        this.activeSubscription.set(subscription);
      }
    } catch (error) {
      console.error('Failed to load active subscription:', error);
      this.activeSubscription.set(null);
    } finally {
      this.isLoadingSubscription.set(false);
    }
  }

  isPlanActive(plan: CompanySubscriptionPlan): boolean {
    const subscription = this.activeSubscription();
    console.log('Products: Checking if plan is active', {
      planId: plan.id,
      planName: plan.name,
      subscription: subscription,
      subscriptionPlanId: subscription?.subscription_plan?.id,
    });
    return subscription?.subscription_plan?.id === plan.id;
  }

  getRemainingDays(plan: CompanySubscriptionPlan): number {
    if (!this.isPlanActive(plan)) return 0;

    const subscription = this.activeSubscription();
    if (!subscription?.expires_at) return 0;

    const expiryDate = new Date(subscription.expires_at);
    const today = new Date();
    const diffTime = expiryDate.getTime() - today.getTime();
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    console.log('Products: Remaining days calculation', {
      expiryDate,
      today,
      diffDays,
    });

    return diffDays > 0 ? diffDays : 0;
  }

  async loadPendingRequests(): Promise<void> {
    const user = this.authService.currentUser();
    if (!user) {
      console.log('Products: No user logged in for pending requests');
      return;
    }

    try {
      const requests = await this.subscriptionRequestService.getMyRequests().toPromise();
      console.log('Products: Pending Requests:', requests);
      // Filter only pending requests
      const pending = (requests || []).filter((r: any) => r.status === 'pending');
      this.pendingRequests.set(pending);
    } catch (error) {
      console.error('Failed to load pending requests:', error);
      this.pendingRequests.set([]);
    }
  }

  hasPendingRequest(plan: CompanySubscriptionPlan): boolean {
    const requests = this.pendingRequests();
    return requests.some(
      (r: any) => r.company_subscription_plan_id === plan.id && r.status === 'pending'
    );
  }

  getPlanButtonLabel(plan: CompanySubscriptionPlan): string {
    if (this.isPlanActive(plan)) {
      return 'Selected';
    } else if (this.hasPendingRequest(plan)) {
      return 'Pending Review';
    }
    return 'Select Plan';
  }

  getPlanButtonIcon(plan: CompanySubscriptionPlan): string {
    if (this.isPlanActive(plan)) {
      return 'pi pi-check-circle';
    } else if (this.hasPendingRequest(plan)) {
      return 'pi pi-clock';
    }
    return 'pi pi-shopping-cart';
  }

  isPlanButtonDisabled(plan: CompanySubscriptionPlan): boolean {
    return this.isPlanActive(plan) || this.hasPendingRequest(plan);
  }

  selectPlan(plan: CompanySubscriptionPlan): void {
    // Check if user is logged in
    const user = this.authService.currentUser();
    if (!user) {
      // Redirect to login
      this.router.navigate(['/company/auth/login']);
      return;
    }

    // Check if plan is already active
    if (this.isPlanActive(plan)) {
      this.messageService.add({
        severity: 'info',
        summary: 'Already Subscribed',
        detail: `You are currently subscribed to the ${plan.name} plan. Your subscription is active.`,
        life: 5000,
      });
      return;
    }

    // Check if there's already a pending request for this plan
    if (this.hasPendingRequest(plan)) {
      this.messageService.add({
        severity: 'info',
        summary: 'Request Already Submitted',
        detail: `Your subscription request for the ${plan.name} plan has been submitted and is currently under review. Please wait for our team to respond. We'll contact you shortly!`,
        life: 7000,
        icon: 'pi pi-clock',
      });
      return;
    }

    // Open request dialog
    this.selectedPlanForRequest.set(plan);
    this.showRequestDialog.set(true);
    this.prefillFormWithUserData();
  }

  async loadCountries(): Promise<void> {
    try {
      const response = await this.enumService.getCountries().toPromise();
      // Extract data from ApiResponse if needed
      const countries = Array.isArray(response) ? response : response?.data || [];
      this.countries.set(countries);
    } catch (error) {
      console.error('Failed to load countries:', error);
      this.countries.set([]);
    }
  }

  async prefillFormWithUserData(): Promise<void> {
    const user = this.authService.currentUser();
    if (!user) return;

    try {
      // Get company data
      const response = await this.companyService.getMyCompany().toPromise();
      const company = response?.data;

      if (company) {
        this.requestForm.patchValue({
          contact_name: company.contact_person_name || user.name || '',
          contact_email: company.contact_email || user.email || '',
          contact_phone: company.contact_phone || '',
          country: company.country || '',
          city: company.city || '',
        });
      } else {
        // Fallback to user data
        this.requestForm.patchValue({
          contact_name: user.name || '',
          contact_email: user.email || '',
        });
      }
    } catch (error) {
      console.error('Failed to prefill form:', error);
      // Fallback to user data
      this.requestForm.patchValue({
        contact_name: user.name || '',
        contact_email: user.email || '',
      });
    }
  }

  async submitRequest(): Promise<void> {
    if (this.requestForm.invalid) {
      this.requestForm.markAllAsTouched();
      return;
    }

    const user = this.authService.currentUser();
    const selectedPlan = this.selectedPlanForRequest();

    if (!user || !selectedPlan) {
      return;
    }

    // Get company ID
    let companyId: number | undefined;
    try {
      const response = await this.companyService.getMyCompany().toPromise();
      companyId = response?.data?.id;
    } catch (error) {
      console.error('Failed to get company:', error);
    }

    if (!companyId) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Company not found. Please try again.',
        life: 5000,
      });
      return;
    }

    this.isSubmittingRequest.set(true);

    try {
      const requestData = {
        company_id: companyId,
        company_subscription_plan_id: selectedPlan.id,
        ...this.requestForm.value,
      };

      await this.subscriptionRequestService.createRequest(requestData).toPromise();

      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: 'Subscription request submitted successfully! Our team will review it shortly.',
        life: 5000,
      });

      this.showRequestDialog.set(false);
      this.requestForm.reset();
      this.selectedPlanForRequest.set(null);

      // Reload pending requests to update UI
      await this.loadPendingRequests();
    } catch (error: any) {
      console.error('Failed to submit request:', error);
      const errorMessage =
        error?.error?.message || 'Failed to submit subscription request. Please try again.';
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: errorMessage,
        life: 5000,
      });
    } finally {
      this.isSubmittingRequest.set(false);
    }
  }

  closeRequestDialog(): void {
    this.showRequestDialog.set(false);
    this.selectedPlanForRequest.set(null);
    this.requestForm.reset();
  }

  getPlanColor(plan: CompanySubscriptionPlan): string {
    const colors: { [key: string]: string } = {
      basic: '#3b82f6', // blue
      standard: '#8b5cf6', // purple
      premium: '#f59e0b', // amber
      enterprise: '#10b981', // green
    };
    return colors[plan.slug] || '#3b82f6';
  }

  scrollToPricing(): void {
    const element = document.getElementById('pricing-section');
    if (element) {
      element.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
      });
    }
  }
}
