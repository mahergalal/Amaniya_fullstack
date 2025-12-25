import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, ReactiveFormsModule, FormBuilder, FormGroup, Validators } from '@angular/forms';
import { firstValueFrom } from 'rxjs';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { DialogModule } from 'primeng/dialog';
import { InputTextModule } from 'primeng/inputtext';
import { DropdownModule } from 'primeng/dropdown';
import { TagModule } from 'primeng/tag';
import { MessageService } from 'primeng/api';
import { SubscriptionService } from '../../../core/services/subscription.service';
import { SubscriptionPlan } from '../../../core/models/subscription.model';
import { ApiService } from '../../../core/services/api.service';

interface PaymentMethod {
  id: string;
  name: string;
  icon: string;
  description: string;
}

@Component({
  selector: 'app-subscription-cards',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    ReactiveFormsModule,
    CardModule,
    ButtonModule,
    DialogModule,
    InputTextModule,
    DropdownModule,
    TagModule
  ],
  templateUrl: './subscription-cards.component.html',
  styleUrls: ['./subscription-cards.component.scss', './payment-dialog-styles.scss'],
  providers: [MessageService]
})
export class SubscriptionCardsComponent implements OnInit {
  private subscriptionService = inject(SubscriptionService);
  private apiService = inject(ApiService);
  private fb = inject(FormBuilder);
  private messageService = inject(MessageService);

  // Signals
  isLoading = signal(false);
  plans = signal<SubscriptionPlan[]>([]);
  selectedPlan = signal<SubscriptionPlan | null>(null);
  selectedPaymentMethod = signal<PaymentMethod | null>(null);

  // Dialog states
  showPaymentMethodDialog = signal(false);
  showPaymentFormDialog = signal(false);

  // Forms
  paymentForm: FormGroup;

  // Payment methods
  paymentMethods: PaymentMethod[] = [
    {
      id: 'visa',
      name: 'Credit/Debit Card',
      icon: 'pi pi-credit-card',
      description: 'Pay with Visa, MasterCard, or other cards'
    },
    {
      id: 'paypal',
      name: 'PayPal',
      icon: 'pi pi-paypal',
      description: 'Pay securely with PayPal'
    }
  ];

  constructor() {
    this.paymentForm = this.fb.group({
      cardNumber: [''],
      expiryDate: [''],
      cvv: [''],
      cardholderName: [''],
      email: ['']
    });
  }

  ngOnInit(): void {
    this.loadPlans();
    this.setupFormatters();
  }

  setupFormatters(): void {
    // Card number - only allow digits
    this.paymentForm.get('cardNumber')?.valueChanges.subscribe(value => {
      if (value) {
        const digitsOnly = value.replace(/\D/g, '');
        if (digitsOnly !== value) {
          this.paymentForm.get('cardNumber')?.setValue(digitsOnly, { emitEvent: false });
        }
      }
    });

    // CVV - only allow digits
    this.paymentForm.get('cvv')?.valueChanges.subscribe(value => {
      if (value) {
        const digitsOnly = value.replace(/\D/g, '');
        if (digitsOnly !== value) {
          this.paymentForm.get('cvv')?.setValue(digitsOnly, { emitEvent: false });
        }
      }
    });

    // Format expiry date as MM/YY with auto-formatting
    this.paymentForm.get('expiryDate')?.valueChanges.subscribe(value => {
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
        }
        else if (cleaned.length >= 2) {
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
    this.isLoading.set(true);
    try {
      const response = await firstValueFrom(this.subscriptionService.getActivePlans());
      if (response.success && response.data) {
        this.plans.set(response.data);
      }
    } catch (error) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to load subscription plans'
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  selectPlan(plan: SubscriptionPlan): void {
    this.selectedPlan.set(plan);
    this.showPaymentMethodDialog.set(true);
  }

  selectPaymentMethod(method: PaymentMethod): void {
    this.selectedPaymentMethod.set(method);
    this.showPaymentMethodDialog.set(false);
    this.showPaymentFormDialog.set(true);
  }

  async processPayment(): Promise<void> {
    // Validate based on payment method
    const paymentMethod = this.selectedPaymentMethod()?.id;
    const formValue = this.paymentForm.value;
    
    let isValid = true;
    let errorMessage = '';

    if (paymentMethod === 'visa') {
      // Validate credit card fields (remove spaces for validation)
      const cardNumber = formValue.cardNumber?.replace(/\s/g, '') || '';
      if (!cardNumber || cardNumber.length < 13 || cardNumber.length > 19) {
        isValid = false;
        errorMessage = 'Please enter a valid card number';
      } else if (!formValue.expiryDate || !/^(0[1-9]|1[0-2])\/\d{2}$/.test(formValue.expiryDate)) {
        isValid = false;
        errorMessage = 'Please enter a valid expiry date (MM/YY)';
      } else if (!formValue.cvv || formValue.cvv.length !== 3) {
        isValid = false;
        errorMessage = 'Please enter a valid 3-digit CVV';
      } else if (!formValue.cardholderName) {
        isValid = false;
        errorMessage = 'Please enter the cardholder name';
      }
    } else if (paymentMethod === 'paypal') {
      // Validate PayPal fields
      if (!formValue.email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formValue.email)) {
        isValid = false;
        errorMessage = 'Please enter a valid email address';
      }
    }

    if (!isValid) {
      this.messageService.add({
        severity: 'warn',
        summary: 'Validation Error',
        detail: errorMessage
      });
      return;
    }

    this.isLoading.set(true);
    try {
      // Prepare payment data based on payment method
      const paymentMethod = this.selectedPaymentMethod()?.id;
      const formValue = this.paymentForm.value;
      
      let paymentDataToSend: any = {};
      
      if (paymentMethod === 'visa') {
        paymentDataToSend = {
          card_number: formValue.cardNumber?.replace(/\s/g, '') || '',
          expiry_date: formValue.expiryDate,
          cvv: formValue.cvv,
          cardholder_name: formValue.cardholderName
        };
      } else if (paymentMethod === 'paypal') {
        paymentDataToSend = {
          email: formValue.email
        };
      }

      const paymentData = {
        subscription_plan_id: this.selectedPlan()?.id,
        payment_method: this.selectedPaymentMethod()?.id,
        payment_data: paymentDataToSend
      };


      const response = await firstValueFrom(this.apiService.post('/payments/process', paymentData));
      
      if (response.success) {
        this.messageService.add({
          severity: 'success',
          summary: 'Payment Successful',
          detail: `Successfully subscribed to ${this.selectedPlan()?.name} plan!`
        });

        this.closeDialogs();
        this.resetForms();
      } else {
        throw new Error(response.message || 'Payment failed');
      }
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

  closeDialogs(): void {
    this.showPaymentMethodDialog.set(false);
    this.showPaymentFormDialog.set(false);
  }

  resetForms(): void {
    this.paymentForm.reset();
    this.selectedPlan.set(null);
    this.selectedPaymentMethod.set(null);
  }

  getPlanBadgeSeverity(priority: number): "success" | "info" | "warning" | "danger" | "secondary" | "contrast" | undefined {
    if (priority >= 100) return 'success';
    if (priority >= 50) return 'warning';
    return 'info';
  }

  getPlanBadgeValue(priority: number): string {
    if (priority >= 100) return 'Premium';
    if (priority >= 50) return 'Popular';
    return 'Standard';
  }

  formatPrice(price: number): string {
    return new Intl.NumberFormat('en-US', {
      style: 'currency',
      currency: 'USD'
    }).format(price);
  }

  formatDuration(months: number): string {
    return months === 1 ? '1 Month' : `${months} Months`;
  }
}