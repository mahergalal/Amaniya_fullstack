import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ButtonModule } from 'primeng/button';
import { CompanyHeaderComponent } from '../../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

@Component({
  selector: 'app-employer-home',
  standalone: true,
  imports: [CommonModule, RouterModule, ReactiveFormsModule, InputTextModule, DropdownModule, ButtonModule, CompanyHeaderComponent, FooterComponent],
  templateUrl: './employer-home.component.html',
  styleUrl: './employer-home.component.scss'
})
export class EmployerHomeComponent {
  requestDemoForm: FormGroup;

  industryOptions = [
    { label: 'IT & Software', value: 'it' },
    { label: 'Construction', value: 'construction' },
    { label: 'Healthcare', value: 'healthcare' },
    { label: 'Retail', value: 'retail' }
  ];

  constructor(private fb: FormBuilder) {
    this.requestDemoForm = this.fb.group({
      name: ['', Validators.required],
      phone: ['', Validators.required],
      email: ['', [Validators.required, Validators.email]],
      city: [''],
      company: ['', Validators.required],
      interest: ['it']
    });
  }

  submitRequest(): void {
    if (this.requestDemoForm.invalid) return;
    // For now, just navigate to company register
    window.location.href = '/company/auth/register';
  }
}


