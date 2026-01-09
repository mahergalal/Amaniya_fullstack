import { Component, inject, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { LanguageService } from '../../core/services/language.service';
import { AuthService } from '../../core/services/auth.service';
import { HeaderComponent } from '../../shared/components/header/header.component';
import { CompanyHeaderComponent } from '../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../shared/components/footer/footer.component';

@Component({
  selector: 'app-cookies',
  standalone: true,
  imports: [
    CommonModule,
    TranslateModule,
    HeaderComponent,
    CompanyHeaderComponent,
    FooterComponent
  ],
  templateUrl: './cookies.component.html',
  styleUrl: './cookies.component.scss'
})
export class CookiesComponent {
  translateService = inject(TranslateService);
  languageService = inject(LanguageService);
  authService = inject(AuthService);

  currentDate = computed(() => {
    const lang = this.languageService.currentLanguage();
    return new Date().toLocaleDateString(lang === 'ar' ? 'ar-SA' : 'en-US', { 
      year: 'numeric', 
      month: 'long', 
      day: 'numeric' 
    });
  });
}

