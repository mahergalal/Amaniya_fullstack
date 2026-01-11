import { Component, inject, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { LanguageService } from '../../../core/services/language.service';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

@Component({
  selector: 'app-interview-guide',
  standalone: true,
  imports: [
    CommonModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './interview-guide.component.html',
  styleUrl: './interview-guide.component.scss'
})
export class InterviewGuideComponent {
  translateService = inject(TranslateService);
  languageService = inject(LanguageService);

  currentDate = computed(() => {
    const lang = this.languageService.currentLanguage();
    return new Date().toLocaleDateString(lang === 'ar' ? 'ar-SA' : 'en-US', { 
      year: 'numeric', 
      month: 'long', 
      day: 'numeric' 
    });
  });
}
