import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { ButtonModule } from 'primeng/button';

@Component({
  selector: 'app-company-jobs',
  standalone: true,
  imports: [CommonModule, RouterModule, HeaderComponent, FooterComponent, ButtonModule],
  template: `
    <app-header></app-header>
    <main class="min-h-screen bg-gray-50">
      <div class="container mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-6">
          <h1 class="text-3xl font-bold">My Jobs</h1>
          <button pButton label="Post New Job" icon="pi pi-plus" routerLink="create"></button>
        </div>
        <p>Manage your job postings here.</p>
      </div>
    </main>
    <app-footer></app-footer>
  `
})
export class CompanyJobsComponent {}

