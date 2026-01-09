import { Component, inject, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { LanguageService } from '../../core/services/language.service';
import { HeaderComponent } from '../../shared/components/header/header.component';
import { FooterComponent } from '../../shared/components/footer/footer.component';

@Component({
  selector: 'app-subscription-policy',
  standalone: true,
  imports: [
    CommonModule,
    TranslateModule,
    HeaderComponent,
    FooterComponent
  ],
  templateUrl: './subscription-policy.component.html',
  styleUrl: './subscription-policy.component.scss'
})
export class SubscriptionPolicyComponent {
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

