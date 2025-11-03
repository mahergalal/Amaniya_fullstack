import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { CompanyHeaderComponent } from '../../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

interface PricingPlan {
  id: string;
  name: string;
  duration: string;
  cvAccess: string;
  messages: string;
  price: number;
  popular?: boolean;
  badge?: string;
  features?: string[];
}

@Component({
  selector: 'app-company-products',
  standalone: true,
  imports: [CommonModule, RouterModule, CompanyHeaderComponent, FooterComponent],
  templateUrl: './products.component.html',
  styleUrl: './products.component.scss'
})
export class CompanyProductsComponent {
  pricingPlans: PricingPlan[] = [
    {
      id: 'start-3',
      name: 'Start-3',
      duration: '3 days',
      cvAccess: '120',
      messages: '300',
      price: 250,
      features: ['3 days CV access', '120 CV views', '300 candidate messages']
    },
    {
      id: 'start-7',
      name: 'Start-7',
      duration: '7 days',
      cvAccess: '300',
      messages: '900',
      price: 390,
      features: ['7 days CV access', '300 CV views', '900 candidate messages']
    },
    {
      id: 'start-14',
      name: 'Start-14',
      duration: '14 days',
      cvAccess: '700',
      messages: '2,100',
      price: 690,
      popular: true,
      badge: 'Most Popular',
      features: ['14 days CV access', '700 CV views', '2,100 candidate messages']
    },
    {
      id: 'monthly-s',
      name: 'Monthly-S',
      duration: '1 month',
      cvAccess: '600',
      messages: '—',
      price: 450,
      features: ['1 month CV access', '600 CV views', 'Unlimited candidate messages']
    },
    {
      id: 'monthly-m',
      name: 'Monthly-M',
      duration: '1 month',
      cvAccess: '1,500',
      messages: '—',
      price: 900,
      popular: true,
      badge: 'Best Value',
      features: ['1 month CV access', '1,500 CV views', 'Unlimited candidate messages']
    },
    {
      id: 'monthly-p',
      name: 'Monthly-P',
      duration: '1 month',
      cvAccess: '4,000',
      messages: '—',
      price: 1950,
      badge: 'Premium',
      features: ['1 month CV access', '4,000 CV views', 'Unlimited candidate messages', 'Priority support']
    }
  ];

  growthPlanItems = [
    {
      icon: 'pi pi-target',
      title: 'Target CV Collection',
      description: '1,700–2,500 completed CVs in first 90 days'
    },
    {
      icon: 'pi pi-percentage',
      title: 'Launch Offer',
      description: '50% discount for first 2 months'
    },
    {
      icon: 'pi pi-upload',
      title: 'Free CV Upload',
      description: 'Free CV upload for the first 1,000 users'
    },
    {
      icon: 'pi pi-users',
      title: 'Partnerships',
      description: 'Universities and training centers'
    },
    {
      icon: 'pi pi-gift',
      title: 'Referral System',
      description: 'Invite a friend = free upgrade'
    }
  ];

  recommendations = [
    {
      icon: 'pi pi-chart-line',
      title: 'Strong Balance',
      description: 'Perfect balance between market attraction and operational sustainability'
    },
    {
      icon: 'pi pi-arrow-up',
      title: 'Growth Strategy',
      description: 'Price increase by 20% once platform reaches 10,000 CVs and 50 paying clients'
    },
    {
      icon: 'pi pi-check-circle',
      title: 'Market Ready',
      description: 'Strategic readiness for Amaniya Workers\' market entry and early-stage scaling'
    }
  ];

  selectPlan(plan: PricingPlan): void {
    // Navigate to subscription page or handle plan selection
    // This can be customized based on your needs
    console.log('Selected plan:', plan);
  }

  scrollToPricing(): void {
    const element = document.getElementById('pricing-section');
    if (element) {
      element.scrollIntoView({ 
        behavior: 'smooth', 
        block: 'start' 
      });
    }
  }
}
