import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TableModule } from 'primeng/table';
import { TagModule } from 'primeng/tag';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { InputNumberModule } from 'primeng/inputnumber';
import { DropdownModule } from 'primeng/dropdown';
import { DialogModule } from 'primeng/dialog';
import { ConfirmDialogModule } from 'primeng/confirmdialog';
import { ToastModule } from 'primeng/toast';
import { CheckboxModule } from 'primeng/checkbox';
import { TabViewModule } from 'primeng/tabview';
import { TooltipModule } from 'primeng/tooltip';
import { MessageService, ConfirmationService } from 'primeng/api';
import { CompanySubscriptionService } from '../../../core/services/company-subscription.service';
import { AuthService } from '../../../core/services/auth.service';
import { UserService } from '../../../core/services/user.service';
import { CompanyService } from '../../../core/services/company.service';
import { Company } from '../../../core/models';
import {
  CompanySubscriptionPlan,
  CompanySubscription,
  CompanySubscriptionStats,
  CompanySubscriptionPlanStats,
  CreateCompanySubscriptionPlanRequest,
  UpdateCompanySubscriptionPlanRequest,
  CreateCompanySubscriptionRequest,
  UpdateCompanySubscriptionRequest
} from '../../../core/models/company-subscription.model';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

@Component({
  selector: 'app-company-subscription-management',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    TableModule,
    TagModule,
    InputTextModule,
    InputTextareaModule,
    InputNumberModule,
    DropdownModule,
    DialogModule,
    ConfirmDialogModule,
    ToastModule,
    CheckboxModule,
    TabViewModule,
    TooltipModule,
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './company-subscription-management.component.html',
  styleUrl: './company-subscription-management.component.scss',
  providers: [MessageService, ConfirmationService]
})
export class CompanySubscriptionManagementComponent implements OnInit {
  private subscriptionService = inject(CompanySubscriptionService);
  private companyService = inject(CompanyService);
  private userService = inject(UserService);
  private authService = inject(AuthService);
  private fb = inject(FormBuilder);
  private messageService = inject(MessageService);
  private confirmationService = inject(ConfirmationService);

  // Signals
  isLoading = signal(false);
  companies = signal<Company[]>([]);
  plans = signal<CompanySubscriptionPlan[]>([]);
  subscriptions = signal<CompanySubscription[]>([]);
  planStats = signal<CompanySubscriptionPlanStats>({ total: 0, active: 0, inactive: 0 });
  subscriptionStats = signal<CompanySubscriptionStats>({ total: 0, active: 0, expired: 0, cancelled: 0 });
  selectedPlan = signal<CompanySubscriptionPlan | null>(null);
  selectedSubscription = signal<CompanySubscription | null>(null);

  // Dialog states
  showPlanDialog = signal(false);
  showSubscriptionDialog = signal(false);
  showPlanStatsDialog = signal(false);
  showSubscriptionStatsDialog = signal(false);

  // Forms
  planForm: FormGroup;
  subscriptionForm: FormGroup;

  // Computed values
  activePlans = signal<CompanySubscriptionPlan[]>([]);
  expiredSubscriptions = signal<CompanySubscription[]>([]);

  constructor() {
    this.planForm = this.fb.group({
      name: ['', Validators.required],
      slug: ['', Validators.required],
      description: [''],
      price: [0, [Validators.required, Validators.min(0)]],
      job_posts_limit: [0, [Validators.required, Validators.min(0)]],
      profile_views_limit: [0, [Validators.required, Validators.min(0)]],
      cv_downloads_limit: [0, [Validators.required, Validators.min(0)]],
      priority_order: [0, Validators.min(0)],
      is_active: [true],
      features: [[]]
    });

    this.subscriptionForm = this.fb.group({
      company_id: ['', Validators.required],
      company_subscription_plan_id: ['', Validators.required],
      starts_at: [''],
      expires_at: [''],
      status: ['active'],
      amount_paid: [0, Validators.min(0)],
      payment_method: [''],
      transaction_id: [''],
      cancellation_reason: ['']
    });
  }

  ngOnInit(): void {
    this.loadData();
  }

  loadData(): void {
    this.isLoading.set(true);
    Promise.all([
      this.loadCompanies(),
      this.loadPlans(),
      this.loadSubscriptions(),
      this.loadPlanStats(),
      this.loadSubscriptionStats()
    ]).finally(() => {
      this.isLoading.set(false);
    });
  }

  async loadCompanies(): Promise<void> {
    try {
      const response = await this.companyService.getCompanies().toPromise();
      this.companies.set(response?.data || []);
    } catch (error) {
      console.error('Failed to load companies:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to load companies'
      });
    }
  }

  async loadPlans(): Promise<void> {
    try {
      // Use the public active plans endpoint for now
      // TODO: Add proper super admin authentication for full plan management
      const plans = await this.subscriptionService.getActivePlans().toPromise();
      this.plans.set(plans || []);
      this.activePlans.set(plans || []);
    } catch (error) {
      console.error('Failed to load plans:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to load subscription plans'
      });
    }
  }

  async loadSubscriptions(): Promise<void> {
    try {
      const subscriptions = await this.subscriptionService.getAllSubscriptions(1, 100).toPromise();
      this.subscriptions.set(subscriptions || []);
      this.expiredSubscriptions.set((subscriptions || []).filter(s => s.status === 'expired'));
    } catch (error) {
      console.error('Failed to load subscriptions:', error);
      // Show error but continue - user might not be authenticated
      this.messageService.add({
        severity: 'warn',
        summary: 'Warning',
        detail: 'Could not load subscriptions. Please check your authentication.'
      });
      this.subscriptions.set([]);
      this.expiredSubscriptions.set([]);
    }
  }

  async loadPlanStats(): Promise<void> {
    try {
      const stats = await this.subscriptionService.getPlanStats().toPromise();
      this.planStats.set(stats?.data || { total: 0, active: 0, inactive: 0 });
    } catch (error) {
      console.error('Failed to load plan stats:', error);
      // Calculate stats from loaded plans as fallback
      const plans = this.plans();
      this.planStats.set({
        total: plans.length,
        active: plans.filter(p => p.is_active).length,
        inactive: plans.filter(p => !p.is_active).length
      });
    }
  }

  async loadSubscriptionStats(): Promise<void> {
    try {
      const stats = await this.subscriptionService.getSubscriptionStats().toPromise();
      this.subscriptionStats.set(stats?.data || { total: 0, active: 0, expired: 0, cancelled: 0 });
    } catch (error) {
      console.error('Failed to load subscription stats:', error);
      // Calculate stats from loaded subscriptions as fallback
      const subscriptions = this.subscriptions();
      this.subscriptionStats.set({
        total: subscriptions.length,
        active: subscriptions.filter(s => s.status === 'active').length,
        expired: subscriptions.filter(s => s.status === 'expired').length,
        cancelled: subscriptions.filter(s => s.status === 'cancelled').length
      });
    }
  }

  // Plan management methods
  openPlanDialog(plan?: CompanySubscriptionPlan): void {
    this.selectedPlan.set(plan || null);
    if (plan) {
      this.planForm.patchValue(plan);
    } else {
      this.planForm.reset();
      this.planForm.patchValue({
        is_active: true,
        priority_order: 0,
        features: []
      });
    }
    this.showPlanDialog.set(true);
  }

  async savePlan(): Promise<void> {
    if (this.planForm.invalid) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please fill in all required fields'
      });
      return;
    }

    try {
      const formData = this.planForm.value;
      if (this.selectedPlan()) {
        await this.subscriptionService.updatePlan(this.selectedPlan()!.id, formData).toPromise();
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Subscription plan updated successfully'
        });
      } else {
        await this.subscriptionService.createPlan(formData).toPromise();
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Subscription plan created successfully'
        });
      }
      this.showPlanDialog.set(false);
      this.loadPlans();
      this.loadPlanStats();
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to save subscription plan'
      });
    }
  }

  async deletePlan(plan: CompanySubscriptionPlan): Promise<void> {
    this.confirmationService.confirm({
      message: `Are you sure you want to delete the "${plan.name}" plan?`,
      header: 'Confirm Delete',
      icon: 'pi pi-exclamation-triangle',
      accept: async () => {
        try {
          await this.subscriptionService.deletePlan(plan.id).toPromise();
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Subscription plan deleted successfully'
          });
          this.loadPlans();
          this.loadPlanStats();
        } catch (error) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to delete subscription plan'
          });
        }
      }
    });
  }

  async togglePlanStatus(plan: CompanySubscriptionPlan): Promise<void> {
    try {
      await this.subscriptionService.togglePlanStatus(plan.id).toPromise();
      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: `Plan ${plan.is_active ? 'deactivated' : 'activated'} successfully`
      });
      this.loadPlans();
      this.loadPlanStats();
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to toggle plan status'
      });
    }
  }

  // Subscription management methods
  openSubscriptionDialog(subscription?: CompanySubscription): void {
    this.selectedSubscription.set(subscription || null);
    if (subscription) {
      this.subscriptionForm.patchValue(subscription);
    } else {
      this.subscriptionForm.reset();
      this.subscriptionForm.patchValue({
        status: 'active',
        starts_at: new Date().toISOString().split('T')[0],
        expires_at: new Date(Date.now() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0]
      });
    }
    this.showSubscriptionDialog.set(true);
  }

  async saveSubscription(): Promise<void> {
    if (this.subscriptionForm.invalid) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please fill in all required fields'
      });
      return;
    }

    try {
      const formData = this.subscriptionForm.value;
      if (this.selectedSubscription()) {
        await this.subscriptionService.updateSubscription(this.selectedSubscription()!.id, formData).toPromise();
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Subscription updated successfully'
        });
      } else {
        await this.subscriptionService.createSubscription(formData).toPromise();
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Subscription created successfully'
        });
      }
      this.showSubscriptionDialog.set(false);
      this.loadSubscriptions();
      this.loadSubscriptionStats();
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to save subscription'
      });
    }
  }

  async cancelSubscription(subscription: CompanySubscription): Promise<void> {
    this.confirmationService.confirm({
      message: `Are you sure you want to cancel this subscription?`,
      header: 'Confirm Cancellation',
      icon: 'pi pi-exclamation-triangle',
      accept: async () => {
        try {
          await this.subscriptionService.cancelSubscription(subscription.id).toPromise();
          this.messageService.add({
            severity: 'success',
            summary: 'Success',
            detail: 'Subscription cancelled successfully'
          });
          this.loadSubscriptions();
          this.loadSubscriptionStats();
        } catch (error) {
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to cancel subscription'
          });
        }
      }
    });
  }

  async renewSubscription(subscription: CompanySubscription): Promise<void> {
    try {
      await this.subscriptionService.renewSubscription(subscription.id).toPromise();
      this.messageService.add({
        severity: 'success',
        summary: 'Success',
        detail: 'Subscription renewed successfully'
      });
      this.loadSubscriptions();
      this.loadSubscriptionStats();
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to renew subscription'
      });
    }
  }

  // Dialog methods
  openPlanStatsDialog(): void {
    this.showPlanStatsDialog.set(true);
  }

  openSubscriptionStatsDialog(): void {
    this.showSubscriptionStatsDialog.set(true);
  }

  // Utility methods
  getStatusSeverity(status: string): 'success' | 'info' | 'warning' | 'danger' | 'secondary' | 'contrast' {
    switch (status) {
      case 'active': return 'success';
      case 'expired': return 'warning';
      case 'cancelled': return 'danger';
      default: return 'info';
    }
  }

  getPlanColor(plan: CompanySubscriptionPlan): string {
    return plan.plan_color || 'gray';
  }

  getFullName(): string {
    const user = this.authService.currentUser();
    return user ? user.name : 'Admin';
  }

  getActivePlanPercentage(): number {
    const stats = this.planStats();
    return stats.total > 0 ? Math.round((stats.active / stats.total) * 100) : 0;
  }

  getActiveSubscriptionPercentage(): number {
    const stats = this.subscriptionStats();
    return stats.total > 0 ? Math.round((stats.active / stats.total) * 100) : 0;
  }
}
