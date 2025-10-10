import { Component, input, output } from '@angular/core';
import { CommonModule } from '@angular/common';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';

export interface CareerTip {
  id?: number;
  title: string;
  excerpt?: string;
  content?: string;
  image?: string;
  views: number;
  date: string;
  category?: string;
  author?: string;
  readTime?: number;
}

@Component({
  selector: 'app-career-tips',
  standalone: true,
  imports: [
    CommonModule,
    CardModule,
    ButtonModule
  ],
  template: `
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      @for (tip of tips(); track tip.id) {
        <div 
          class="border rounded-lg overflow-hidden hover:shadow-md transition-all duration-300 cursor-pointer group"
          (click)="onTipClick(tip)">
          <div class="h-32 bg-gradient-to-br from-blue-100 to-blue-200 flex items-center justify-center group-hover:from-blue-200 group-hover:to-blue-300 transition-colors">
            @if (tip.image) {
              <img 
                [src]="tip.image" 
                [alt]="tip.title"
                class="w-full h-full object-cover">
            } @else {
              <i class="pi pi-file text-4xl text-blue-600"></i>
            }
          </div>
          <div class="p-4">
            @if (tip.category) {
              <span class="inline-block px-2 py-1 text-xs font-semibold text-blue-600 bg-blue-100 rounded-full mb-2">
                {{ tip.category }}
              </span>
            }
            <h3 class="font-semibold text-sm mb-2 line-clamp-2 group-hover:text-blue-600 transition-colors">
              {{ tip.title }}
            </h3>
            @if (tip.excerpt) {
              <p class="text-xs text-gray-600 mb-3 line-clamp-2">{{ tip.excerpt }}</p>
            }
            <div class="flex justify-between items-center text-xs text-gray-500">
              <div class="flex items-center gap-3">
                <span class="flex items-center">
                  <i class="pi pi-eye mr-1"></i>
                  {{ tip.views | number }}
                </span>
                @if (tip.readTime) {
                  <span class="flex items-center">
                    <i class="pi pi-clock mr-1"></i>
                    {{ tip.readTime }} min read
                  </span>
                }
              </div>
              <span>{{ tip.date }}</span>
            </div>
          </div>
        </div>
      }
    </div>
  `,
  styles: [`
    :host {
      display: block;
    }
    
    .line-clamp-2 {
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    
    .group:hover {
      transform: translateY(-2px);
    }
  `]
})
export class CareerTipsComponent {
  tips = input.required<CareerTip[]>();

  onTipClick(tip: CareerTip): void {
    // This could emit an event or navigate to tip details
    console.log('Career tip clicked:', tip);
  }
}
