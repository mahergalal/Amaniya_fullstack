import { Component, input, output, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { InputTextModule } from 'primeng/inputtext';
import { ButtonModule } from 'primeng/button';
import { DropdownModule } from 'primeng/dropdown';

@Component({
  selector: 'app-job-search-banner',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    InputTextModule,
    ButtonModule,
    DropdownModule
  ],
  template: `
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white py-12">
      <div class="container mx-auto px-4">
        <div class="text-center mb-8">
          <h1 class="text-4xl font-bold mb-2">{{ title() }}</h1>
          <p class="text-blue-100 text-lg">{{ subtitle() }}</p>
        </div>
        
        <!-- Search Bar -->
        <div class="max-w-4xl mx-auto">
          <div class="flex gap-2">
            <input 
              type="text" 
              pInputText 
              [placeholder]="placeholder()"
              [(ngModel)]="searchQuery"
              class="flex-1 text-lg py-4 px-6 rounded-lg border-0"
              (keyup.enter)="onSearch()">
            
            @if (showLocationFilter()) {
              <p-dropdown 
                [options]="locationOptions()"
                placeholder="Location"
                styleClass="w-48"
                [(ngModel)]="selectedLocation">
              </p-dropdown>
            }
            
            <button 
              pButton 
              [label]="buttonText()" 
              icon="pi pi-search"
              class="bg-white text-blue-600 hover:bg-gray-100 px-8 py-4 text-lg font-semibold"
              (click)="onSearch()">
            </button>
          </div>
        </div>
      </div>
    </div>
  `,
  styles: [`
    :host {
      display: block;
    }
    
    .p-inputtext {
      font-size: 1.125rem;
      padding: 1rem 1.5rem;
      border-radius: 0.5rem;
      border: none;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      
      &:focus {
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
      }
    }
    
    .p-dropdown {
      .p-dropdown-label {
        padding: 1rem 1.5rem;
        font-size: 1.125rem;
      }
    }
  `]
})
export class JobSearchBannerComponent {
  // Inputs
  title = input<string>('Welcome Back!');
  subtitle = input<string>('Find your next career opportunity');
  placeholder = input<string>('Enter skills, designations or company names');
  buttonText = input<string>('Search Jobs');
  showLocationFilter = input<boolean>(false);
  locationOptions = input<string[]>([]);

  // Outputs
  search = output<{ query: string; location?: string }>();

  // Internal state
  searchQuery = signal<string>('');
  selectedLocation = signal<string>('');

  onSearch(): void {
    this.search.emit({
      query: this.searchQuery(),
      location: this.selectedLocation()
    });
  }
}
