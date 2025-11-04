import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { AvatarModule } from 'primeng/avatar';
import { CompanyHeaderComponent } from '../../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

interface Testimonial {
  id: number;
  companyName: string;
  companyLogo?: string;
  industry: string;
  location: string;
  testimonial: string;
  authorName: string;
  authorPosition: string;
  rating: number;
  date: string;
}

@Component({
  selector: 'app-employers-speak',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    CardModule,
    ButtonModule,
    TagModule,
    AvatarModule,
    CompanyHeaderComponent,
    FooterComponent
  ],
  templateUrl: './employers-speak.component.html',
  styleUrl: './employers-speak.component.scss'
})
export class EmployersSpeakComponent {
  testimonials: Testimonial[] = [
    {
      id: 1,
      companyName: 'Duncan & Ross',
      industry: 'Engineering',
      location: 'Dubai, UAE',
      testimonial: 'Amaniya Workers has transformed our hiring process. We\'ve found exceptional talent in record time, and the quality of candidates is outstanding. The platform\'s intuitive interface makes recruitment effortless.',
      authorName: 'Sarah Al-Mansoori',
      authorPosition: 'HR Director',
      rating: 5,
      date: '2024-01-15'
    },
    {
      id: 2,
      companyName: 'Raqmiyat',
      industry: 'Technology',
      location: 'Abu Dhabi, UAE',
      testimonial: 'The CV search feature is a game-changer. We\'ve reduced our time-to-hire by 60% and found highly qualified professionals who perfectly match our requirements. Highly recommended!',
      authorName: 'Ahmed Khalifa',
      authorPosition: 'Talent Acquisition Manager',
      rating: 5,
      date: '2024-02-20'
    },
    {
      id: 3,
      companyName: 'Wipro',
      industry: 'IT Services',
      location: 'Dubai, UAE',
      testimonial: 'As a multinational company, we needed a platform that could handle our diverse hiring needs. Amaniya Workers delivers exactly that - comprehensive, reliable, and efficient.',
      authorName: 'Priya Sharma',
      authorPosition: 'Senior HR Manager',
      rating: 5,
      date: '2024-03-10'
    },
    {
      id: 4,
      companyName: 'Sundus',
      industry: 'Consulting',
      location: 'Sharjah, UAE',
      testimonial: 'The subscription plans are flexible and cost-effective. We\'ve seen a significant improvement in our candidate quality and hiring speed. The support team is always responsive and helpful.',
      authorName: 'Mohammed Hassan',
      authorPosition: 'HR Lead',
      rating: 5,
      date: '2024-03-25'
    },
    {
      id: 5,
      companyName: 'KBC',
      industry: 'Construction',
      location: 'Dubai, UAE',
      testimonial: 'We\'ve been using Amaniya Workers for over a year now, and it\'s become an essential part of our recruitment strategy. The platform continuously improves, and the results speak for themselves.',
      authorName: 'Fatima Al-Zahra',
      authorPosition: 'Recruitment Manager',
      rating: 5,
      date: '2024-04-05'
    },
    {
      id: 6,
      companyName: 'Archirodon',
      industry: 'Engineering',
      location: 'Abu Dhabi, UAE',
      testimonial: 'The employer branding features have helped us attract top talent. Our company profile showcases our culture perfectly, and candidates can see why we\'re a great place to work.',
      authorName: 'Omar Abdullah',
      authorPosition: 'Head of HR',
      rating: 5,
      date: '2024-04-18'
    },
    {
      id: 7,
      companyName: 'Maandag',
      industry: 'Manufacturing',
      location: 'Dubai, UAE',
      testimonial: 'The platform\'s search filters are incredibly powerful. We can find candidates with specific skills, experience levels, and qualifications in seconds. It\'s revolutionized our hiring.',
      authorName: 'Layla Mahmoud',
      authorPosition: 'Talent Sourcing Specialist',
      rating: 5,
      date: '2024-05-02'
    },
    {
      id: 8,
      companyName: 'Salam',
      industry: 'Healthcare',
      location: 'Dubai, UAE',
      testimonial: 'Amaniya Workers has been instrumental in scaling our team. The quality of candidates is consistently high, and the platform is user-friendly. We\'ve made some of our best hires through this platform.',
      authorName: 'Dr. Khalid Al-Rashid',
      authorPosition: 'HR Director',
      rating: 5,
      date: '2024-05-15'
    },
    {
      id: 9,
      companyName: 'MPH',
      industry: 'Healthcare',
      location: 'Abu Dhabi, UAE',
      testimonial: 'The messaging system makes communication with candidates seamless. We can quickly engage with potential hires and build relationships. The entire process is streamlined and efficient.',
      authorName: 'Noor Al-Mazrouei',
      authorPosition: 'Recruitment Coordinator',
      rating: 5,
      date: '2024-05-28'
    },
    {
      id: 10,
      companyName: 'Innovations',
      industry: 'Technology',
      location: 'Dubai, UAE',
      testimonial: 'As a growing startup, we needed cost-effective recruitment solutions. Amaniya Workers offers excellent value with flexible plans that scale with our needs. Highly satisfied!',
      authorName: 'Yasmin Al-Ahmad',
      authorPosition: 'Founder & CEO',
      rating: 5,
      date: '2024-06-10'
    }
  ];

  stats = [
    { number: '10,000+', label: 'Companies Trust Us' },
    { number: '95%', label: 'Satisfaction Rate' },
    { number: '60%', label: 'Faster Hiring' },
    { number: '6M+', label: 'Active Candidates' }
  ];

  getStars(rating: number): number[] {
    return Array(rating).fill(0);
  }

  formatDate(dateString: string): string {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
      year: 'numeric', 
      month: 'long', 
      day: 'numeric' 
    });
  }
}

