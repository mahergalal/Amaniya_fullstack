import { Component, input } from '@angular/core';
import { CommonModule } from '@angular/common';
import { CardModule } from 'primeng/card';

export interface Company {
  id?: number;
  name: string;
  logo?: string;
  industry?: string;
  location?: string;
  website?: string;
}

@Component({
  selector: 'app-company-grid',
  standalone: true,
  imports: [
    CommonModule,
    CardModule
  ],
  template: `
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-6">
      @for (company of companies(); track company.name) {
        <div 
          class="text-center p-4 border rounded-lg hover:shadow-md transition-all duration-300 cursor-pointer group"
          (click)="onCompanyClick(company)">
          <div class="w-16 h-16 bg-gray-200 rounded-lg mx-auto mb-3 flex items-center justify-center group-hover:bg-gray-300 transition-colors">
            @if (company.logo) {
              <img 
                [src]="company.logo" 
                [alt]="company.name"
                class="w-12 h-12 object-contain">
            } @else {
              <span class="text-xs font-semibold text-gray-600">
                {{ getCompanyInitials(company.name) }}
              </span>
            }
          </div>
          <p class="text-sm font-medium text-gray-900 group-hover:text-blue-600 transition-colors">
            {{ company.name }}
          </p>
          @if (company.industry) {
            <p class="text-xs text-gray-500 mt-1">{{ company.industry }}</p>
          }
        </div>
      }
    </div>
  `,
  styles: [`
    :host {
      display: block;
    }
    
    .group:hover {
      transform: translateY(-2px);
    }
  `]
})
export class CompanyGridComponent {
  companies = input.required<Company[]>();

  getCompanyInitials(name: string): string {
    return name
      .split(' ')
      .map(word => word.charAt(0))
      .join('')
      .substring(0, 2)
      .toUpperCase();
  }

  onCompanyClick(company: Company): void {
    // This could emit an event or navigate to company details
    console.log('Company clicked:', company);
  }
}
