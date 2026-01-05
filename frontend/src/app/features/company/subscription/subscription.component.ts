import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { ProgressBarModule } from 'primeng/progressbar';
import { CompanySubscriptionService } from '../../../core/services/company-subscription.service';
import { AuthService } from '../../../core/services/auth.service';
import { SubscriptionUpgradePromptComponent } from '../../../shared/components/subscription-upgrade-prompt/subscription-upgrade-prompt.component';
import { CompanySubscriptionPlan, CompanyUsageStats } from '../../../core/models/company-subscription.model';

@Component({
  selector: 'app-subscription',
  standalone: true,
  imports: [
    CommonModule,
    CardModule,
    ButtonModule,
    TagModule,
    ProgressBarModule,
    SubscriptionUpgradePromptComponent
  ],
  templateUrl: './subscription.component.html',
  styleUrl: './subscription.component.scss'
})
export class SubscriptionComponent implements OnInit {
  private subscriptionService = inject(CompanySubscriptionService);
  private authService = inject(AuthService);

  // Signals
  isLoading = signal(false);
  plans = signal<CompanySubscriptionPlan[]>([]);
  usageStats = signal<CompanyUsageStats | null>(null);
  selectedPlan = signal<CompanySubscriptionPlan | null>(null);

  ngOnInit(): void {
    this.loadData();
  }

  async loadData(): Promise<void> {
    this.isLoading.set(true);
    try {
      const [plans, usageStats] = await Promise.all([
        this.subscriptionService.getActivePlans().toPromise(),
        this.getUsageStats()
      ]);
      
      this.plans.set(plans || []);
      this.usageStats.set(usageStats);
      
      // Set the highest priority plan as default selection
      if (plans && plans.length > 0) {
        const highestPriorityPlan = plans.reduce((prev, current) => 
          (prev.priority_order > current.priority_order) ? prev : current
        );
        this.selectedPlan.set(highestPriorityPlan);
      }
    } catch (error) {
    //  console.error('Failed to load subscription data:', error);
    } finally {
      this.isLoading.set(false);
    }
  }

  private async getUsageStats(): Promise<CompanyUsageStats | null> {
    const user = this.authService.currentUser();
    if (!user?.company?.id) {
      return null;
    }

    try {
      const response = await this.subscriptionService.getCompanyUsageStats(user.company.id).toPromise();
      return response?.data || null;
    } catch (error) {
     // console.error('Failed to load usage stats:', error);
      return null;
    }
  }

  selectPlan(plan: CompanySubscriptionPlan): void {
    this.selectedPlan.set(plan);
  }

  getPlanColor(plan: CompanySubscriptionPlan): string {
    return plan.plan_color || '#6b7280';
  }

  getUsagePercentage(current: number, limit: number): number {
    if (limit === 0) return 0;
    return Math.min((current / limit) * 100, 100);
  }

  getUsageSeverity(current: number, limit: number): 'success' | 'info' | 'warning' | 'danger' {
    const percentage = this.getUsagePercentage(current, limit);
    if (percentage >= 90) return 'danger';
    if (percentage >= 75) return 'warning';
    if (percentage >= 50) return 'info';
    return 'success';
  }

  isCurrentPlan(plan: CompanySubscriptionPlan): boolean {
    const stats = this.usageStats();
    return stats?.plan_slug === plan.slug;
  }

  canUpgrade(plan: CompanySubscriptionPlan): boolean {
    const stats = this.usageStats();
    if (!stats) return true;
    
    // Can upgrade if it's a different plan with higher priority
    return stats.plan_slug !== plan.slug && plan.priority_order > 0;
  }
}
