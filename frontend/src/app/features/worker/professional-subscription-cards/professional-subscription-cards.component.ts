import { Component, OnInit, OnDestroy, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
import { Router, ActivatedRoute } from '@angular/router';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { firstValueFrom } from 'rxjs';

// PrimeNG Modules
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { DialogModule } from 'primeng/dialog';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { TagModule } from 'primeng/tag';
import { MessageService } from 'primeng/api';
import { ToastModule } from 'primeng/toast';

// Translation
import { TranslateModule, TranslateService } from '@ngx-translate/core';

// Services
import { SubscriptionService } from '../../../core/services/subscription.service';
import { ApiService } from '../../../core/services/api.service';
import { SystemSettingsService } from '../../../core/services/system-settings.service';

// Models
import {
  SubscriptionPlan,
  UserSubscription,
  SubscriptionRequest,
} from '../../../core/models/subscription.model';

@Component({
  selector: 'app-professional-subscription-cards',
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    DialogModule,
    InputTextModule,
    DropdownModule,
    TagModule,
    ToastModule,
    TranslateModule,
  ],
  providers: [MessageService],
  templateUrl: './professional-subscription-cards.component.html',
  styleUrl: './professional-subscription-cards.component.scss',
})
export class ProfessionalSubscriptionCardsComponent implements OnInit, OnDestroy {
  // Signals
  plans = signal<SubscriptionPlan[]>([]);
  isLoading = signal(false);
  showPaymentMethodDialog = signal(false);
  showPaymentFormDialog = signal(false);
  selectedPlan = signal<SubscriptionPlan | null>(null);
  selectedPaymentMethod = signal<any>(null);
  stripeClientSecret = signal<string | null>(null);
  paypalApprovalUrl = signal<string | null>(null);
  currentSubscription = signal<UserSubscription | null>(null);
  pendingRequest = signal<SubscriptionRequest | null>(null);
  private pendingRequestCheckInterval: any = null;
  subscriptionAsRequest = signal(true); // Default to true (as request mode)
  isPaymentModeLoaded = signal(false); // Track if payment mode setting has been loaded
  isCreatingSubscription = signal(false);

  isSubscribed = computed(() => {
    const subscription = this.currentSubscription();
    return (
      subscription &&
      subscription.status === 'active' &&
      new Date(subscription.expires_at) > new Date()
    );
  });
  hasPendingRequest = computed(() => {
    return this.pendingRequest() !== null && this.pendingRequest()?.status === 'pending';
  });

  hasRejectedRequest = computed(() => {
    return this.pendingRequest() !== null && this.pendingRequest()?.status === 'rejected';
  });

  // Form
  paymentForm: FormGroup;

  // Payment methods
  paymentMethods = [
    {
      id: 'stripe',
      name: 'Visa / MasterCard',
      icon: 'pi pi-credit-card',
      description: 'Pay securely with Stripe',
    },
    {
      id: 'paypal',
      name: 'PayPal',
      icon: 'pi pi-paypal',
      description: 'Pay securely with PayPal',
    },
  ];

  constructor(
    private fb: FormBuilder,
    private subscriptionService: SubscriptionService,
    private apiService: ApiService,
    private systemSettingsService: SystemSettingsService,
    private messageService: MessageService,
    private translateService: TranslateService,
    private router: Router,
    private route: ActivatedRoute
  ) {
    this.paymentForm = this.fb.group({
      email: ['', [Validators.email]],
      confirmEmail: ['', [Validators.email]],
      cardNumber: [''],
      expiryDate: [''],
      cvv: [''],
      cardholderName: [''],
    });
  }

  ngOnInit(): void {
    this.loadPlans();
    this.loadCurrentSubscription();
    this.loadPendingRequestFromStorage();
    this.loadPendingRequest();
    this.loadSubscriptionPaymentMode();

    // Handle payment redirect callbacks
    this.handlePaymentCallback();

    // Set up periodic check for pending requests (every 30 seconds)
    this.startPendingRequestPolling();
  }

  ngOnDestroy(): void {
    // Clean up polling interval
    if (this.pendingRequestCheckInterval) {
      clearInterval(this.pendingRequestCheckInterval);
    }
  }

  async loadPlans(): Promise<void> {
    this.isLoading.set(true);
    try {
      const response = await firstValueFrom(this.subscriptionService.getActivePlans());
      if (response.success && response.data) {
        this.plans.set(response.data);
      }
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('common.error'),
        detail: this.translateService.instant('worker_profile.toast_failed_load_plans'),
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  async loadCurrentSubscription(): Promise<void> {
    try {
      const response = await firstValueFrom(this.subscriptionService.getMyActiveSubscription());
      if (response.success && response.data) {
        this.currentSubscription.set(response.data);

        // If subscription is now active, clear pending request (it was approved)
        if (this.isSubscribed()) {
          this.pendingRequest.set(null);
          this.savePendingRequestToStorage(null);
        }
      } else {
        this.currentSubscription.set(null);
      }
    } catch (error: any) {
      // Check if error is a 401 (session expired) - don't log or show error
      // The error interceptor will handle clearing auth and redirecting
      const httpError = error?.error || error;
      const isUnauthorized = httpError?.status === 401;

      if (!isUnauthorized) {
        // console.error('Error loading current subscription:', error);
        // Only show error message for non-auth errors
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('common.error'),
          detail: this.translateService.instant('worker_profile.toast_failed_load_subscription'),
        });
      }
      this.currentSubscription.set(null);
    }
  }

  async loadSubscriptionPaymentMode(): Promise<void> {
    try {
      const response = await this.systemSettingsService
        .getWorkerSubscriptionPaymentMode()
        .toPromise();
      this.subscriptionAsRequest.set(response?.value ?? true);
      this.isPaymentModeLoaded.set(true);
    } catch (error) {
      // Default to true (as request mode)
      this.subscriptionAsRequest.set(true);
      this.isPaymentModeLoaded.set(true);
    }
  }

  async selectPlan(plan: SubscriptionPlan): Promise<void> {
    // Check if user is already subscribed
    if (this.isSubscribed()) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('worker_profile.toast_already_subscribed'),
        detail: this.translateService.instant('worker_profile.toast_already_subscribed_detail'),
      });
      return;
    }

    // Check if there's a pending request
    if (this.hasPendingRequest()) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('worker_profile.toast_request_already_exists'),
        detail: this.translateService.instant('worker_profile.toast_pending_request_exists'),
      });
      return;
    }

    // Ensure payment mode setting is loaded before proceeding
    if (!this.isPaymentModeLoaded()) {
      await this.loadSubscriptionPaymentMode();
    }

    // Check payment mode setting
    if (this.subscriptionAsRequest()) {
      // As Request mode: Create subscription request
      this.createSubscriptionRequest(plan);
    } else {
      // Pay Automatically mode: Automatically create payment and redirect to Nomod
      await this.createPaymentAndRedirect(plan);
    }
  }

  /**
   * Create payment and redirect to Nomod checkout URL automatically
   * This is used when payment mode is enabled (subscriptionAsRequest = false)
   */
  async createPaymentAndRedirect(plan: SubscriptionPlan): Promise<void> {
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
            summary: 'Redirecting',
            detail: 'You will be redirected to the payment page shortly.',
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
        throw new Error(response?.message || 'Payment creation failed');
      }
    } catch (error: any) {
      // Suppress 400 Bad Request errors from payment creation endpoint
      const is400Error = error?.error?.status === 400 || error?.status === 400;
      const isPaymentEndpoint =
        error?.error?.url?.includes('/stripe/create-payment') ||
        error?.url?.includes('/stripe/create-payment') ||
        error?.error?.error?.url?.includes('/stripe/create-payment');

      if (!is400Error || !isPaymentEndpoint) {
        this.messageService.add({
          severity: 'error',
          summary: 'Payment Failed',
          detail:
            error?.error?.message ||
            error?.message ||
            'Payment could not be processed. Please try again.',
          life: 5000,
        });
      }
    } finally {
      this.isCreatingSubscription.set(false);
    }
  }

  async createSubscriptionRequest(plan: SubscriptionPlan): Promise<void> {
    if (!plan) return;

    this.isLoading.set(true);
    try {
      const response = await firstValueFrom(
        this.subscriptionService.createSubscriptionRequest({
          subscription_plan_id: plan.id,
        })
      );

      if (response.success && response.data) {
        // Store the pending request
        this.pendingRequest.set(response.data);
        // Save to localStorage for persistence
        this.savePendingRequestToStorage(response.data);
        this.messageService.add({
          severity: 'success',
          summary: this.translateService.instant('worker_profile.toast_request_submitted'),
          detail: this.translateService.instant(
            'worker_profile.toast_subscription_request_success',
            { planName: plan.name }
          ),
        });
      } else {
        throw new Error(response.message || 'Failed to create subscription request');
      }
    } catch (error: any) {
      // Extract error information - handle different error formats
      const httpError = error.error || error;
      const errorStatus = error.status || httpError?.status || httpError?.statusCode;

      // Try multiple ways to extract the error message
      let errorMessage = '';
      if (typeof httpError === 'string') {
        errorMessage = httpError;
      } else if (httpError?.message) {
        errorMessage = httpError.message;
      } else if (httpError?.error?.message) {
        errorMessage = httpError.error.message;
      } else if (error.message) {
        errorMessage = error.message;
      } else if (typeof httpError === 'object' && httpError !== null) {
        errorMessage = JSON.stringify(httpError);
      }

      const errorText = errorMessage.toLowerCase();

      // Check if it's a duplicate request error (400 Bad Request)
      // The backend returns 400 when there's already a pending request
      // Check the URL to see if it's a subscription request endpoint
      const requestUrl = error.config?.url || error.url || error.message || '';
      const isSubscriptionRequestEndpoint = requestUrl.toString().includes('subscription-requests');

      // If it's a 400 error on subscription-requests endpoint, treat it as pending request
      // (The backend only returns 400 for duplicate/pending requests on this endpoint)
      const isPendingRequestError =
        errorStatus === 400 &&
        (isSubscriptionRequestEndpoint ||
          errorText.includes('pending request') ||
          errorText.includes('already have') ||
          errorText.includes('pending') ||
          errorText.includes('duplicate') ||
          errorText.includes('subscription request'));

      // Log for debugging (only if not a pending request error)
      if (!isPendingRequestError) {
        //console.error('Subscription request error:', error);
      }

      if (isPendingRequestError) {
        // Create a pending request object from the plan they tried to request
        // This allows us to show the pending status even if we can't fetch the actual request
        const pendingRequest = this.createPendingRequestFromPlan(plan);
        this.pendingRequest.set(pendingRequest);
        // Save to localStorage for persistence
        this.savePendingRequestToStorage(pendingRequest);

        // Try to load the actual pending request (in case endpoint exists)
        this.loadPendingRequest()
          .then(() => {
            // If loadPendingRequest succeeded, it will update pendingRequest with real data
            // Otherwise, we keep the one we created above
          })
          .catch(() => {
            // Silently fail - we already have a pending request object
          });

        // Show warning message (not error) - this is expected behavior
        this.messageService.add({
          severity: 'warn',
          summary: this.translateService.instant('worker_profile.toast_request_already_exists'),
          detail:
            errorText ||
            this.translateService.instant('worker_profile.toast_pending_request_exists'),
        });

        // Stop here - don't show error message
        this.isLoading.set(false);
        return;
      }

      // For other errors, show error message
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('worker_profile.toast_request_failed'),
        detail:
          errorText || this.translateService.instant('worker_profile.toast_failed_submit_request'),
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  // Stub methods for commented-out payment dialogs (to prevent template errors)
  // TODO: Uncomment when subscription payments are ready to use
  selectPaymentMethod(method: any): void {
    // Stub - payment methods are commented out
  }

  processPayment(): void {
    // Stub - payment processing is commented out
  }

  // TODO: Uncomment when subscription payments are ready to use
  /*
  // Full implementation of selectPaymentMethod (currently using stub above)
  selectPaymentMethodFull(method: any): void {
    this.selectedPaymentMethod.set(method);
    this.showPaymentMethodDialog.set(false);
    
    // Immediately show the payment form dialog (like the TEST button does)
    this.showPaymentFormDialog.set(true);
    
    // Then handle the API calls in the background
    if (method.id === 'stripe') {
      this.initiateStripePayment();
    } else if (method.id === 'paypal') {
      this.initiatePayPalPayment();
    }
  }

  async initiateStripePayment(): Promise<void> {
    if (!this.selectedPlan()) return;

    this.isLoading.set(true);
    
    try {
      const response = await firstValueFrom(
        this.subscriptionService.createStripePayment(this.selectedPlan()!.id)
      );

      if (response.success && response.data) {
        this.stripeClientSecret.set(response.data.client_secret);
        this.messageService.add({
          severity: 'info',
          summary: this.translateService.instant('worker_profile.toast_stripe_payment'),
          detail: this.translateService.instant('worker_profile.toast_stripe_payment_detail')
        });
      } else {
        throw new Error(response.message || 'Failed to create Stripe payment');
      }
    } catch (error: any) {
      console.error('Stripe payment initiation error:', error);
      
      // Check if it's a subscription conflict error
      if (error.error?.success === false && error.error?.message?.includes('already have an active subscription')) {
        this.messageService.add({
          severity: 'warn',
          summary: this.translateService.instant('worker_profile.toast_already_subscribed'),
          detail: error.error.message
        });
        this.closeDialogs();
        this.loadCurrentSubscription(); // Refresh subscription status
        return;
      }
      
      // For local development, show the form anyway with a mock client secret
      this.stripeClientSecret.set('pi_mock_' + Date.now() + '_secret_mock');
      
      this.messageService.add({
        severity: 'info',
        summary: this.translateService.instant('worker_profile.toast_stripe_payment_demo'),
        detail: this.translateService.instant('worker_profile.toast_stripe_payment_demo_detail')
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  async initiatePayPalPayment(): Promise<void> {
    if (!this.selectedPlan()) return;

    try {
      // Try to create PayPal payment first
      const response = await firstValueFrom(
        this.subscriptionService.createPayPalPayment(this.selectedPlan()!.id)
      );

      if (response.success && response.data) {
        this.paypalApprovalUrl.set(response.data.approval_url);
        this.messageService.add({
          severity: 'info',
          summary: this.translateService.instant('worker_profile.toast_paypal_payment'),
          detail: this.translateService.instant('worker_profile.toast_paypal_payment_detail')
        });
      } else {
        throw new Error(response.message || 'Failed to create PayPal payment');
      }
    } catch (error: any) {
      console.error('PayPal payment initiation error:', error);
      
      // Check if it's a subscription conflict error
      if (error.error?.success === false && error.error?.message?.includes('already have an active subscription')) {
        this.messageService.add({
          severity: 'warn',
          summary: this.translateService.instant('worker_profile.toast_already_subscribed'),
          detail: error.error.message
        });
        this.closeDialogs();
        this.loadCurrentSubscription(); // Refresh subscription status
        return;
      }
      
      // For local development, show the form anyway
      this.messageService.add({
        severity: 'info',
        summary: this.translateService.instant('worker_profile.toast_paypal_payment_demo'),
        detail: this.translateService.instant('worker_profile.toast_paypal_payment_demo_detail')
      });
    }
  }

  // TODO: Uncomment when subscription payments are ready to use
  /*
  // Full implementation of processPayment (currently using stub above)
  async processPaymentFull(): Promise<void> {
    // Guard against automatic submission
    if (!this.selectedPaymentMethod() || !this.selectedPlan()) {
      return;
    }

    // Additional guard - check if form is empty (automatic submission)
    const formValue = this.paymentForm.value;
    const isEmpty = !formValue.email && !formValue.cardNumber && !formValue.cardholderName;
    if (isEmpty) {
      return;
    }

    const paymentMethod = this.selectedPaymentMethod()?.id;
    
    if (paymentMethod === 'stripe') {
      await this.processStripePayment();
    } else if (paymentMethod === 'paypal') {
      await this.processPayPalPayment();
    } else {
      console.error('Unknown payment method:', paymentMethod);
      this.messageService.add({
        severity: 'error',
        summary: 'Payment Error',
        detail: 'Unknown payment method selected'
      });
    }
  }
  */

  // TODO: Uncomment when subscription payments are ready to use
  /*
  async processStripePayment(): Promise<void> {
    // Validate card details
    const cardNumber = this.paymentForm.get('cardNumber')?.value;
    const expiryDate = this.paymentForm.get('expiryDate')?.value;
    const cvv = this.paymentForm.get('cvv')?.value;
    const cardholderName = this.paymentForm.get('cardholderName')?.value;
    
    if (!cardNumber || cardNumber.length < 13) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please enter a valid card number'
      });
      return;
    }

    if (!expiryDate || !/^(0[1-9]|1[0-2])\/\d{2}$/.test(expiryDate)) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please enter a valid expiry date (MM/YY)'
      });
      return;
    }

    if (!cvv || cvv.length < 3) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please enter a valid CVV'
      });
      return;
    }

    if (!cardholderName) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: 'Please enter the cardholder name'
      });
      return;
    }

    // This would integrate with Stripe.js in a real implementation
    // For now, we'll simulate the payment process
    this.isLoading.set(true);
    
    try {
      // In a real implementation, you would:
      // 1. Use Stripe.js to collect card details
      // 2. Confirm the payment intent with the client secret
      // 3. Handle the webhook confirmation
      
      // Simulate payment processing
      await new Promise(resolve => setTimeout(resolve, 2000));
      
      this.messageService.add({
        severity: 'success',
        summary: 'Payment Successful',
        detail: `Successfully subscribed to ${this.selectedPlan()?.name} plan!`
      });

      this.closeDialogs();
      this.resetForms();
      
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Payment Failed',
        detail: 'Payment could not be processed. Please try again.'
      });
    } finally {
      this.isLoading.set(false);
    }
  }
  */

  private isValidEmail(email: string): boolean {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
  }

  closeDialogs(): void {
    this.showPaymentMethodDialog.set(false);
    this.showPaymentFormDialog.set(false);
    this.selectedPlan.set(null);
    this.selectedPaymentMethod.set(null);
    this.stripeClientSecret.set(null);
    this.paypalApprovalUrl.set(null);
  }

  onPaymentFormDialogHide(): void {
    // Only close if user explicitly closes it (clicking X or clicking outside)
    // Don't close if it's being opened programmatically
    this.showPaymentFormDialog.set(false);
  }

  onPaymentMethodDialogHide(): void {
    // Only close the payment method dialog, don't affect the payment form dialog
    this.showPaymentMethodDialog.set(false);
  }

  resetForms(): void {
    this.paymentForm.reset();
  }

  getBadgeSeverity(
    plan: SubscriptionPlan
  ): 'success' | 'warning' | 'info' | 'danger' | 'secondary' | 'contrast' {
    return plan.name.toLowerCase() === 'platinum' ? 'success' : 'warning';
  }

  getBadgeValue(plan: SubscriptionPlan): string {
    return plan.name.toLowerCase() === 'platinum' ? 'POPULAR' : 'FEATURED';
  }

  // TEST METHOD
  // testShowDialog(): void {
  //   this.showPaymentFormDialog.set(true);
  //
  //   // Set some test data
  //   this.selectedPlan.set({ id: 1, name: 'Test Plan', price: 99 } as any);
  //   this.selectedPaymentMethod.set({ id: 'stripe', name: 'Test Payment' });
  // }

  // Subscription Status Methods
  getCurrentSubscriptionPlan(): SubscriptionPlan | null {
    const subscription = this.currentSubscription();
    return subscription?.subscription_plan || null;
  }

  getSubscriptionStatus(): string {
    const subscription = this.currentSubscription();
    if (!subscription) return 'Not Subscribed';

    if (subscription.status === 'active' && new Date(subscription.expires_at) > new Date()) {
      return 'Active';
    } else if (subscription.status === 'cancelled') {
      return 'Cancelled';
    } else if (new Date(subscription.expires_at) <= new Date()) {
      return 'Expired';
    }

    return subscription.status;
  }

  getSubscriptionExpiryDate(): string {
    const subscription = this.currentSubscription();
    if (!subscription) return '';

    return new Date(subscription.expires_at).toLocaleDateString();
  }

  getDaysRemaining(): number {
    const subscription = this.currentSubscription();
    if (!subscription || subscription.status !== 'active') return 0;

    const expiryDate = new Date(subscription.expires_at);
    const now = new Date();
    const diffTime = expiryDate.getTime() - now.getTime();
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));

    return Math.max(0, diffDays);
  }

  // Load pending request from localStorage (persists across page refreshes)
  loadPendingRequestFromStorage(): void {
    try {
      const stored = localStorage.getItem('pending_subscription_request');
      if (stored) {
        const pending = JSON.parse(stored);
        // Only restore if it's still pending (not approved/rejected)
        if (pending && pending.status === 'pending') {
          this.pendingRequest.set(pending);
        } else {
          // Clear if status changed
          localStorage.removeItem('pending_subscription_request');
          this.pendingRequest.set(null);
        }
      }
    } catch (error) {
      // console.error('Error loading pending request from storage:', error);
      localStorage.removeItem('pending_subscription_request');
    }
  }

  // Save pending request to localStorage
  savePendingRequestToStorage(request: SubscriptionRequest | null): void {
    try {
      if (request && request.status === 'pending') {
        localStorage.setItem('pending_subscription_request', JSON.stringify(request));
      } else {
        localStorage.removeItem('pending_subscription_request');
      }
    } catch (error) {
      // console.error('Error saving pending request to storage:', error);
    }
  }

  async loadPendingRequest(): Promise<void> {
    try {
      const response = await firstValueFrom(this.subscriptionService.getMySubscriptionRequests());
      if (response.success && response.data && response.data.length > 0) {
        // Find the most recent pending or rejected request (prioritize pending)
        const pending = response.data.find((req) => req.status === 'pending');
        const rejected = response.data.find((req) => req.status === 'rejected');

        if (pending) {
          this.pendingRequest.set(pending);
          this.savePendingRequestToStorage(pending);
        } else if (rejected) {
          // Show rejected request so user can see the rejection status
          this.pendingRequest.set(rejected);
          this.savePendingRequestToStorage(rejected);
        } else {
          // No pending or rejected request found - clear storage if subscription is active
          if (this.isSubscribed()) {
            this.pendingRequest.set(null);
            this.savePendingRequestToStorage(null);
          }
        }
      } else {
        // No requests found - clear if subscription is active
        if (this.isSubscribed()) {
          this.pendingRequest.set(null);
          this.savePendingRequestToStorage(null);
        }
      }
    } catch (error: any) {
      // If endpoint doesn't exist (404/403) or other error, use stored value
      // Keep existing value from storage
    }
  }

  // Start polling to check if pending request was approved/rejected
  startPendingRequestPolling(): void {
    // Check every 30 seconds if there's a pending request
    this.pendingRequestCheckInterval = setInterval(() => {
      if (this.hasPendingRequest() || this.hasRejectedRequest()) {
        // Reload request status to check if it was approved/rejected
        this.loadPendingRequest();
        // Reload subscription to check if it was approved
        this.loadCurrentSubscription();
        // If subscription is now active, clear pending request
        if (this.isSubscribed()) {
          this.pendingRequest.set(null);
          this.savePendingRequestToStorage(null);
        }
      }
    }, 30000); // 30 seconds
  }

  // Create a pending request object from plan when we get a 400 error
  private createPendingRequestFromPlan(plan: SubscriptionPlan): SubscriptionRequest {
    return {
      id: 0, // Unknown ID
      user_id: 0, // Will be set by backend
      subscription_plan_id: plan.id,
      status: 'pending',
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString(),
      subscription_plan: plan,
    } as SubscriptionRequest;
  }

  shouldShowSubscribeButton(plan: SubscriptionPlan): boolean {
    // Don't show subscribe button if user is already subscribed
    if (this.isSubscribed()) return false;

    // Don't show subscribe button for the plan they're already subscribed to
    const currentPlan = this.getCurrentSubscriptionPlan();
    if (currentPlan && currentPlan.id === plan.id) return false;

    // Show button even if there's a pending request (it will be disabled)
    // The pending status will be shown in the else block
    return true;
  }

  hasPendingRequestForPlan(plan: SubscriptionPlan): boolean {
    const pending = this.pendingRequest();
    if (!pending) return false;
    return pending.subscription_plan?.id === plan.id || pending.subscription_plan_id === plan.id;
  }

  hasRejectedRequestForPlan(plan: SubscriptionPlan): boolean {
    const rejected = this.pendingRequest();
    if (!rejected || rejected.status !== 'rejected') return false;
    return rejected.subscription_plan?.id === plan.id || rejected.subscription_plan_id === plan.id;
  }

  getSubscribeButtonText(plan: SubscriptionPlan): string {
    if (this.isSubscribed()) {
      return this.translateService.instant('worker_profile.subscription_already_subscribed');
    }

    if (this.hasPendingRequest()) {
      const pendingPlan = this.pendingRequest()?.subscription_plan;
      if (pendingPlan && pendingPlan.id === plan.id) {
        return this.translateService.instant('worker_profile.subscription_request_pending');
      }
      return this.translateService.instant('worker_profile.subscription_has_pending_request');
    }

    const currentPlan = this.getCurrentSubscriptionPlan();
    if (currentPlan && currentPlan.id === plan.id) {
      return this.translateService.instant('worker_profile.subscription_current_plan');
    }

    return this.translateService.instant('dashboard.request_subscription');
  }

  getSubscribeButtonSeverity(
    plan: SubscriptionPlan
  ): 'success' | 'warning' | 'info' | 'danger' | 'secondary' | 'contrast' {
    if (this.isSubscribed()) {
      return 'success';
    }

    const currentPlan = this.getCurrentSubscriptionPlan();
    if (currentPlan && currentPlan.id === plan.id) {
      return 'info';
    }

    return 'secondary';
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
          this.loadCurrentSubscription();
          this.messageService.add({
            severity: 'info',
            summary: 'Payment Processing',
            detail: 'Your payment is being processed. Redirecting to dashboard...',
            life: 3000,
          });

          // Redirect to dashboard after showing message
          setTimeout(() => {
            this.router.navigate(['/en/worker/dashboard']);
          }, 2000);
        }
      } else if (paymentStatus === 'cancel') {
        // Payment cancelled - clean up stored data
        sessionStorage.removeItem('nomod_payment_link_id');
        sessionStorage.removeItem('nomod_payment_plan_id');

        this.messageService.add({
          severity: 'error',
          summary: 'Payment Issue',
          detail:
            'We encountered an issue processing your payment. Please verify your payment details and try again.',
          life: 6000,
        });

        // Redirect to dashboard after showing message
        setTimeout(() => {
          this.router.navigate(['/en/worker/dashboard']);
        }, 2000);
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
   * Confirm Nomod payment and reload subscription
   * The backend callback already creates the subscription, so we just need to reload it
   */
  private async confirmNomodPayment(checkoutId: string, planId: number): Promise<void> {
    try {
      // The backend callback (nomodCallback) already created the subscription
      // We just need to reload the subscription status
      await this.loadCurrentSubscription();

      // Check if subscription was created
      if (this.isSubscribed()) {
        // Payment confirmed and subscription created
        this.messageService.add({
          severity: 'success',
          summary: 'Payment Successful',
          detail: 'Your payment was processed successfully. Your subscription is now active.',
          life: 5000,
        });

        // Clean up stored data
        sessionStorage.removeItem('nomod_payment_link_id');
        sessionStorage.removeItem('nomod_payment_plan_id');

        // Clear any pending request since subscription is now active
        this.pendingRequest.set(null);
        this.savePendingRequestToStorage(null);

        // Redirect to dashboard after showing success message
        setTimeout(() => {
          this.router.navigate(['/en/worker/dashboard']);
        }, 2000); // Wait 2 seconds to show success message before redirecting
      } else {
        // Subscription not found - might still be processing
        this.messageService.add({
          severity: 'info',
          summary: 'Payment Processing',
          detail: 'Your payment is being processed. Please wait a moment and refresh the page.',
          life: 5000,
        });
      }
    } catch (error: any) {
      // Log error but don't show to user (subscription might have been created via webhook)
      console.error('Error loading subscription after payment:', error);

      // Still clean up stored data
      sessionStorage.removeItem('nomod_payment_link_id');
      sessionStorage.removeItem('nomod_payment_plan_id');

      // Try to reload subscription one more time
      setTimeout(() => {
        this.loadCurrentSubscription();
      }, 2000);
    }
  }
}
