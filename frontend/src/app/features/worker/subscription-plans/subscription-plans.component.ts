import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { firstValueFrom } from 'rxjs';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { MessageService } from 'primeng/api';
import { SubscriptionService } from '../../../core/services/subscription.service';
import { SubscriptionPlan } from '../../../core/models/subscription.model';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

@Component({
  selector: 'app-subscription-plans',
  standalone: true,
  imports: [
    CommonModule,
    CardModule,
    ButtonModule,
    TagModule,
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './subscription-plans.component.html',
  styleUrl: './subscription-plans.component.scss',
  providers: [MessageService]
})
export class SubscriptionPlansComponent implements OnInit {
  private subscriptionService = inject(SubscriptionService);
  private messageService = inject(MessageService);

  // Signals
  isLoading = signal(false);
  plans = signal<SubscriptionPlan[]>([]);

  ngOnInit(): void {
    this.loadPlans();
  }

  async loadPlans(): Promise<void> {
    this.isLoading.set(true);
    try {
      const response = await firstValueFrom(this.subscriptionService.getActivePlans());
      if (response.success && response.data) {
        this.plans.set(response.data);
      }
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to load subscription plans'
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  selectPlan(plan: SubscriptionPlan): void {
    this.messageService.add({
      severity: 'info',
      summary: 'Plan Selected',
      detail: `You selected the ${plan.name} plan. Payment integration coming soon!`
    });
  }

  getPlanBadgeSeverity(priority: number): "success" | "info" | "warning" | "danger" | "secondary" | "contrast" | undefined {
    if (priority >= 100) return 'success';
    if (priority >= 50) return 'warning';
    return 'info';
  }

  getPlanBadgeValue(priority: number): string {
    if (priority >= 100) return 'Premium';
    if (priority >= 50) return 'Popular';
    return 'Standard';
  }
}
