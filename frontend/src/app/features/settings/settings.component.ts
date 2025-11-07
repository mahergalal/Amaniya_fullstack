import { Component, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Router, RouterModule } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators, FormsModule } from '@angular/forms';
import { firstValueFrom } from 'rxjs';

import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { InputTextModule } from 'primeng/inputtext';
import { PasswordModule } from 'primeng/password';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { ToggleButtonModule } from 'primeng/togglebutton';
import { DividerModule } from 'primeng/divider';
import { ToastModule } from 'primeng/toast';
import { ConfirmDialogModule } from 'primeng/confirmdialog';
import { MessageService, ConfirmationService } from 'primeng/api';

import { HeaderComponent } from '../../shared/components/header/header.component';
import { FooterComponent } from '../../shared/components/footer/footer.component';

import { AccountSettingsService, ChangePasswordPayload, DeleteAccountPayload } from '../../core/services/account-settings.service';
import { AuthService } from '../../core/services/auth.service';
import { ThemeService, ThemeMode } from '../../core/services/theme.service';
import { UserRole, UserStatus } from '../../core/models';

interface NotificationPreferences {
  emailUpdates: boolean;
  jobAlerts: boolean;
  productAnnouncements: boolean;
}

interface SecurityRecommendation {
  icon: string;
  title: string;
  description: string;
}

@Component({
  selector: 'app-settings',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    FormsModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    InputTextModule,
    PasswordModule,
    InputTextareaModule,
    ToggleButtonModule,
    DividerModule,
    ToastModule,
    ConfirmDialogModule,
    HeaderComponent,
    FooterComponent
  ],
  providers: [MessageService, ConfirmationService],
  templateUrl: './settings.component.html',
  styleUrl: './settings.component.scss'
})
export class SettingsComponent {
  private readonly fb = inject(FormBuilder);
  private readonly accountSettingsService = inject(AccountSettingsService);
  private readonly messageService = inject(MessageService);
  private readonly confirmationService = inject(ConfirmationService);
  private readonly authService = inject(AuthService);
  private readonly router = inject(Router);
  private readonly themeService = inject(ThemeService);

  private readonly notificationPrefsStorageKey = 'amaniya:notification-preferences';
  private readonly initialNotificationPreferences = this.loadNotificationPreferences();

  readonly currentUser = this.authService.currentUser;
  readonly isAuthenticated = this.authService.isAuthenticated;
  readonly themeMode = this.themeService.themeMode;
  readonly primaryColor = this.themeService.primaryColor;
  readonly isDarkMode = this.themeService.isDarkMode;

  readonly changePasswordForm: FormGroup = this.fb.group({
    current_password: ['', Validators.required],
    new_password: ['', [Validators.required, Validators.minLength(8)]],
    new_password_confirmation: ['', Validators.required]
  });

  readonly deleteAccountForm: FormGroup = this.fb.group({
    password: ['', Validators.required],
    reason: ['', Validators.maxLength(500)],
    feedback: ['', Validators.maxLength(1000)],
    acknowledge: [false, Validators.requiredTrue]
  });

  readonly isUpdatingPassword = signal(false);
  readonly isDeletingAccount = signal(false);

  readonly notificationPreferences = signal<NotificationPreferences>(this.initialNotificationPreferences);
  readonly lastLoginDisplay = signal<string | null>(this.buildLastLoginDisplay());

  readonly notificationForm: FormGroup = this.fb.group({
    emailUpdates: [this.initialNotificationPreferences.emailUpdates],
    jobAlerts: [this.initialNotificationPreferences.jobAlerts],
    productAnnouncements: [this.initialNotificationPreferences.productAnnouncements]
  });

  readonly accountRoleLabel = computed(() => this.getRoleLabel(this.currentUser()?.role));
  readonly accountStatusLabel = computed(() => this.getStatusLabel(this.currentUser()?.status));

  readonly themeModes: Array<{ label: string; description: string; value: ThemeMode; icon: string }> = [
    { label: 'Light', description: 'Amaniya cream surfaces for daytime focus', value: 'light', icon: 'pi pi-sun' },
    { label: 'Dark', description: 'High-contrast gold accents on charcoal', value: 'dark', icon: 'pi pi-moon' },
    { label: 'System', description: 'Match my device preference automatically', value: 'system', icon: 'pi pi-desktop' }
  ];

  readonly securityRecommendations: SecurityRecommendation[] = [
    {
      icon: 'pi pi-shield',
      title: 'Enable multi-factor authentication',
      description: 'We are finalizing two-factor authentication. We will notify you as soon as it is live.'
    },
    {
      icon: 'pi pi-lock',
      title: 'Rotate your password regularly',
      description: 'Update your password at least every 90 days to reduce credential reuse risks.'
    },
    {
      icon: 'pi pi-inbox',
      title: 'Review notification preferences',
      description: 'Only keep the alerts that help you stay informed about roles that matter to you.'
    }
  ];

  get passwordsMismatch(): boolean {
    const newPassword = this.changePasswordForm.get('new_password')?.value;
    const confirmation = this.changePasswordForm.get('new_password_confirmation')?.value;
    return Boolean(newPassword && confirmation && newPassword !== confirmation);
  }

  async submitChangePassword(): Promise<void> {
    if (this.changePasswordForm.invalid || this.passwordsMismatch) {
      this.markFormGroupTouched(this.changePasswordForm);
      this.messageService.add({
        severity: 'warn',
        summary: 'Check your inputs',
        detail: 'Please correct the highlighted fields before saving.'
      });
      return;
    }

    this.isUpdatingPassword.set(true);

    const formValue = this.changePasswordForm.value;
    const payload: ChangePasswordPayload = {
      current_password: (formValue.current_password ?? '').toString(),
      new_password: (formValue.new_password ?? '').toString(),
      new_password_confirmation: (formValue.new_password_confirmation ?? '').toString()
    };

    try {
      const response = await firstValueFrom(this.accountSettingsService.changePassword(payload));

      this.messageService.add({
        severity: 'success',
        summary: 'Password updated',
        detail: response.message || 'Your password has been updated successfully.'
      });

      this.changePasswordForm.reset();
    } catch (error: any) {
      const detail = this.resolveErrorMessage(error, 'We could not update your password. Please try again.');
      this.messageService.add({ severity: 'error', summary: 'Update failed', detail });
    } finally {
      this.isUpdatingPassword.set(false);
    }
  }

  confirmAccountDeletion(): void {
    if (this.deleteAccountForm.invalid) {
      this.markFormGroupTouched(this.deleteAccountForm);
      this.messageService.add({
        severity: 'warn',
        summary: 'Missing confirmation',
        detail: 'Please complete the confirmation checklist before deleting your account.'
      });
      return;
    }

    this.confirmationService.confirm({
      header: 'Delete account',
      message: 'This action is permanent. All of your profile data, job applications, and saved preferences will be removed.',
      icon: 'pi pi-exclamation-triangle',
      acceptButtonStyleClass: 'p-button-danger',
      rejectButtonStyleClass: 'p-button-text',
      acceptLabel: 'Delete my account',
      rejectLabel: 'Keep my account',
      closeOnEscape: true,
      dismissableMask: true,
      accept: () => this.executeAccountDeletion()
    });
  }

  setThemeMode(mode: ThemeMode): void {
    if (this.themeMode() === mode) {
      return;
    }

    this.themeService.setThemeMode(mode);
    this.messageService.add({
      severity: 'success',
      summary: 'Theme updated',
      detail: `Switched to ${mode} mode.`,
      life: 2000
    });
  }

  resetTheme(): void {
    this.themeService.resetToDefaults();
    this.messageService.add({
      severity: 'info',
      summary: 'Theme reset',
      detail: 'Back to the Amaniya gold palette and adaptive mode.',
      life: 2000
    });
  }

  onNotificationPreferenceChange(key: keyof NotificationPreferences, event: any): void {
    const value = !!event?.checked;
    this.notificationForm.patchValue({ [key]: value }, { emitEvent: false });

    const updated = {
      ...this.notificationPreferences(),
      [key]: value
    } as NotificationPreferences;

    this.notificationPreferences.set(updated);
    localStorage.setItem(this.notificationPrefsStorageKey, JSON.stringify(updated));

    const message = value ? 'Preference enabled.' : 'Preference disabled.';
    this.messageService.add({ severity: 'info', summary: 'Preferences updated', detail: message, life: 1800 });
  }

  formatDate(value?: string | null): string {
    if (!value) {
      return 'Not available';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
      return 'Not available';
    }

    return new Intl.DateTimeFormat(undefined, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    }).format(date);
  }

  openProfile(): void {
    const user = this.currentUser();
    if (!user) {
      return;
    }

    if (user.role === UserRole.COMPANY_ADMIN || user.role === UserRole.HR_COMPANY) {
      this.router.navigate(['/company/profile']);
    } else if (user.role === UserRole.WORKER) {
      this.router.navigate(['/worker/profile']);
    } else {
      this.router.navigate(['/admin/dashboard']);
    }
  }

  isThemeMode(mode: ThemeMode): boolean {
    return this.themeMode() === mode;
  }

  private async executeAccountDeletion(): Promise<void> {
    this.isDeletingAccount.set(true);

    const formValue = this.deleteAccountForm.value;
    const payload: DeleteAccountPayload = {
      password: (formValue.password ?? '').toString(),
      reason: formValue.reason ? (formValue.reason as string).trim() || undefined : undefined,
      feedback: formValue.feedback ? (formValue.feedback as string).trim() || undefined : undefined,
      acknowledge: Boolean(formValue.acknowledge)
    };

    try {
      const response = await firstValueFrom(this.accountSettingsService.deleteAccount(payload));

      this.messageService.add({
        severity: 'success',
        summary: 'Account deleted',
        detail: response.message || 'Your account has been removed successfully.'
      });

      this.deleteAccountForm.reset({ acknowledge: false });
      this.authService.clearAuth();
      localStorage.removeItem(this.notificationPrefsStorageKey);
      this.router.navigate(['/']);
    } catch (error: any) {
      const detail = this.resolveErrorMessage(error, 'We could not delete your account. Please verify your password and try again.');
      this.messageService.add({ severity: 'error', summary: 'Deletion failed', detail });
    } finally {
      this.isDeletingAccount.set(false);
    }
  }

  private markFormGroupTouched(formGroup: FormGroup): void {
    formGroup.markAllAsTouched();
  }

  private loadNotificationPreferences(): NotificationPreferences {
    const defaults: NotificationPreferences = {
      emailUpdates: true,
      jobAlerts: true,
      productAnnouncements: false
    };

    const stored = localStorage.getItem(this.notificationPrefsStorageKey);

    if (!stored) {
      return defaults;
    }

    try {
      const parsed = JSON.parse(stored) as Partial<NotificationPreferences>;
      return { ...defaults, ...parsed };
    } catch (error) {
      console.warn('Failed to parse saved notification preferences:', error);
      return defaults;
    }
  }

  private buildLastLoginDisplay(): string | null {
    const stored = localStorage.getItem('last_login_time');
    if (!stored) {
      return null;
    }

    const timestamp = Number(stored);
    if (Number.isNaN(timestamp)) {
      return null;
    }

    const date = new Date(timestamp);
    if (Number.isNaN(date.getTime())) {
      return null;
    }

    return new Intl.DateTimeFormat(undefined, {
      year: 'numeric',
      month: 'short',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    }).format(date);
  }

  private getRoleLabel(role?: UserRole): string {
    switch (role) {
      case UserRole.WORKER:
        return 'Worker';
      case UserRole.COMPANY_ADMIN:
        return 'Company Admin';
      case UserRole.HR_COMPANY:
        return 'HR Team Member';
      case UserRole.SUPER_ADMIN:
        return 'Administrator';
      default:
        return 'Member';
    }
  }

  private getStatusLabel(status?: UserStatus): string {
    switch (status) {
      case UserStatus.ACTIVE:
        return 'Active';
      case UserStatus.INACTIVE:
        return 'Inactive';
      case UserStatus.PENDING:
        return 'Pending';
      default:
        return 'Unknown';
    }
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


