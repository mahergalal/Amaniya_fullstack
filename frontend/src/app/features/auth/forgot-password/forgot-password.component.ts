import { Component, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { firstValueFrom } from 'rxjs';

import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { PasswordModule } from 'primeng/password';
import { ToastModule } from 'primeng/toast';
import { DividerModule } from 'primeng/divider';
import { MessageService } from 'primeng/api';

import { AuthService } from '../../../core/services/auth.service';

type ForgotPasswordStage = 'request' | 'verify' | 'success';

@Component({
  selector: 'app-forgot-password',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    InputTextModule,
    PasswordModule,
    ToastModule,
    DividerModule
  ],
  providers: [MessageService],
  templateUrl: './forgot-password.component.html',
  styleUrl: './forgot-password.component.scss'
})
export class ForgotPasswordComponent {
  private readonly fb = inject(FormBuilder);
  private readonly authService = inject(AuthService);
  private readonly messageService = inject(MessageService);

  readonly stage = signal<ForgotPasswordStage>('request');
  readonly isLoading = signal(false);
  readonly isSubmittingOtp = signal(false);
  readonly maskedEmail = signal<string>('');

  readonly requestForm: FormGroup = this.fb.group({
    email: ['', [Validators.required, Validators.email]]
  });

  readonly resetForm: FormGroup = this.fb.group({
    otp: ['', [Validators.required, Validators.pattern(/^[0-9]{6}$/)]],
    password: ['', [Validators.required, Validators.minLength(8)]],
    password_confirmation: ['', Validators.required]
  });

  readonly emailForReset = computed(() => this.requestForm.get('email')?.value as string | null);

  get passwordsMismatch(): boolean {
    const password = this.resetForm.get('password')?.value;
    const confirmation = this.resetForm.get('password_confirmation')?.value;
    return Boolean(password && confirmation && password !== confirmation);
  }

  async submitEmail(): Promise<void> {
    if (this.requestForm.invalid) {
      this.requestForm.markAllAsTouched();
      return;
    }

    this.isLoading.set(true);

    const email = (this.requestForm.get('email')?.value as string).trim();

    try {
      const response = await firstValueFrom(this.authService.requestPasswordReset(email));

      this.stage.set('verify');
      this.maskedEmail.set(this.maskEmail(email));
      this.messageService.add({
        severity: 'success',
        summary: 'Verification code sent',
        detail: response.message || 'Please check your inbox for the 6-digit code.',
        life: 4000
      });
    } catch (error: any) {
      const detail = this.resolveErrorMessage(error, 'We could not send the verification code. Please try again.');
      this.messageService.add({ severity: 'error', summary: 'Request failed', detail });
    } finally {
      this.isLoading.set(false);
    }
  }

  async submitOtpAndPassword(): Promise<void> {
    if (this.resetForm.invalid || this.passwordsMismatch) {
      this.resetForm.markAllAsTouched();
      return;
    }

    const email = this.emailForReset();
    if (!email) {
      this.messageService.add({
        severity: 'error',
        summary: 'Email missing',
        detail: 'Please restart the reset process and provide your email address.'
      });
      this.stage.set('request');
      return;
    }

    this.isSubmittingOtp.set(true);

    const formValue = this.resetForm.value;

    try {
      const response = await firstValueFrom(
        this.authService.resetPasswordWithOtp({
          email,
          otp: (formValue.otp ?? '').toString(),
          password: formValue.password ?? '',
          password_confirmation: formValue.password_confirmation ?? ''
        })
      );

      this.stage.set('success');
      this.messageService.add({
        severity: 'success',
        summary: 'Password updated',
        detail: response.message || 'You can now sign in with your new password.'
      });
    } catch (error: any) {
      const detail = this.resolveErrorMessage(error, 'We could not verify the code. Please try again.');
      this.messageService.add({ severity: 'error', summary: 'Verification failed', detail });
    } finally {
      this.isSubmittingOtp.set(false);
    }
  }

  resendCode(): void {
    // Reuse the email submission flow
    this.submitEmail();
  }

  restart(): void {
    this.stage.set('request');
    this.requestForm.reset();
    this.resetForm.reset();
    this.maskedEmail.set('');
    this.messageService.clear();
  }

  private maskEmail(email: string): string {
    const [local, domain] = email.split('@');
    if (!domain) {
      return email;
    }

    const visibleLocal = local.slice(0, 2);
    return `${visibleLocal}${'*'.repeat(Math.max(local.length - 2, 2))}@${domain}`;
  }

  private resolveErrorMessage(error: any, fallback: string): string {
    if (error?.error?.message) {
      return error.error.message;
    }

    if (error?.error?.errors) {
      const firstError = Object.values(error.error.errors)[0] as string[] | undefined;
      if (firstError && firstError.length) {
        return firstError[0];
      }
    }

    return fallback;
  }
}


