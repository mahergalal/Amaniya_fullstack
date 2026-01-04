import { Component, Input, Output, EventEmitter, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { Router } from '@angular/router';
import { LanguageService } from '../../../core/services/language.service';

@Component({
  selector: 'app-subscription-upgrade-prompt',
  standalone: true,
  imports: [
    CommonModule,
    CardModule,
    ButtonModule,
    TagModule
  ],
  templateUrl: './subscription-upgrade-prompt.component.html',
  styleUrl: './subscription-upgrade-prompt.component.scss'
})
export class SubscriptionUpgradePromptComponent {
  @Input() feature: string = 'this feature';
  @Input() currentPlan: string = 'Free';
  @Input() showClose: boolean = true;
  @Output() close = new EventEmitter<void>();

  private router = inject(Router);
  private languageService = inject(LanguageService);

  onUpgradeClick(): void {
    const route = this.languageService.getRouteWithLanguage('/company/products');
    this.router.navigateByUrl(route);
  }

  onCloseClick(): void {
    this.close.emit();
  }
}
