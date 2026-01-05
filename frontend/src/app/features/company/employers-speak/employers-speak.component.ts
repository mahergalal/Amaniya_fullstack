import { Component, computed, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { AvatarModule } from 'primeng/avatar';
import { TranslateModule } from '@ngx-translate/core';
import { CompanyHeaderComponent } from '../../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { LanguageService } from '../../../core/services/language.service';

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
    TranslateModule,
    CompanyHeaderComponent,
    FooterComponent
  ],
  templateUrl: './employers-speak.component.html',
  styleUrl: './employers-speak.component.scss'
})
export class EmployersSpeakComponent {
  languageService = inject(LanguageService);

  // English testimonials
  private testimonialsEn: Testimonial[] = [
    {
      id: 1,
      companyName: 'NovaTech Solutions',
      industry: 'Technology',
      location: 'Dubai, UAE',
      testimonial: 'Our experience with Amaniya was very positive. The hiring process became smoother, faster, and more efficient, helping us connect with qualified candidates in a short time.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-01-15'
    },
    {
      id: 2,
      companyName: 'Axis Engineering',
      industry: 'Engineering',
      location: 'Dubai, UAE',
      testimonial: 'Amaniya made our recruitment process much easier. We were able to reach suitable candidates without delays and with excellent support throughout.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-02-20'
    },
    {
      id: 3,
      companyName: 'BrightMark Agency',
      industry: 'Marketing',
      location: 'Dubai, UAE',
      testimonial: 'Using Amaniya helped us save time and improve the quality of candidates. The overall experience was smooth and well organized.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-03-10'
    },
    {
      id: 4,
      companyName: 'BuildCore Contracting',
      industry: 'Construction',
      location: 'Dubai, UAE',
      testimonial: 'Through Amaniya, we found the right talent faster than expected. The process was clear, simple, and effective for our hiring needs.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-03-25'
    },
    {
      id: 5,
      companyName: 'PeopleFirst HR',
      industry: 'Human Resources',
      location: 'Dubai, UAE',
      testimonial: 'Amaniya proved to be a reliable recruitment partner. It supported our HR team and improved our recruitment workflow significantly.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-04-05'
    },
    {
      id: 6,
      companyName: 'Insight Consulting',
      industry: 'Consulting',
      location: 'Dubai, UAE',
      testimonial: 'Our experience with Amaniya exceeded expectations. High-quality candidates and a smooth hiring journey from start to finish.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-04-18'
    }
  ];

  // Arabic testimonials
  private testimonialsAr: Testimonial[] = [
    {
      id: 1,
      companyName: 'NovaTech Solutions',
      industry: 'التكنولوجيا',
      location: 'دبي، الإمارات',
      testimonial: 'كانت تجربتنا مع أمانيا إيجابية للغاية. أصبحت عملية التوظيف أكثر سلاسة وسرعة وكفاءة، وساعدتنا في الوصول إلى مرشحين مؤهلين خلال وقت قصير.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-01-15'
    },
    {
      id: 2,
      companyName: 'Axis Engineering',
      industry: 'الهندسة',
      location: 'دبي، الإمارات',
      testimonial: 'جعلت أمانيا عملية التوظيف لدينا أسهل بكثير. تمكّنا من الوصول إلى المرشحين المناسبين دون تأخير، مع دعم ممتاز طوال العملية.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-02-20'
    },
    {
      id: 3,
      companyName: 'BrightMark Agency',
      industry: 'التسويق',
      location: 'دبي، الإمارات',
      testimonial: 'استخدام أمانيا ساعدنا على توفير الوقت وتحسين جودة المرشحين. كانت التجربة العامة سلسة ومنظمة بشكل جيد.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-03-10'
    },
    {
      id: 4,
      companyName: 'BuildCore Contracting',
      industry: 'البناء',
      location: 'دبي، الإمارات',
      testimonial: 'من خلال أمانيا، وجدنا الكفاءات المناسبة بشكل أسرع مما توقعنا. كانت العملية واضحة وبسيطة وفعّالة لاحتياجات التوظيف لدينا.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-03-25'
    },
    {
      id: 5,
      companyName: 'PeopleFirst HR',
      industry: 'الموارد البشرية',
      location: 'دبي، الإمارات',
      testimonial: 'أثبتت أمانيا أنها شريك توظيف موثوق. دعمت فريق الموارد البشرية لدينا وساهمت بشكل كبير في تحسين سير عمل التوظيف.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-04-05'
    },
    {
      id: 6,
      companyName: 'Insight Consulting',
      industry: 'الاستشارات',
      location: 'دبي، الإمارات',
      testimonial: 'تجاوزت تجربتنا مع أمانيا توقعاتنا. مرشحون عاليّو الجودة ورحلة توظيف سلسة من البداية إلى النهاية.',
      authorName: '',
      authorPosition: '',
      rating: 5,
      date: '2024-04-18'
    }
  ];

  // Computed property that returns testimonials based on current language
  testimonials = computed(() => {
    const currentLang = this.languageService.currentLanguage();
    return currentLang === 'ar' ? this.testimonialsAr : this.testimonialsEn;
  });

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

