import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { CompanyHeaderComponent } from '../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../shared/components/footer/footer.component';

@Component({
  selector: 'app-about',
  standalone: true,
  imports: [CommonModule, CompanyHeaderComponent, FooterComponent],
  templateUrl: './about.component.html',
  styleUrl: './about.component.scss'
})
export class AboutComponent {
  whyUniqueFeatures = [
    'Simple, friendly, and fast',
    'Clear pricing and flexible plans',
    'Visibility options that help people get noticed',
    'Support when companies need it',
    'Practical without unnecessary complexity',
    'Focus on real hiring, not just advertising'
  ];

  employerBenefits = [
    { icon: 'pi-clock', text: 'Post jobs easily in minutes' },
    { icon: 'pi-users', text: 'Get candidates faster' },
    { icon: 'pi-star', text: 'Promoted listings for higher reach' },
    { icon: 'pi-file', text: 'Access to CVs with monthly plans' },
    { icon: 'pi-phone', text: 'Real support when needed' },
    { icon: 'pi-dollar', text: 'Affordable for small and large companies' }
  ];

  jobSeekerBenefits = [
    { icon: 'pi-check-circle', text: 'Free profile and job applications' },
    { icon: 'pi-star-fill', text: 'Featured profile to appear at the top' },
    { icon: 'pi-eye', text: 'More visibility to employers' },
    { icon: 'pi-send', text: 'Direct contact through the platform' },
    { icon: 'pi-trophy', text: 'Higher chance of being selected' }
  ];
}

