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
      companyName: 'Al Khaleej Contracting',
      industry: 'Construction',
      location: 'Dubai, UAE',
      testimonial: 'Amaniya Jobs enabled us to access a wide range of worker and technician profiles in a very short time. The advanced search and filtering tools helped us identify suitable candidates efficiently and reduced our internal effort. We highly recommend using the platform.',
      authorName: 'Khalid Al Ansari',
      authorPosition: 'HR Manager',
      rating: 5,
      date: '2024-01-15'
    },
    {
      id: 2,
      companyName: 'Smart Solutions',
      industry: 'Technology',
      location: 'Abu Dhabi, UAE',
      testimonial: 'We used the platform to reach profiles of programmers and IT specialists that matched our requirements. The quality of CVs and the accuracy of the filtering tools were excellent and significantly improved our search process. It was truly a great experience.',
      authorName: 'Reem Al Hosani',
      authorPosition: 'Talent Acquisition Manager',
      rating: 5,
      date: '2024-02-20'
    },
    {
      id: 3,
      companyName: 'Al Shifa Hospital',
      industry: 'Healthcare',
      location: 'Sharjah, UAE',
      testimonial: 'Through Amaniya Jobs, we were able to view and contact highly qualified medical and nursing profiles. The platform is clear, easy to use, and the support team is very responsive. We thank the team for their professionalism.',
      authorName: 'Dr. Sami Al Qahtani',
      authorPosition: 'Medical HR Representative',
      rating: 5,
      date: '2024-03-10'
    },
    {
      id: 4,
      companyName: 'Fast Logistics Transport',
      industry: 'Logistics',
      location: 'Dubai, UAE',
      testimonial: 'Previously, we faced difficulties finding suitable drivers\' profiles, but through Amaniya Jobs the search and communication process became faster and more organized. The CVs available on the platform closely matched our needs. A truly reliable platform.',
      authorName: 'Mohamed Al Hajeri',
      authorPosition: 'Operations Manager',
      rating: 5,
      date: '2024-03-25'
    },
    {
      id: 5,
      companyName: 'Future Vision Trading',
      industry: 'Trading',
      location: 'UAE',
      testimonial: 'The platform is very suitable for small businesses like ours. We were able to reach candidates directly and manage communication ourselves without dealing with a recruitment agency. The subscription plans are reasonable, and the support is excellent. We are grateful for your services.',
      authorName: 'Ali Youssef',
      authorPosition: 'Business Owner',
      rating: 5,
      date: '2024-04-05'
    }
  ];

  // Arabic testimonials
  private testimonialsAr: Testimonial[] = [
    {
      id: 1,
      companyName: 'الخليج للمقاولات',
      industry: 'مقاولات',
      location: 'دبي، الإمارات',
      testimonial: 'مكّنتنا منصة Amaniya Workers من الوصول إلى مجموعة واسعة من ملفات العمال والفنيين خلال فترة قصيرة جدًا. ساعدتنا أدوات البحث المتقدمة وتقنيات الفلترة في تحديد المرشحين المناسبين بكفاءة، وقلّلت من الجهد الداخلي المبذول. نوصي بشدة باستخدام المنصة.',
      authorName: 'خالد الأنصاري',
      authorPosition: 'مدير الموارد البشرية',
      rating: 5,
      date: '2024-01-15'
    },
    {
      id: 2,
      companyName: 'سمارت سوليوشنز',
      industry: 'تقنية',
      location: 'أبوظبي، الإمارات',
      testimonial: 'استخدمنا المنصة للوصول إلى ملفات المبرمجين وأخصائيي تقنية المعلومات الذين تطابقوا مع متطلباتنا. كانت جودة السير الذاتية ودقة أدوات الفلترة ممتازة وساهمت بشكل كبير في تحسين عملية البحث لدينا. لقد كانت تجربة رائعة بالفعل.',
      authorName: 'ريم الحوسني',
      authorPosition: 'مديرة استقطاب المواهب',
      rating: 5,
      date: '2024-02-20'
    },
    {
      id: 3,
      companyName: 'مستشفى الشفاء',
      industry: 'صحة',
      location: 'الشارقة، الإمارات',
      testimonial: 'من خلال Amaniya Workers تمكّنا من الاطلاع على ملفات طبية وتمريضية عالية الكفاءة والتواصل معها. المنصة واضحة وسهلة الاستخدام، وفريق الدعم متعاون وسريع الاستجابة. نشكر الفريق على احترافيته.',
      authorName: 'الدكتور سامي القحطاني',
      authorPosition: 'ممثل الموارد البشرية الطبية',
      rating: 5,
      date: '2024-03-10'
    },
    {
      id: 4,
      companyName: 'فاست لوجستكس ترانسبورت',
      industry: 'لوجستية',
      location: 'دبي، الإمارات',
      testimonial: 'كنا سابقًا نواجه صعوبات في العثور على ملفات السائقين المناسبين، ولكن من خلال Amaniya Workers أصبحت عملية البحث والتواصل أسرع وأكثر تنظيمًا. السير الذاتية المتوفرة في المنصة كانت قريبة جدًا من احتياجاتنا. منصة جديرة بالثقة فعلًا.',
      authorName: 'محمد الهاجري',
      authorPosition: 'مدير العمليات',
      rating: 5,
      date: '2024-03-25'
    },
    {
      id: 5,
      companyName: 'فيجن المستقبل للتجارة',
      industry: 'تجارة',
      location: 'الإمارات',
      testimonial: 'المنصة مناسبة جدًا للشركات الصغيرة مثل شركتنا. استطعنا الوصول مباشرة إلى المرشحين وإدارة التواصل بأنفسنا دون الحاجة إلى التعامل مع مكتب توظيف. خطط الاشتراك مناسبة، والدعم ممتاز. نحن ممتنون لخدماتكم.',
      authorName: 'علي يوسف',
      authorPosition: 'مالك العمل',
      rating: 5,
      date: '2024-04-05'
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

