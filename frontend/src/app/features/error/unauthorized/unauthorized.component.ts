import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { ButtonModule } from 'primeng/button';

@Component({
  selector: 'app-unauthorized',
  standalone: true,
  imports: [CommonModule, RouterModule, ButtonModule],
  template: `
    <div class="min-h-screen flex items-center justify-center bg-gray-50">
      <div class="text-center">
        <i class="pi pi-lock text-9xl text-gray-300"></i>
        <h2 class="text-3xl font-bold text-gray-900 mt-4 mb-2">Access Denied</h2>
        <p class="text-gray-600 mb-8">You don't have permission to access this page.</p>
        <button pButton label="Go Home" icon="pi pi-home" routerLink="/"></button>
      </div>
    </div>
  `
})
export class UnauthorizedComponent {}

