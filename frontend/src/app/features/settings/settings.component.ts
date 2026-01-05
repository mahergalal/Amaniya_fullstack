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
import { LanguageService } from '../../core/services/language.service';
import { ThemeService, ThemeMode } from '../../core/services/theme.service';
import { UserRole, UserStatus } from '../../core/models';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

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
    TranslateModule,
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
  private readonly languageService = inject(LanguageService);
  readonly translateService = inject(TranslateService);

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

  readonly themeModes = computed(() => [
    { 
      label: this.translateService.instant('settings.theme_light'), 
      description: this.translateService.instant('settings.theme_light_description'), 
      value: 'light' as ThemeMode, 
      icon: 'pi pi-sun' 
    },
    { 
      label: this.translateService.instant('settings.theme_dark'), 
      description: this.translateService.instant('settings.theme_dark_description'), 
      value: 'dark' as ThemeMode, 
      icon: 'pi pi-moon' 
    },
    { 
      label: this.translateService.instant('settings.theme_system'), 
      description: this.translateService.instant('settings.theme_system_description'), 
      value: 'system' as ThemeMode, 
      icon: 'pi pi-desktop' 
    }
  ]);

  readonly securityRecommendations = computed(() => [
    {
      icon: 'pi pi-shield',
      title: this.translateService.instant('settings.security_mfa_title'),
      description: this.translateService.instant('settings.security_mfa_description')
    },
    {
      icon: 'pi pi-lock',
      title: this.translateService.instant('settings.security_rotate_title'),
      description: this.translateService.instant('settings.security_rotate_description')
    },
    {
      icon: 'pi pi-inbox',
      title: this.translateService.instant('settings.security_notifications_title'),
      description: this.translateService.instant('settings.security_notifications_description')
    }
  ]);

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
        summary: this.translateService.instant('settings.toast_check_inputs'),
        detail: this.translateService.instant('settings.toast_check_inputs_detail')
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
        summary: this.translateService.instant('settings.toast_password_updated'),
        detail: response.message || this.translateService.instant('settings.toast_password_updated_detail')
      });

      this.changePasswordForm.reset();
    } catch (error: any) {
      const detail = this.resolveErrorMessage(error, this.translateService.instant('settings.toast_update_failed_detail'));
      this.messageService.add({ 
        severity: 'error', 
        summary: this.translateService.instant('settings.toast_update_failed'), 
        detail 
      });
    } finally {
      this.isUpdatingPassword.set(false);
    }
  }

  confirmAccountDeletion(): void {
    if (this.deleteAccountForm.invalid) {
      this.markFormGroupTouched(this.deleteAccountForm);
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('settings.toast_missing_confirmation'),
        detail: this.translateService.instant('settings.toast_missing_confirmation_detail')
      });
      return;
    }

    this.confirmationService.confirm({
      header: this.translateService.instant('settings.confirm_delete_header'),
      message: this.translateService.instant('settings.confirm_delete_message'),
      icon: 'pi pi-exclamation-triangle',
      acceptButtonStyleClass: 'p-button-danger',
      rejectButtonStyleClass: 'p-button-text',
      acceptLabel: this.translateService.instant('settings.confirm_delete_accept'),
      rejectLabel: this.translateService.instant('settings.confirm_delete_reject'),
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
    const modeLabel = this.translateService.instant(`settings.theme_${mode}`);
    this.messageService.add({
      severity: 'success',
      summary: this.translateService.instant('settings.toast_theme_updated'),
      detail: this.translateService.instant('settings.toast_theme_switched', { mode: modeLabel }),
      life: 2000
    });
  }

  resetTheme(): void {
    this.themeService.resetToDefaults();
    this.messageService.add({
      severity: 'info',
      summary: this.translateService.instant('settings.toast_theme_reset'),
      detail: this.translateService.instant('settings.toast_theme_reset_detail'),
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

    const message = value 
      ? this.translateService.instant('settings.toast_preference_enabled') 
      : this.translateService.instant('settings.toast_preference_disabled');
    this.messageService.add({ 
      severity: 'info', 
      summary: this.translateService.instant('settings.toast_preferences_updated'), 
      detail: message, 
      life: 1800 
    });
  }

  formatDate(value?: string | null): string {
    if (!value) {
      return this.translateService.instant('settings.not_available');
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
      return this.translateService.instant('settings.not_available');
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
      this.router.navigate([this.languageService.getRouteWithLanguage('/company/profile')]);
    } else if (user.role === UserRole.WORKER) {
      this.router.navigate([this.languageService.getRouteWithLanguage('/worker/profile')]);
    } else {
      this.router.navigate([this.languageService.getRouteWithLanguage('/admin/dashboard')]);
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
        summary: this.translateService.instant('settings.toast_account_deleted'),
        detail: response.message || this.translateService.instant('settings.toast_account_deleted_detail')
      });

      this.deleteAccountForm.reset({ acknowledge: false });
      this.authService.clearAuth();
      localStorage.removeItem(this.notificationPrefsStorageKey);
      this.router.navigate(['/']);
    } catch (error: any) {
      const detail = this.resolveErrorMessage(error, this.translateService.instant('settings.toast_deletion_failed_detail'));
      this.messageService.add({ 
        severity: 'error', 
        summary: this.translateService.instant('settings.toast_deletion_failed'), 
        detail 
      });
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
    //  console.warn('Failed to parse saved notification preferences:', error);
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
        return this.translateService.instant('settings.role_worker');
      case UserRole.COMPANY_ADMIN:
        return this.translateService.instant('settings.role_company_admin');
      case UserRole.HR_COMPANY:
        return this.translateService.instant('settings.role_hr');
      case UserRole.SUPER_ADMIN:
        return this.translateService.instant('settings.role_admin');
      default:
        return this.translateService.instant('settings.role_member');
    }
  }

  private getStatusLabel(status?: UserStatus): string {
    switch (status) {
      case UserStatus.ACTIVE:
        return this.translateService.instant('settings.status_active');
      case UserStatus.INACTIVE:
        return this.translateService.instant('settings.status_inactive');
      case UserStatus.PENDING:
        return this.translateService.instant('settings.status_pending');
      default:
        return this.translateService.instant('settings.status_unknown');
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


