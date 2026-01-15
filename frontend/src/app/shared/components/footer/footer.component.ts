import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { TranslateModule } from '@ngx-translate/core';

@Component({
  selector: 'app-footer',
  standalone: true,
  imports: [CommonModule, RouterModule, TranslateModule],
  templateUrl: './footer.component.html',
  styleUrl: './footer.component.scss',
})
export class FooterComponent {
  currentYear = new Date().getFullYear();

  socialLinks = [
    {
      icon: 'pi-facebook',
      url: 'https://www.facebook.com/people/Amaniya-Jobs/pfbid027SsSi7FAv8JGGrtyGLxVV2EJ5VEAyNVLce2yQv2hRXVLrGT7nQkLgqKaQ7evSn9Dl/?sfnsn=wa&mibextid=RUbZ1f',
      label: 'Facebook',
    },
    //{ icon: 'pi-twitter', url: 'https://twitter.com', label: 'Twitter' },
    {
      icon: 'pi-instagram',
      url: 'https://www.instagram.com/amaniyjobs?igsh=MWQ3cmhnMjhuM3o3',
      label: 'Instagram',
    },
  ];

  quickLinks = [
    { labelKey: 'footer.about_us', route: '/about' },
    { labelKey: 'footer.contact', route: '/contact' },
    { labelKey: 'footer.terms_of_service', route: '/terms' },
    { labelKey: 'footer.privacy_policy', route: '/privacy' },
  ];

  jobSeekerLinks = [
    { labelKey: 'footer.browse_jobs', route: '/jobs' },
    { labelKey: 'footer.create_profile', route: '/profile' },
  ];

  employerLinks = [
    { labelKey: 'footer.post_job', route: '/company/jobs' },

    { labelKey: 'footer.pricing_plans', route: '/company/products' },
  ];
}
