import { Component, inject, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { LanguageService } from '../../core/services/language.service';
import { CompanyHeaderComponent } from '../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../shared/components/footer/footer.component';

@Component({
  selector: 'app-about',
  standalone: true,
  imports: [CommonModule, RouterModule, TranslateModule, CompanyHeaderComponent, FooterComponent],
  templateUrl: './about.component.html',
  styleUrl: './about.component.scss',
})
export class AboutComponent {
  translateService = inject(TranslateService);
  languageService = inject(LanguageService);

  // Reactive to language changes
  whyUniqueFeatures = computed(() => {
    // Access currentLanguage to trigger recomputation on language change
    this.languageService.currentLanguage();

    return [
      this.translateService.instant('about.why_unique_features.simple'),
      this.translateService.instant('about.why_unique_features.pricing'),
      this.translateService.instant('about.why_unique_features.visibility'),
      this.translateService.instant('about.why_unique_features.support'),
      this.translateService.instant('about.why_unique_features.practical'),
      this.translateService.instant('about.why_unique_features.focus'),
    ];
  });

  employerBenefits = computed(() => {
    // Access currentLanguage to trigger recomputation on language change
    this.languageService.currentLanguage();

    return [
      {
        icon: 'pi-clock',
        text: this.translateService.instant('about.employer_benefits.post_jobs'),
      },
      {
        icon: 'pi-users',
        text: this.translateService.instant('about.employer_benefits.get_candidates'),
      },
      {
        icon: 'pi-star',
        text: this.translateService.instant('about.employer_benefits.promoted_listings'),
      },
      {
        icon: 'pi-file',
        text: this.translateService.instant('about.employer_benefits.access_cvs'),
      },
      {
        icon: 'pi-phone',
        text: this.translateService.instant('about.employer_benefits.real_support'),
      },
      {
        icon: 'pi-dollar',
        text: this.translateService.instant('about.employer_benefits.affordable'),
      },
    ];
  });

  jobSeekerBenefits = computed(() => {
    // Access currentLanguage to trigger recomputation on language change
    this.languageService.currentLanguage();

    return [
      {
        icon: 'pi-check-circle',
        text: this.translateService.instant('about.jobseeker_benefits.free_profile'),
      },
      {
        icon: 'pi-star-fill',
        text: this.translateService.instant('about.jobseeker_benefits.featured_profile'),
      },
      {
        icon: 'pi-eye',
        text: this.translateService.instant('about.jobseeker_benefits.more_visibility'),
      },
      {
        icon: 'pi-send',
        text: this.translateService.instant('about.jobseeker_benefits.direct_contact'),
      },
      {
        icon: 'pi-trophy',
        text: this.translateService.instant('about.jobseeker_benefits.higher_chance'),
      },
    ];
  });
}
