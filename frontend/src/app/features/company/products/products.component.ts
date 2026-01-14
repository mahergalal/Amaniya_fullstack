import { Component, OnInit, inject, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule, Router, ActivatedRoute } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { SkeletonModule } from 'primeng/skeleton';
import { DialogModule } from 'primeng/dialog';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { ToastModule } from 'primeng/toast';
import { MessageService } from 'primeng/api';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { CompanyHeaderComponent } from '../../../shared/components/company-header/company-header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';
import { CompanySubscriptionService } from '../../../core/services/company-subscription.service';
import { SystemSettingsService } from '../../../core/services/system-settings.service';
import { SubscriptionRequestService } from '../../../core/services/subscription-request.service';
import { AuthService } from '../../../core/services/auth.service';
import { CompanyService } from '../../../core/services/company.service';
import { EnumService, EnumOption } from '../../../core/services/enum.service';
import { LanguageService } from '../../../core/services/language.service';
import {
  CompanySubscriptionPlan,
  CreateCompanySubscriptionRequest,
} from '../../../core/models/company-subscription.model';

interface PaymentMethod {
  id: string;
  name: string;
  icon: string;
  description: string;
}

@Component({
  selector: 'app-company-products',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    TagModule,
    SkeletonModule,
    DialogModule,
    InputTextModule,
    DropdownModule,
    ToastModule,
    TranslateModule,
    HeaderComponent,
    CompanyHeaderComponent,
    FooterComponent,
  ],
  templateUrl: './products.component.html',
  styleUrls: ['./products.component.scss', './products-dialog-styles.scss'],
  providers: [MessageService],
})
export class CompanyProductsComponent implements OnInit {
  private subscriptionService = inject(CompanySubscriptionService);
  private systemSettingsService = inject(SystemSettingsService);
  private subscriptionRequestService = inject(SubscriptionRequestService);
  authService = inject(AuthService); // Make public for template access
  private companyService = inject(CompanyService);
  private enumService = inject(EnumService);
  private messageService = inject(MessageService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);
  private fb = inject(FormBuilder);
  private translateService = inject(TranslateService);
  public languageService = inject(LanguageService);

  // Signals
  plans = signal<CompanySubscriptionPlan[]>([]);
  isLoadingPlans = signal(false);
  jobPostingRequiresSubscription = signal(false);
  subscriptionAsRequest = signal(true); // Default to true (as request mode)
  isPaymentModeLoaded = signal(false); // Track if payment mode setting has been loaded
  showRequestDialog = signal(false);
  selectedPlanForRequest = signal<CompanySubscriptionPlan | null>(null);
  isSubmittingRequest = signal(false);
  countries = signal<EnumOption[]>([]);
  activeSubscription = signal<any>(null);
  isLoadingSubscription = signal(false);
  pendingRequests = signal<any[]>([]);
  isCreatingSubscription = signal(false);

  // Payment dialog states
  showPaymentMethodDialog = signal(false);
  showPaymentFormDialog = signal(false);
  selectedPlanForPayment = signal<CompanySubscriptionPlan | null>(null);
  selectedPaymentMethod = signal<PaymentMethod | null>(null);
  stripeClientSecret = signal<string | null>(null);
  paymentIntentId = signal<string | null>(null);
  nomodCheckoutUrl = signal<string | null>(null); // For Nomod payment links

  // Request Form
  requestForm: FormGroup;

  // Payment Form
  paymentForm: FormGroup;

  // Payment methods - computed for dynamic translation
  paymentMethods = computed<PaymentMethod[]>(() => [
    // {
    //   id: 'paypal',
    //   name: this.translateService.instant('company_products.payment_method_paypal_name'),
    //   icon: 'pi pi-paypal',
    //   description: this.translateService.instant('company_products.payment_method_paypal_desc')
    // },
    {
      id: 'stripe',
      name: this.translateService.instant('company_products.payment_method_card_name'),
      icon: 'pi pi-credit-card',
      description: this.translateService.instant('company_products.payment_method_card_desc'),
    },
  ]);

  constructor() {
    // Initialize request form
    this.requestForm = this.fb.group({
      contact_name: ['', [Validators.required, Validators.maxLength(255)]],
      contact_email: ['', [Validators.required, Validators.email, Validators.maxLength(255)]],
      contact_phone: ['', [Validators.required, Validators.maxLength(50)]],
      country: ['', [Validators.required]],
      city: ['', [Validators.required, Validators.maxLength(255)]],
    });

    // Initialize payment form
    this.paymentForm = this.fb.group({
      cardNumber: [''],
      expiryDate: [''],
      cvv: [''],
      cardholderName: [''],
      email: [''],
    });
  }

  growthPlanItems = computed(() => [
    {
      icon: 'pi pi-target',
      title: this.translateService.instant('company_products.growth_target_cv_title'),
      description: this.translateService.instant('company_products.growth_target_cv_desc'),
    },
    {
      icon: 'pi pi-percentage',
      title: this.translateService.instant('company_products.growth_launch_offer_title'),
      description: this.translateService.instant('company_products.growth_launch_offer_desc'),
    },
    {
      icon: 'pi pi-upload',
      title: this.translateService.instant('company_products.growth_free_cv_title'),
      description: this.translateService.instant('company_products.growth_free_cv_desc'),
    },
    {
      icon: 'pi pi-users',
      title: this.translateService.instant('company_products.growth_partnerships_title'),
      description: this.translateService.instant('company_products.growth_partnerships_desc'),
    },
    {
      icon: 'pi pi-gift',
      title: this.translateService.instant('company_products.growth_referral_title'),
      description: this.translateService.instant('company_products.growth_referral_desc'),
    },
  ]);

  recommendations = computed(() => [
    {
      icon: 'pi pi-chart-line',
      title: this.translateService.instant('company_products.recommendation_balance_title'),
      description: this.translateService.instant('company_products.recommendation_balance_desc'),
    },
    {
      icon: 'pi pi-arrow-up',
      title: this.translateService.instant('company_products.recommendation_growth_title'),
      description: this.translateService.instant('company_products.recommendation_growth_desc'),
    },
    {
      icon: 'pi pi-check-circle',
      title: this.translateService.instant('company_products.recommendation_market_title'),
      description: this.translateService.instant('company_products.recommendation_market_desc'),
    },
  ]);

  ngOnInit(): void {
    this.loadPlans();
    this.loadJobPostingSetting();
    this.loadSubscriptionPaymentMode();
    this.loadCountries();
    this.loadActiveSubscription();
    this.loadPendingRequests();
    this.prefillFormWithUserData();

    // Handle payment redirect callbacks
    this.handlePaymentCallback();
    this.setupFormatters();
  }

  setupFormatters(): void {
    // Card number - only allow digits
    this.paymentForm.get('cardNumber')?.valueChanges.subscribe((value) => {
      if (value) {
        const digitsOnly = value.replace(/\D/g, '');
        if (digitsOnly !== value) {
          this.paymentForm.get('cardNumber')?.setValue(digitsOnly, { emitEvent: false });
        }
      }
    });

    // CVV - only allow digits
    this.paymentForm.get('cvv')?.valueChanges.subscribe((value) => {
      if (value) {
        const digitsOnly = value.replace(/\D/g, '');
        if (digitsOnly !== value) {
          this.paymentForm.get('cvv')?.setValue(digitsOnly, { emitEvent: false });
        }
      }
    });

    // Format expiry date as MM/YY with auto-formatting
    this.paymentForm.get('expiryDate')?.valueChanges.subscribe((value) => {
      if (value) {
        const cleaned = value.replace(/\D/g, '');
        let formatted = cleaned;

        if (cleaned.length === 1) {
          const digit = parseInt(cleaned);
          // If digit is 2-9, auto-pad to 0X/ (e.g., 5 -> 05/)
          if (digit >= 2 && digit <= 9) {
            formatted = '0' + cleaned + '/';
          }
          // If digit is 0 or 1, wait for second digit (could be 01-12)
          else {
            formatted = cleaned;
          }
        } else if (cleaned.length >= 2) {
          const month = cleaned.substring(0, 2);
          const monthNum = parseInt(month);

          // Validate month is 01-12
          if (monthNum >= 1 && monthNum <= 12) {
            // If we have exactly 2 digits, add the slash
            if (cleaned.length === 2) {
              formatted = month + '/';
            }
            // If we have more than 2 digits, format as MM/YY
            else if (cleaned.length > 2) {
              const year = cleaned.substring(2, 4);
              formatted = month + '/' + year;
            }
          } else {
            // Invalid month - if first digit is 0 or 1, keep it for next digit
            if (cleaned.length === 2 && (cleaned[0] === '0' || cleaned[0] === '1')) {
              // Keep only first digit if second makes invalid month
              formatted = cleaned[0];
            } else {
              formatted = cleaned;
            }
          }
        }

        if (formatted !== value) {
          this.paymentForm.get('expiryDate')?.setValue(formatted, { emitEvent: false });
        }
      }
    });
  }

  async loadPlans(): Promise<void> {
    this.isLoadingPlans.set(true);
    try {
      const plans = await this.subscriptionService.getActivePlans().toPromise();
      this.plans.set(plans || []);
    } catch (error) {
      //console.error('Failed to load subscription plans:', error);
    } finally {
      this.isLoadingPlans.set(false);
    }
  }

  async loadJobPostingSetting(): Promise<void> {
    try {
      const response = await this.systemSettingsService.getCompanyJobPostingSetting().toPromise();
      this.jobPostingRequiresSubscription.set(response?.value || false);
    } catch (error) {
      //console.error('Failed to load job posting setting:', error);
      this.jobPostingRequiresSubscription.set(false);
    }
  }

  async loadSubscriptionPaymentMode(): Promise<void> {
    try {
      const response = await this.systemSettingsService
        .getCompanySubscriptionPaymentMode()
        .toPromise();
      this.subscriptionAsRequest.set(response?.value ?? true);
      this.isPaymentModeLoaded.set(true);
    } catch (error) {
      //console.error('Failed to load subscription payment mode setting:', error);
      // Default to true (as request mode)
      this.subscriptionAsRequest.set(true);
      this.isPaymentModeLoaded.set(true);
    }
  }

  async loadActiveSubscription(): Promise<void> {
    const user = this.authService.currentUser();
    if (!user) {
      return;
    }

    this.isLoadingSubscription.set(true);
    try {
      // Get company ID
      const response = await this.companyService.getMyCompany().toPromise();
      const companyId = response?.data?.id;

      if (companyId) {
        const subscriptionResponse = await this.subscriptionService
          .getCompanyActiveSubscription(companyId)
          .toPromise();

        // Extract subscription from response (API returns { data: subscription })
        const subscription = (subscriptionResponse as any)?.data || subscriptionResponse;
        this.activeSubscription.set(subscription);
      }
    } catch (error) {
      //  console.error('Failed to load active subscription:', error);
      this.activeSubscription.set(null);
    } finally {
      this.isLoadingSubscription.set(false);
    }
  }

  isPlanActive(plan: CompanySubscriptionPlan): boolean {
    const subscription = this.activeSubscription();
    return subscription?.subscription_plan?.id === plan.id;
  }

  getRemainingDays(plan: CompanySubscriptionPlan): number {
    if (!this.isPlanActive(plan)) return 0;

    const subscription = this.activeSubscription();
    if (!subscription?.expires_at) return 0;

    const expiryDate = new Date(subscription.expires_at);
    const today = new Date();
    const diffTime = expiryDate.getTime() - today.getTime();
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    return diffDays > 0 ? diffDays : 0;
  }

  // Get subscription info for display on all cards
  hasActiveSubscription(): boolean {
    const subscription = this.activeSubscription();
    return !!subscription && subscription.status === 'active';
  }

  getActiveSubscriptionPlanName(): string {
    const subscription = this.activeSubscription();
    return subscription?.subscription_plan?.name || '';
  }

  getActiveSubscriptionExpiryDate(): string {
    const subscription = this.activeSubscription();
    if (!subscription?.expires_at) return '';

    const expiryDate = new Date(subscription.expires_at);
    return expiryDate.toLocaleDateString('en-US', {
      month: 'numeric',
      day: 'numeric',
      year: 'numeric',
    });
  }

  getActiveSubscriptionRemainingDays(): number {
    const subscription = this.activeSubscription();
    if (!subscription?.expires_at) return 0;

    const expiryDate = new Date(subscription.expires_at);
    const today = new Date();
    const diffTime = expiryDate.getTime() - today.getTime();
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    return diffDays > 0 ? diffDays : 0;
  }

  async loadPendingRequests(): Promise<void> {
    const user = this.authService.currentUser();
    if (!user) {
      return;
    }

    try {
      const requests = await this.subscriptionRequestService.getMyRequests().toPromise();
      // Filter only pending requests
      const pending = (requests || []).filter((r: any) => r.status === 'pending');
      this.pendingRequests.set(pending);
    } catch (error) {
      //  console.error('Failed to load pending requests:', error);
      this.pendingRequests.set([]);
    }
  }

  hasPendingRequest(plan: CompanySubscriptionPlan): boolean {
    const requests = this.pendingRequests();
    return requests.some(
      (r: any) => r.company_subscription_plan_id === plan.id && r.status === 'pending'
    );
  }

  getPlanButtonLabel(plan: CompanySubscriptionPlan): string {
    if (this.isPlanActive(plan)) {
      return this.translateService.instant('company_products.pricing_selected');
    } else if (this.hasPendingRequest(plan)) {
      return this.translateService.instant('company_products.pricing_pending_review');
    }
    return this.translateService.instant('company_products.pricing_select_plan');
  }

  getPlanButtonIcon(plan: CompanySubscriptionPlan): string {
    if (this.isPlanActive(plan)) {
      return 'pi pi-check-circle';
    } else if (this.hasPendingRequest(plan)) {
      return 'pi pi-clock';
    }
    return 'pi pi-shopping-cart';
  }

  isPlanButtonDisabled(plan: CompanySubscriptionPlan): boolean {
    // Disable if this plan is active, has pending request, OR if company has any active subscription
    return this.isPlanActive(plan) || this.hasPendingRequest(plan) || this.hasActiveSubscription();
  }

  async selectPlan(plan: CompanySubscriptionPlan): Promise<void> {
    // Check if user is logged in
    const user = this.authService.currentUser();
    if (!user) {
      // Redirect to login
      this.router.navigate(['/company/auth/login']);
      return;
    }

    // Check if plan is already active
    if (this.isPlanActive(plan)) {
      this.messageService.add({
        severity: 'info',
        summary: this.translateService.instant('company_products.toast_already_subscribed'),
        detail: this.translateService.instant('company_products.toast_already_subscribed_detail', {
          plan: plan.name,
        }),
        life: 5000,
      });
      return;
    }

    // Check if there's already a pending request for this plan
    if (this.hasPendingRequest(plan)) {
      this.messageService.add({
        severity: 'info',
        summary: this.translateService.instant('company_products.toast_request_submitted'),
        detail: this.translateService.instant('company_products.toast_request_submitted_detail', {
          plan: plan.name,
        }),
        life: 7000,
        icon: 'pi pi-clock',
      });
      return;
    }

    // Ensure payment mode setting is loaded before proceeding
    // If not loaded yet, wait for it to load
    if (!this.isPaymentModeLoaded()) {
      await this.loadSubscriptionPaymentMode();
    }

    // Check payment mode setting
    if (this.subscriptionAsRequest()) {
      // As Request mode: Open request dialog
      this.selectedPlanForRequest.set(plan);
      this.showRequestDialog.set(true);
      this.prefillFormWithUserData();
    } else {
      // Pay Automatically mode: Automatically create payment and redirect to Nomod
      // Skip payment method dialog and directly create payment
      await this.createPaymentAndRedirect(plan);
    }
  }

  /**
   * Create payment and redirect to Nomod checkout URL automatically
   * This is used when payment mode is enabled (subscriptionAsRequest = false)
   */
  async createPaymentAndRedirect(plan: CompanySubscriptionPlan): Promise<void> {
    this.isCreatingSubscription.set(true);

    try {
      // Create Nomod payment link
      const response = await this.subscriptionService.createStripePayment(plan.id).toPromise();

      if (response?.success && response?.data) {
        // Get checkout URL from response
        const checkoutUrl = response.data.checkout_url || response.data.url;

        if (checkoutUrl) {
          // Store payment info for verification after redirect
          const linkId =
            response.data.link_id ||
            response.data.payment_id ||
            response.data.payment_intent_id ||
            response.data.checkout_id;
          const planId = response.data.plan_id || plan.id;

          if (linkId && planId) {
            // Store payment info in sessionStorage for verification after redirect
            sessionStorage.setItem('nomod_payment_link_id', linkId.toString());
            sessionStorage.setItem('nomod_payment_plan_id', planId.toString());
          }

          // Show redirecting message
          this.messageService.add({
            severity: 'info',
            summary:
              this.translateService.instant('company_products.toast_redirecting') || 'Redirecting',
            detail:
              this.translateService.instant('company_products.toast_redirecting_to_payment') ||
              'You will be redirected to the payment page shortly.',
            life: 2000,
          });

          // Redirect to Nomod checkout page
          setTimeout(() => {
            window.location.href = checkoutUrl as string;
          }, 500);
        } else {
          throw new Error('Invalid payment response: missing checkout_url');
        }
      } else {
        throw new Error(
          response?.message || this.translateService.instant('company_products.toast_payment_error')
        );
      }
    } catch (error: any) {
      // Suppress 400 Bad Request errors from payment creation endpoint
      // These are typically validation errors that should be handled silently
      const is400Error = error?.error?.status === 400 || error?.status === 400;
      const isPaymentEndpoint =
        error?.error?.url?.includes('/stripe/create-payment') ||
        error?.url?.includes('/stripe/create-payment');

      if (!is400Error || !isPaymentEndpoint) {
        // Only show toast for non-400 errors or non-payment endpoint errors
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('company_products.toast_payment_failed'),
          detail:
            error?.error?.message ||
            error?.message ||
            this.translateService.instant('company_products.toast_payment_error'),
          life: 5000,
        });
      }
    } finally {
      this.isCreatingSubscription.set(false);
    }
  }

  async selectPaymentMethod(method: PaymentMethod): Promise<void> {
    this.selectedPaymentMethod.set(method);

    const plan = this.selectedPlanForPayment();
    if (!plan) {
      //console.error('No plan selected for payment');
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('company_products.toast_error'),
        detail: this.translateService.instant('company_products.toast_error'),
        life: 5000,
      });
      return;
    }

    // For Stripe, create payment intent first (but don't block the dialog from opening)
    if (method.id === 'stripe') {
      // Close payment method dialog first
      this.showPaymentMethodDialog.set(false);

      // Open payment form dialog immediately
      setTimeout(() => {
        this.showPaymentFormDialog.set(true);
      }, 150);

      // Create payment intent/link in the background
      this.isCreatingSubscription.set(true);
      try {
        const response = await this.subscriptionService.createStripePayment(plan.id).toPromise();

        if (response?.success && response?.data) {
          // Check if it's Nomod (has checkout_url) or Stripe (has client_secret)
          const checkoutUrl = response.data.checkout_url || response.data.url;

          if (checkoutUrl) {
            // Nomod payment link - store payment info for verification after redirect
            const linkId =
              response.data.link_id || response.data.payment_id || response.data.payment_intent_id;
            const planId = response.data.plan_id || plan.id;

            if (linkId && planId) {
              // Store payment info in sessionStorage for verification after redirect
              sessionStorage.setItem('nomod_payment_link_id', linkId.toString());
              sessionStorage.setItem('nomod_payment_plan_id', planId.toString());
            }

            // Nomod payment link - redirect to checkout URL
            // Convert undefined to null for signal compatibility
            this.nomodCheckoutUrl.set(checkoutUrl ?? null);

            // Close dialogs before redirecting
            this.closePaymentDialogs();

            // Show success message
            this.messageService.add({
              severity: 'info',
              summary:
                this.translateService.instant('company_products.toast_redirecting') ||
                'Redirecting',
              detail:
                this.translateService.instant('company_products.toast_redirecting_to_payment') ||
                'You will be redirected to the payment page shortly.',
              life: 3000,
            });

            // Redirect user to Nomod checkout page after a brief delay
            // TypeScript: checkoutUrl is guaranteed to be string here due to the if check
            const urlToRedirect = checkoutUrl as string;
            setTimeout(() => {
              window.location.href = urlToRedirect;
            }, 500);
          } else if (response.data.client_secret) {
            // Stripe payment intent - store for card form
            this.stripeClientSecret.set(response.data.client_secret);
            this.paymentIntentId.set(response.data.payment_intent_id ?? null);
          } else {
            throw new Error('Invalid payment response: missing checkout_url or client_secret');
          }
        } else {
          throw new Error(
            response?.message ||
              this.translateService.instant('company_products.toast_payment_error')
          );
        }
      } catch (error: any) {
        // Suppress 400 Bad Request errors from payment creation endpoint
        // These are typically validation errors that should be handled silently
        const is400Error = error?.error?.status === 400 || error?.status === 400;
        const isPaymentEndpoint =
          error?.error?.url?.includes('/stripe/create-payment') ||
          error?.url?.includes('/stripe/create-payment');

        if (!is400Error || !isPaymentEndpoint) {
          //console.error('Failed to create payment:', error);
          this.messageService.add({
            severity: 'error',
            summary: this.translateService.instant('company_products.toast_payment_failed'),
            detail:
              error?.error?.message ||
              error?.message ||
              this.translateService.instant('company_products.toast_payment_error'),
            life: 5000,
          });
        }
        // Close the payment form dialog if payment creation failed
        this.showPaymentFormDialog.set(false);
      } finally {
        this.isCreatingSubscription.set(false);
      }
    } else {
      // For other payment methods, just transition dialogs
      this.showPaymentMethodDialog.set(false);
      setTimeout(() => {
        this.showPaymentFormDialog.set(true);
      }, 150);
    }
  }

  closePaymentDialogs(): void {
    this.showPaymentMethodDialog.set(false);
    this.showPaymentFormDialog.set(false);
    this.selectedPlanForPayment.set(null);
    this.selectedPaymentMethod.set(null);
    this.stripeClientSecret.set(null);
    this.paymentIntentId.set(null);
    this.nomodCheckoutUrl.set(null);
    this.paymentForm.reset();
  }

  onPaymentMethodDialogHide(): void {
    // Only close if we're not transitioning to payment form
    // Check after a small delay to allow the payment form dialog to open
    setTimeout(() => {
      if (!this.showPaymentFormDialog()) {
        // If payment form dialog didn't open, fully close everything
        this.closePaymentDialogs();
      }
    }, 300);
  }

  async processPayment(): Promise<void> {
    const paymentMethod = this.selectedPaymentMethod()?.id;
    const plan = this.selectedPlanForPayment();
    const formValue = this.paymentForm.value;

    if (!paymentMethod || !plan) {
      return;
    }

    // Validate based on payment method
    let isValid = true;
    let errorMessage = '';

    if (paymentMethod === 'stripe') {
      // Validate credit card fields
      if (!formValue.cardNumber || formValue.cardNumber.replace(/\s/g, '').length < 13) {
        isValid = false;
        errorMessage = this.translateService.instant('company_products.toast_invalid_card_number');
      } else if (!formValue.expiryDate || !/^(0[1-9]|1[0-2])\/\d{2}$/.test(formValue.expiryDate)) {
        isValid = false;
        errorMessage = this.translateService.instant('company_products.toast_invalid_expiry');
      } else if (!formValue.cvv || formValue.cvv.length < 3) {
        isValid = false;
        errorMessage = this.translateService.instant('company_products.toast_invalid_cvv');
      } else if (!formValue.cardholderName) {
        isValid = false;
        errorMessage = this.translateService.instant('company_products.toast_cardholder_required');
      }

      // Check if Stripe client secret is available (only for Stripe, not Nomod)
      // Nomod uses checkout_url and redirects, so we don't need client_secret for Nomod
      if (
        this.selectedPaymentMethod()?.id === 'stripe' &&
        (!this.stripeClientSecret() || !this.paymentIntentId())
      ) {
        isValid = false;
        errorMessage = this.translateService.instant(
          'company_products.toast_payment_not_initialized'
        );
      }
    }

    if (!isValid) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('company_products.toast_validation_error'),
        detail: errorMessage,
        life: 5000,
      });
      return;
    }

    this.isCreatingSubscription.set(true);

    try {
      const user = this.authService.currentUser();
      if (!user) {
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('company_products.toast_error'),
          detail: this.translateService.instant('company_products.toast_login_required'),
          life: 5000,
        });
        return;
      }

      // Get company ID
      const response = await this.companyService.getMyCompany().toPromise();
      const companyId = response?.data?.id;

      if (!companyId) {
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('company_products.toast_error'),
          detail: this.translateService.instant('company_products.toast_company_not_found'),
          life: 5000,
        });
        return;
      }

      // Process Stripe payment
      if (paymentMethod === 'stripe') {
        // Prepare card details for payment confirmation
        const cardDetails = {
          card_number: formValue.cardNumber.replace(/\s/g, ''),
          expiry_date: formValue.expiryDate,
          cvv: formValue.cvv,
          cardholder_name: formValue.cardholderName,
        };

        // Confirm payment with backend (backend will process the payment with Stripe)
        try {
          const confirmResponse = await this.subscriptionService
            .confirmStripePayment(this.paymentIntentId()!, plan.id, cardDetails)
            .toPromise();

          if (!confirmResponse?.success) {
            throw new Error(confirmResponse?.message || 'Payment confirmation failed');
          }
        } catch (error: any) {
          // console.error('Payment confirmation error:', error);

          // Extract error message from response
          let errorMessage = 'Payment could not be processed. Please try again.';

          if (error?.error?.message) {
            errorMessage = error.error.message;
          } else if (error?.message) {
            errorMessage = error.message;
          }

          // Show user-friendly error message
          this.messageService.add({
            severity: 'error',
            summary: this.translateService.instant('company_products.toast_payment_failed'),
            detail: errorMessage,
            life: 7000,
          });

          throw error;
        }
      }

      this.messageService.add({
        severity: 'success',
        summary: this.translateService.instant('company_products.toast_payment_success'),
        detail: this.translateService.instant('company_products.toast_payment_success_detail', {
          plan: plan.name,
        }),
        life: 5000,
      });

      // Close dialogs and reset forms
      this.closePaymentDialogs();

      // Reload active subscription to update UI
      await this.loadActiveSubscription();
    } catch (error: any) {
      //  console.error('Failed to process payment:', error);
      const errorMessage =
        error?.error?.message ||
        this.translateService.instant('company_products.toast_payment_error');
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('company_products.toast_payment_failed'),
        detail: errorMessage,
        life: 5000,
      });
    } finally {
      this.isCreatingSubscription.set(false);
    }
  }

  async loadCountries(): Promise<void> {
    try {
      const response = await this.enumService.getCountries().toPromise();
      // Extract data from ApiResponse if needed
      const countries = Array.isArray(response) ? response : response?.data || [];
      this.countries.set(countries);
    } catch (error) {
      //console.error('Failed to load countries:', error);
      this.countries.set([]);
    }
  }

  async prefillFormWithUserData(): Promise<void> {
    const user = this.authService.currentUser();
    if (!user) return;

    try {
      // Get company data
      const response = await this.companyService.getMyCompany().toPromise();
      const company = response?.data;

      if (company) {
        this.requestForm.patchValue({
          contact_name: company.contact_person_name || user.name || '',
          contact_email: company.contact_email || user.email || '',
          contact_phone: company.contact_phone || '',
          country: company.country || '',
          city: company.city || '',
        });
      } else {
        // Fallback to user data
        this.requestForm.patchValue({
          contact_name: user.name || '',
          contact_email: user.email || '',
        });
      }
    } catch (error) {
      // console.error('Failed to prefill form:', error);
      // Fallback to user data
      this.requestForm.patchValue({
        contact_name: user.name || '',
        contact_email: user.email || '',
      });
    }
  }

  async submitRequest(): Promise<void> {
    if (this.requestForm.invalid) {
      this.requestForm.markAllAsTouched();
      return;
    }

    const user = this.authService.currentUser();
    const selectedPlan = this.selectedPlanForRequest();

    if (!user || !selectedPlan) {
      return;
    }

    // Get company ID
    let companyId: number | undefined;
    try {
      const response = await this.companyService.getMyCompany().toPromise();
      companyId = response?.data?.id;
    } catch (error) {
      // console.error('Failed to get company:', error);
    }

    if (!companyId) {
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('company_products.toast_error'),
        detail: this.translateService.instant('company_products.toast_company_not_found'),
        life: 5000,
      });
      return;
    }

    this.isSubmittingRequest.set(true);

    try {
      const requestData = {
        company_id: companyId,
        company_subscription_plan_id: selectedPlan.id,
        ...this.requestForm.value,
      };

      await this.subscriptionRequestService.createRequest(requestData).toPromise();

      this.messageService.add({
        severity: 'success',
        summary: this.translateService.instant('company_products.toast_request_success'),
        detail: this.translateService.instant('company_products.toast_request_success_detail'),
        life: 5000,
      });

      this.showRequestDialog.set(false);
      this.requestForm.reset();
      this.selectedPlanForRequest.set(null);

      // Reload pending requests to update UI
      await this.loadPendingRequests();
    } catch (error: any) {
      //console.error('Failed to submit request:', error);
      const errorMessage =
        error?.error?.message || this.translateService.instant('company_products.toast_error');
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('company_products.toast_error'),
        detail: errorMessage,
        life: 5000,
      });
    } finally {
      this.isSubmittingRequest.set(false);
    }
  }

  closeRequestDialog(): void {
    this.showRequestDialog.set(false);
    this.selectedPlanForRequest.set(null);
    this.requestForm.reset();
  }

  getPlanColor(plan: CompanySubscriptionPlan): string {
    const colors: { [key: string]: string } = {
      basic: '#3b82f6', // blue
      standard: '#8b5cf6', // purple
      premium: '#f59e0b', // amber
      enterprise: '#10b981', // green
    };
    return colors[plan.slug] || '#3b82f6';
  }

  scrollToPricing(): void {
    const element = document.getElementById('pricing-section');
    if (element) {
      element.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
      });
    }
  }

  /**
   * Handle payment callback from Nomod redirect
   */
  private handlePaymentCallback(): void {
    this.route.queryParams.subscribe((params) => {
      const paymentStatus = params['payment'];
      const checkoutId = params['checkout_id']; // Extract checkout_id from redirect URL

      if (paymentStatus === 'success') {
        // Get stored payment info
        const linkId = sessionStorage.getItem('nomod_payment_link_id');
        const planId = sessionStorage.getItem('nomod_payment_plan_id');

        // Use checkout_id from URL if available (preferred), otherwise use stored linkId
        const paymentId = checkoutId || linkId;

        if (paymentId && planId) {
          // Verify and confirm payment with backend using checkout_id
          this.confirmNomodPayment(paymentId, parseInt(planId, 10));
        } else {
          // Fallback: just reload subscription (payment might have been confirmed via webhook)
          this.loadActiveSubscription();
          this.messageService.add({
            severity: 'info',
            summary: 'Payment Processing',
            detail: 'Your payment is being processed. Please wait a moment...',
            life: 5000,
          });
        }

        // Remove query parameters from URL
        this.router.navigate([], {
          relativeTo: this.route,
          queryParams: { payment: null, checkout_id: null },
          queryParamsHandling: 'merge',
        });
      } else if (paymentStatus === 'cancel') {
        // Payment cancelled - clean up stored data
        sessionStorage.removeItem('nomod_payment_link_id');
        sessionStorage.removeItem('nomod_payment_plan_id');

        this.messageService.add({
          severity: 'warn',
          summary:
            this.translateService.instant('company_products.payment_cancelled_title') ||
            'Payment Cancelled',
          detail:
            this.translateService.instant('company_products.payment_cancelled_message') ||
            'Your payment was cancelled. You can try again anytime.',
          life: 5000,
        });

        // Remove query parameters from URL
        this.router.navigate([], {
          relativeTo: this.route,
          queryParams: { payment: null, checkout_id: null },
          queryParamsHandling: 'merge',
        });
      } else if (paymentStatus === 'error') {
        // Payment error
        const errorMessage = params['message'] || 'Payment verification failed';
        sessionStorage.removeItem('nomod_payment_link_id');
        sessionStorage.removeItem('nomod_payment_plan_id');

        this.messageService.add({
          severity: 'error',
          summary: 'Payment Error',
          detail: decodeURIComponent(errorMessage),
          life: 7000,
        });

        // Remove query parameters from URL
        this.router.navigate([], {
          relativeTo: this.route,
          queryParams: { payment: null, checkout_id: null, message: null },
          queryParamsHandling: 'merge',
        });
      }
    });
  }

  /**
   * Confirm Nomod payment and create subscription
   * Uses checkout_id to retrieve full transaction details from Nomod API
   */
  private async confirmNomodPayment(checkoutId: string, planId: number): Promise<void> {
    try {
      // For Nomod, we don't have card details, so we pass empty object
      // The backend will verify payment with Nomod API using Retrieve Checkout endpoint
      const response = await this.subscriptionService
        .confirmStripePayment(
          checkoutId, // This is now the checkout_id from the redirect URL
          planId,
          {
            card_number: '',
            expiry_date: '',
            cvv: '',
            cardholder_name: '',
          }
        )
        .toPromise();

      if (response?.success) {
        // Payment confirmed and subscription created
        this.messageService.add({
          severity: 'success',
          summary:
            this.translateService.instant('company_products.payment_success_title') ||
            'Payment Successful',
          detail:
            this.translateService.instant('company_products.payment_success_message') ||
            'Your payment was processed successfully. Your subscription is now active.',
          life: 5000,
        });

        // Clean up stored data
        sessionStorage.removeItem('nomod_payment_link_id');
        sessionStorage.removeItem('nomod_payment_plan_id');

        // Reload active subscription
        this.loadActiveSubscription();
      } else {
        throw new Error(response?.message || 'Payment confirmation failed');
      }
    } catch (error: any) {
      // Suppress console error for payment confirmation failures
      this.messageService.add({
        severity: 'error',
        summary: 'Payment Verification Failed',
        detail:
          error?.error?.message ||
          error?.message ||
          'Unable to verify payment. Please contact support if payment was deducted.',
        life: 7000,
      });

      // Still reload subscription in case webhook already processed it
      this.loadActiveSubscription();
    }
  }
}
