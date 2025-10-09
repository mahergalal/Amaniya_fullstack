import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';

@Component({
  selector: 'app-footer',
  standalone: true,
  imports: [CommonModule, RouterModule],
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
    { label: 'About Us', route: '/about' },
    { label: 'Contact', route: '/contact' },
    { label: 'Terms of Service', route: '/terms' },
    { label: 'Privacy Policy', route: '/privacy' }
  ];

  jobSeekerLinks = [
    { label: 'Browse Jobs', route: '/jobs' },
    { label: 'Career Advice', route: '/career-advice' },
    { label: 'Resume Tips', route: '/resume-tips' },
    { label: 'Interview Preparation', route: '/interview-prep' }
  ];

  employerLinks = [
    { label: 'Post a Job', route: '/company/jobs/create' },
    { label: 'Browse Candidates', route: '/candidates' },
    { label: 'Pricing', route: '/pricing' },
    { label: 'Employer Resources', route: '/employer-resources' }
  ];
}

