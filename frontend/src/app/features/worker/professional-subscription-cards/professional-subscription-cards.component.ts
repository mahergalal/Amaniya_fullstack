import { Component, OnInit, OnDestroy, signal, computed } from '@angular/core';
import { CommonModule } from '@angular/common';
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

// Models
import { SubscriptionPlan, UserSubscription, SubscriptionRequest } from '../../../core/models/subscription.model';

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
    TranslateModule
  ],
  providers: [MessageService],
  templateUrl: './professional-subscription-cards.component.html',
  styleUrl: './professional-subscription-cards.component.scss'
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
  
  isSubscribed = computed(() => {
    const subscription = this.currentSubscription();
    return subscription && subscription.status === 'active' && new Date(subscription.expires_at) > new Date();
  });
  hasPendingRequest = computed(() => {
    return this.pendingRequest() !== null && this.pendingRequest()?.status === 'pending';
  });

  // Form
  paymentForm: FormGroup;

  // Payment methods
  paymentMethods = [
    {
      id: 'stripe',
      name: 'Visa / MasterCard',
      icon: 'pi pi-credit-card',
      description: 'Pay securely with Stripe'
    },
    {
      id: 'paypal',
      name: 'PayPal',
      icon: 'pi pi-paypal',
      description: 'Pay securely with PayPal'
    }
  ];

  constructor(
    private fb: FormBuilder,
    private subscriptionService: SubscriptionService,
    private apiService: ApiService,
    private messageService: MessageService,
    private translateService: TranslateService
  ) {
    this.paymentForm = this.fb.group({
      email: ['', [Validators.email]],
      confirmEmail: ['', [Validators.email]],
      cardNumber: [''],
      expiryDate: [''],
      cvv: [''],
      cardholderName: ['']
    });
  }

  ngOnInit(): void {
    this.loadPlans();
    this.loadCurrentSubscription();
    this.loadPendingRequestFromStorage();
    this.loadPendingRequest();
    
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
        detail: this.translateService.instant('worker_profile.toast_failed_load_plans')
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
        console.log('Current subscription loaded:', response.data);
        
        // If subscription is now active, clear pending request (it was approved)
        if (this.isSubscribed()) {
          this.pendingRequest.set(null);
          this.savePendingRequestToStorage(null);
        }
      } else {
        console.log('No active subscription found');
        this.currentSubscription.set(null);
      }
    } catch (error: any) {
      // Check if error is a 401 (session expired) - don't log or show error
      // The error interceptor will handle clearing auth and redirecting
      const httpError = error?.error || error;
      const isUnauthorized = httpError?.status === 401;
      
      if (!isUnauthorized) {
        console.error('Error loading current subscription:', error);
        // Only show error message for non-auth errors
        this.messageService.add({
          severity: 'error',
          summary: this.translateService.instant('common.error'),
          detail: this.translateService.instant('worker_profile.toast_failed_load_subscription')
        });
      }
      this.currentSubscription.set(null);
    }
  }

  selectPlan(plan: SubscriptionPlan): void {
    // Check if user is already subscribed
    if (this.isSubscribed()) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('worker_profile.toast_already_subscribed'),
        detail: this.translateService.instant('worker_profile.toast_already_subscribed_detail')
      });
      return;
    }

    // Check if there's a pending request
    if (this.hasPendingRequest()) {
      this.messageService.add({
        severity: 'warn',
        summary: this.translateService.instant('worker_profile.toast_request_already_exists'),
        detail: this.translateService.instant('worker_profile.toast_pending_request_exists')
      });
      return;
    }

    // Create subscription request instead of opening payment dialog
    this.createSubscriptionRequest(plan);
  }

  async createSubscriptionRequest(plan: SubscriptionPlan): Promise<void> {
    if (!plan) return;

    this.isLoading.set(true);
    try {
      const response = await firstValueFrom(
        this.subscriptionService.createSubscriptionRequest({
          subscription_plan_id: plan.id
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
          detail: this.translateService.instant('worker_profile.toast_subscription_request_success', { planName: plan.name })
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
      const isPendingRequestError = errorStatus === 400 && (
        isSubscriptionRequestEndpoint ||
        errorText.includes('pending request') ||
        errorText.includes('already have') ||
        errorText.includes('pending') ||
        errorText.includes('duplicate') ||
        errorText.includes('subscription request')
      );

      // Log for debugging (only if not a pending request error)
      if (!isPendingRequestError) {
        console.error('Subscription request error:', error);
      } else {
        console.log('Pending request detected (400 error):', errorMessage);
      }

      if (isPendingRequestError) {
        // Create a pending request object from the plan they tried to request
        // This allows us to show the pending status even if we can't fetch the actual request
        const pendingRequest = this.createPendingRequestFromPlan(plan);
        this.pendingRequest.set(pendingRequest);
        // Save to localStorage for persistence
        this.savePendingRequestToStorage(pendingRequest);
        
        // Try to load the actual pending request (in case endpoint exists)
        this.loadPendingRequest().then(() => {
          // If loadPendingRequest succeeded, it will update pendingRequest with real data
          // Otherwise, we keep the one we created above
        }).catch(() => {
          // Silently fail - we already have a pending request object
        });
        
        // Show warning message (not error) - this is expected behavior
        this.messageService.add({
          severity: 'warn',
          summary: this.translateService.instant('worker_profile.toast_request_already_exists'),
          detail: errorText || this.translateService.instant('worker_profile.toast_pending_request_exists')
        });
        
        // Stop here - don't show error message
        this.isLoading.set(false);
        return;
      }
      
      // For other errors, show error message
      this.messageService.add({
        severity: 'error',
        summary: this.translateService.instant('worker_profile.toast_request_failed'),
        detail: errorText || this.translateService.instant('worker_profile.toast_failed_submit_request')
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  // Stub methods for commented-out payment dialogs (to prevent template errors)
  // TODO: Uncomment when subscription payments are ready to use
  selectPaymentMethod(method: any): void {
    // Stub - payment methods are commented out
    console.log('Payment methods are disabled - using subscription requests instead');
  }

  processPayment(): void {
    // Stub - payment processing is commented out
    console.log('Payment processing is disabled - using subscription requests instead');
  }

  // TODO: Uncomment when subscription payments are ready to use
  /*
  // Full implementation of selectPaymentMethod (currently using stub above)
  selectPaymentMethodFull(method: any): void {
    console.log('Payment method selected:', method);
    this.selectedPaymentMethod.set(method);
    this.showPaymentMethodDialog.set(false);
    
    // Immediately show the payment form dialog (like the TEST button does)
    console.log('TEST: Force showing payment form dialog...');
    console.log('Before setting dialog visible - showPaymentFormDialog:', this.showPaymentFormDialog());
    this.showPaymentFormDialog.set(true);
    console.log('After setting dialog visible - showPaymentFormDialog:', this.showPaymentFormDialog());
    
    // Then handle the API calls in the background
    if (method.id === 'stripe') {
      console.log('Calling initiateStripePayment...');
      this.initiateStripePayment();
    } else if (method.id === 'paypal') {
      console.log('Calling initiatePayPalPayment...');
      this.initiatePayPalPayment();
    }
  }

  async initiateStripePayment(): Promise<void> {
    if (!this.selectedPlan()) return;

    console.log('Initiating Stripe payment for plan:', this.selectedPlan()?.name);
    this.isLoading.set(true);
    
    try {
      const response = await firstValueFrom(
        this.subscriptionService.createStripePayment(this.selectedPlan()!.id)
      );

      console.log('Stripe API response:', response);

      if (response.success && response.data) {
        this.stripeClientSecret.set(response.data.client_secret);
        console.log('Stripe client secret set:', this.stripeClientSecret());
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
      console.log('Stripe client secret set (demo):', this.stripeClientSecret());
      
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

    console.log('Initiating PayPal payment for plan:', this.selectedPlan()?.name);

    try {
      // Try to create PayPal payment first
      const response = await firstValueFrom(
        this.subscriptionService.createPayPalPayment(this.selectedPlan()!.id)
      );

      console.log('PayPal API response:', response);

      if (response.success && response.data) {
        this.paypalApprovalUrl.set(response.data.approval_url);
        console.log('PayPal approval URL set:', this.paypalApprovalUrl());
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
      console.log('PayPal payment form dialog should be visible now (demo mode)');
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
    console.log('🚨 FORM SUBMITTED! Processing payment...', {
      paymentMethod: this.selectedPaymentMethod()?.id,
      plan: this.selectedPlan()?.name,
      formValue: this.paymentForm.value,
      timestamp: new Date().toISOString()
    });

    // Add stack trace to see where this is being called from
    console.trace('Stack trace for processPayment call:');

    // Guard against automatic submission
    if (!this.selectedPaymentMethod() || !this.selectedPlan()) {
      console.log('🚨 GUARD: Preventing automatic submission - missing payment method or plan');
      console.log('Selected payment method:', this.selectedPaymentMethod());
      console.log('Selected plan:', this.selectedPlan());
      return;
    }

    // Additional guard - check if form is empty (automatic submission)
    const formValue = this.paymentForm.value;
    const isEmpty = !formValue.email && !formValue.cardNumber && !formValue.cardholderName;
    if (isEmpty) {
      console.log('🚨 GUARD: Preventing automatic submission - form is empty');
      console.log('Form value:', formValue);
      return;
    }

    console.log('✅ FORM SUBMISSION APPROVED - Processing payment...');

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
    console.log('Processing Stripe payment...');
    
    // Validate card details
    const cardNumber = this.paymentForm.get('cardNumber')?.value;
    const expiryDate = this.paymentForm.get('expiryDate')?.value;
    const cvv = this.paymentForm.get('cvv')?.value;
    const cardholderName = this.paymentForm.get('cardholderName')?.value;
    
    console.log('Card details:', { cardNumber, expiryDate, cvv, cardholderName });
    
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

    console.log('Card validation passed, processing payment...');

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
    console.log('🚨 CLOSE DIALOGS CALLED!', {
      showPaymentMethodDialog: this.showPaymentMethodDialog(),
      showPaymentFormDialog: this.showPaymentFormDialog(),
      timestamp: new Date().toISOString()
    });
    
    // Add stack trace to see where this is being called from
    console.trace('Stack trace for closeDialogs call:');
    
    this.showPaymentMethodDialog.set(false);
    this.showPaymentFormDialog.set(false);
    this.selectedPlan.set(null);
    this.selectedPaymentMethod.set(null);
    this.stripeClientSecret.set(null);
    this.paypalApprovalUrl.set(null);
  }

  onPaymentFormDialogHide(): void {
    console.log('🚨 PAYMENT FORM DIALOG HIDE EVENT!', {
      showPaymentFormDialog: this.showPaymentFormDialog(),
      timestamp: new Date().toISOString()
    });
    
    // Only close if user explicitly closes it (clicking X or clicking outside)
    // Don't close if it's being opened programmatically
    this.showPaymentFormDialog.set(false);
  }

  onPaymentMethodDialogHide(): void {
    console.log('🚨 PAYMENT METHOD DIALOG HIDE EVENT!', {
      showPaymentMethodDialog: this.showPaymentMethodDialog(),
      timestamp: new Date().toISOString()
    });
    
    // Only close the payment method dialog, don't affect the payment form dialog
    this.showPaymentMethodDialog.set(false);
  }

  resetForms(): void {
    this.paymentForm.reset();
  }

  getBadgeSeverity(plan: SubscriptionPlan): "success" | "warning" | "info" | "danger" | "secondary" | "contrast" {
    return plan.name.toLowerCase() === 'platinum' ? 'success' : 'warning';
  }

  getBadgeValue(plan: SubscriptionPlan): string {
    return plan.name.toLowerCase() === 'platinum' ? 'POPULAR' : 'FEATURED';
  }

  // TEST METHOD
  // testShowDialog(): void {
  //   console.log('TEST: Manual dialog trigger');
  //   console.log('Before - showPaymentFormDialog:', this.showPaymentFormDialog());
  //   this.showPaymentFormDialog.set(true);
  //   console.log('After - showPaymentFormDialog:', this.showPaymentFormDialog());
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
      console.error('Error loading pending request from storage:', error);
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
      console.error('Error saving pending request to storage:', error);
    }
  }

  async loadPendingRequest(): Promise<void> {
    try {
      const response = await firstValueFrom(this.subscriptionService.getMySubscriptionRequests());
      if (response.success && response.data && response.data.length > 0) {
        // Find the first pending request
        const pending = response.data.find(req => req.status === 'pending');
        if (pending) {
          this.pendingRequest.set(pending);
          this.savePendingRequestToStorage(pending);
        } else {
          // No pending request found - clear storage if subscription is active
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
      console.log('Could not load pending requests (endpoint may not exist):', error);
      // Keep existing value from storage
    }
  }

  // Start polling to check if pending request was approved/rejected
  startPendingRequestPolling(): void {
    // Check every 30 seconds if there's a pending request
    this.pendingRequestCheckInterval = setInterval(() => {
      if (this.hasPendingRequest()) {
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
      subscription_plan: plan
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
    return pending !== null && pending.status === 'pending' && pending.subscription_plan?.id === plan.id;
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

  getSubscribeButtonSeverity(plan: SubscriptionPlan): "success" | "warning" | "info" | "danger" | "secondary" | "contrast" {
    if (this.isSubscribed()) {
      return 'success';
    }
    
    const currentPlan = this.getCurrentSubscriptionPlan();
    if (currentPlan && currentPlan.id === plan.id) {
      return 'info';
    }
    
    return 'secondary';
  }
}
