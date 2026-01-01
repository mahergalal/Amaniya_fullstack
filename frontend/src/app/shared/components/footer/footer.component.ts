import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { TranslateModule } from '@ngx-translate/core';

@Component({
  selector: 'app-footer',
  standalone: true,
  imports: [CommonModule, RouterModule, TranslateModule],
  templateUrl: './footer.component.html',
  styleUrl: './footer.component.scss'
})
export class FooterComponent {
  currentYear = new Date().getFullYear();

  socialLinks = [
    { icon: 'pi-facebook', url: 'https://facebook.com', label: 'Facebook' },
    { icon: 'pi-twitter', url: 'https://twitter.com', label: 'Twitter' },
    { icon: 'pi-linkedin', url: 'https://linkedin.com', label: 'LinkedIn' },
    { icon: 'pi-instagram', url: 'https://instagram.com', label: 'Instagram' }
  ];

  quickLinks = [
    { labelKey: 'footer.about_us', route: '/about' },
    { labelKey: 'footer.contact', route: '/contact' },
    { labelKey: 'footer.terms_of_service', route: '/terms' },
    { labelKey: 'footer.privacy_policy', route: '/privacy' }
  ];

  jobSeekerLinks = [
    { labelKey: 'footer.browse_jobs', route: '/jobs' },
    { labelKey: 'footer.create_profile', route: '/profile' },
    { labelKey: 'footer.saved_jobs', route: '/saved-jobs' },
    { labelKey: 'footer.job_alerts', route: '/job-alerts' }
  ];

  employerLinks = [
    { labelKey: 'footer.post_job', route: '/company/jobs' },
    { labelKey: 'footer.search_candidates', route: '/candidates' },
    { labelKey: 'footer.pricing_plans', route: '/pricing' },
    { labelKey: 'footer.employer_resources', route: '/employer-resources' }
  ];
}

