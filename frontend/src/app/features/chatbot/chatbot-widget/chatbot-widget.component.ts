import { Component, OnInit, OnDestroy, signal, inject, ViewChild, ElementRef } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ButtonModule } from 'primeng/button';
import { DialogModule } from 'primeng/dialog';
import { InputTextModule } from 'primeng/inputtext';
import { ScrollPanelModule } from 'primeng/scrollpanel';
import { TooltipModule } from 'primeng/tooltip';
import { Subscription } from 'rxjs';
import {
  ChatbotService,
  ChatbotMessage,
  ChatbotSession,
} from '../../../core/services/chatbot.service';
import { AuthService } from '../../../core/services/auth.service';
import { WorkerProfileService } from '../../../core/services/worker-profile.service';
import { MessageService } from 'primeng/api';
import { ToastModule } from 'primeng/toast';
import { environment } from '../../../../environments/environment';

@Component({
  selector: 'app-chatbot-widget',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    ButtonModule,
    DialogModule,
    InputTextModule,
    ScrollPanelModule,
    TooltipModule,
    ToastModule,
  ],
  template: `
    <!-- Floating Chatbot Button -->
    @if (isWorker() && isAuthenticated()) {
    <button
      pButton
      type="button"
      icon="pi pi-comments"
      [label]="hasUnreadMessages() ? 'New Messages' : 'Chat Assistant'"
      (click)="toggleChat()"
      [class]="'chatbot-button ' + (isOpen() ? 'active' : '')"
      [pTooltip]="'Complete your profile with AI assistance'"
      tooltipPosition="left"
    ></button>
    }

    <!-- Chatbot Dialog -->
    <p-dialog
      [visible]="isOpen()"
      (visibleChange)="isOpen.set($event)"
      [modal]="false"
      [draggable]="true"
      [resizable]="true"
      [style]="{ width: '400px', height: '600px' }"
      [position]="'bottomright'"
      [styleClass]="'chatbot-dialog'"
      [closable]="true"
      (onHide)="onDialogClose()"
    >
      <ng-template pTemplate="header">
        <div class="chatbot-header">
          <div class="flex items-center gap-2">
            <i class="pi pi-comments text-blue-600"></i>
            <span class="font-semibold">Profile Assistant</span>
          </div>
          <div class="flex items-center gap-2">
            @if (isLoading()) {
            <i class="pi pi-spin pi-spinner text-blue-600"></i>
            }
            <button
              pButton
              type="button"
              icon="pi pi-refresh"
              class="p-button-text p-button-rounded p-button-sm"
              [disabled]="isLoading()"
              pTooltip="Restart conversation"
              tooltipPosition="bottom"
              (click)="restartConversation()"
            ></button>
          </div>
        </div>
      </ng-template>

      <div class="chatbot-content">
        <!-- Messages Container -->
        <div class="messages-container" #messagesContainer>
          @if (messages().length === 0 && !isLoading()) {
          <div class="welcome-message">
            <i class="pi pi-info-circle text-blue-600 text-2xl mb-2"></i>
            <p class="text-sm text-gray-600">I'll help you complete your profile step by step!</p>
          </div>
          } @for (message of messages(); track $index) {
          <div
            class="message"
            [class.user-message]="message.role === 'user'"
            [class.assistant-message]="message.role === 'assistant'"
          >
            <div class="message-content">
              {{ message.content }}
            </div>
            @if (message.timestamp) {
            <div class="message-time">
              {{ formatTime(message.timestamp) }}
            </div>
            }
          </div>
          } @if (isLoading()) {
          <div class="message assistant-message">
            <div class="message-content typing-indicator">
              <span></span>
              <span></span>
              <span></span>
            </div>
          </div>
          }
        </div>

        <!-- Input Area -->
        <div class="input-area">
          <input
            #messageInput
            pInputText
            type="text"
            [(ngModel)]="currentMessage"
            (keyup.enter)="sendMessage()"
            placeholder="Type your message..."
            [disabled]="isLoading() || isCompleted()"
            class="message-input"
          />
          <button
            pButton
            type="button"
            icon="pi pi-send"
            (click)="sendMessage()"
            [disabled]="!currentMessage.trim() || isLoading() || isCompleted()"
            [loading]="isLoading()"
            class="send-button"
          ></button>
        </div>

        @if (isCompleted()) {
        <div class="completion-message">
          <i class="pi pi-check-circle text-green-600"></i>
          <span>Profile data collected! Updating your profile...</span>
        </div>
        <div class="generate-cv-section">
          <button
            pButton
            type="button"
            label="Generate PDF CV"
            icon="pi pi-file-pdf"
            (click)="generatePdfCv()"
            [disabled]="isGeneratingCv()"
            [loading]="isGeneratingCv()"
            class="generate-cv-button"
          ></button>
        </div>
        }
      </div>
    </p-dialog>

    <p-toast></p-toast>
  `,
  styles: [
    `
      .chatbot-button {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 1000;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.6rem 1.1rem;
        border-radius: 9999px;
        border: 1px solid rgba(148, 163, 184, 0.5);
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.15);
        color: #111827;
        font-weight: 500;
        font-size: 0.9rem;
        backdrop-filter: blur(10px);
        transition: transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease,
          border-color 0.18s ease;
      }

      .chatbot-button:hover {
        transform: translateY(-1px);
        box-shadow: 0 14px 40px rgba(37, 99, 235, 0.25);
        border-color: rgba(59, 130, 246, 0.6);
        background: #ffffff;
      }

      .chatbot-button.active {
        background: #2563eb !important;
        color: #f9fafb;
        border-color: transparent;
        box-shadow: 0 14px 40px rgba(37, 99, 235, 0.4);
      }

      /* Icon spacing inside pill */
      .chatbot-button .p-button-icon-left {
        margin-right: 0.35rem;
      }

      :host ::ng-deep .chatbot-dialog {
        .p-dialog-header {
          padding: 1rem;
          border-bottom: 1px solid #e5e7eb;
          background: #f9fafb;
        }

        .p-dialog-content {
          padding: 0;
          display: flex;
          flex-direction: column;
          height: 100%;
          background: #f9fafb;
        }

        .p-dialog {
          border-radius: 1rem;
          overflow: hidden;
          box-shadow: 0 18px 45px rgba(15, 23, 42, 0.28);
          border: 1px solid rgba(148, 163, 184, 0.4);
        }
      }

      /* Dark mode variants (assuming app adds .dark-theme on body or root) */
      :host-context(.dark-theme) .chatbot-button {
        background: rgba(15, 23, 42, 0.95);
        color: #e5e7eb;
        border-color: rgba(55, 65, 81, 0.9);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.7);
      }

      :host-context(.dark-theme) .chatbot-button.active {
        background: #2563eb !important;
        color: #f9fafb;
        border-color: transparent;
        box-shadow: 0 18px 45px rgba(37, 99, 235, 0.7);
      }

      :host-context(.dark-theme) ::ng-deep .chatbot-dialog {
        .p-dialog-header {
          background: #020617;
          border-bottom-color: #111827;
          color: #e5e7eb;
        }

        .p-dialog-content {
          background: #020617;
        }

        .p-dialog {
          border-color: #111827;
          box-shadow: 0 22px 55px rgba(0, 0, 0, 0.9);
        }
      }

      /* Dark body elements */
      :host-context(.dark-theme) .chatbot-content {
        background: #020617;
      }

      :host-context(.dark-theme) .messages-container {
        background: #020617;
      }

      :host-context(.dark-theme) .assistant-message .message-content {
        background: #020617;
        border-color: #1f2937;
        color: #e5e7eb;
      }

      :host-context(.dark-theme) .user-message .message-content {
        background: #2563eb;
        color: #f9fafb;
      }

      :host-context(.dark-theme) .message-time {
        color: #6b7280;
      }

      :host-context(.dark-theme) .input-area {
        background: #020617;
        border-top-color: #111827;
      }

      :host-context(.dark-theme) .message-input {
        background: #020617;
        color: #e5e7eb;
        border-color: #1f2937;
      }

      :host-context(.dark-theme) .message-input::placeholder {
        color: #4b5563;
      }

      :host-context(.dark-theme) .completion-message {
        background: #064e3b;
        color: #d1fae5;
        border-top-color: #065f46;
      }

      :host-context(.dark-theme) .generate-cv-section {
        background: #020617;
        border-top-color: #111827;
      }

      :host-context(.dark-theme) .generate-cv-button {
        /* keep default PrimeNG dark styling but ensure full-width is preserved */
        width: 100%;
      }

      .chatbot-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        width: 100%;
      }

      .chatbot-content {
        display: flex;
        flex-direction: column;
        height: 100%;
        min-height: 500px;
      }

      .messages-container {
        flex: 1;
        overflow-y: auto;
        padding: 1rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
        background: #f9fafb;
      }

      .welcome-message {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 2rem;
        text-align: center;
      }

      .message {
        display: flex;
        flex-direction: column;
        max-width: 80%;
        animation: slideIn 0.3s ease;
      }

      @keyframes slideIn {
        from {
          opacity: 0;
          transform: translateY(10px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }

      .user-message {
        align-self: flex-end;
      }

      .assistant-message {
        align-self: flex-start;
      }

      .message-content {
        padding: 0.75rem 1rem;
        border-radius: 1rem;
        word-wrap: break-word;
        white-space: pre-wrap;
      }

      .user-message .message-content {
        background: #3b82f6;
        color: white;
        border-bottom-right-radius: 0.25rem;
      }

      .assistant-message .message-content {
        background: white;
        color: #374151;
        border: 1px solid #e5e7eb;
        border-bottom-left-radius: 0.25rem;
      }

      .message-time {
        font-size: 0.75rem;
        color: #9ca3af;
        margin-top: 0.25rem;
        padding: 0 0.5rem;
      }

      .typing-indicator {
        display: flex;
        gap: 0.25rem;
        padding: 0.75rem 1rem;
      }

      .typing-indicator span {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #9ca3af;
        animation: typing 1.4s infinite;
      }

      .typing-indicator span:nth-child(2) {
        animation-delay: 0.2s;
      }

      .typing-indicator span:nth-child(3) {
        animation-delay: 0.4s;
      }

      @keyframes typing {
        0%,
        60%,
        100% {
          transform: translateY(0);
          opacity: 0.7;
        }
        30% {
          transform: translateY(-10px);
          opacity: 1;
        }
      }

      .input-area {
        display: flex;
        gap: 0.5rem;
        padding: 1rem;
        border-top: 1px solid #e5e7eb;
        background: white;
      }

      .message-input {
        flex: 1;
      }

      .send-button {
        width: 40px;
        height: 40px;
        border-radius: 50%;
      }

      .completion-message {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1rem;
        background: #d1fae5;
        color: #065f46;
        border-top: 1px solid #a7f3d0;
        font-size: 0.875rem;
      }

      .generate-cv-section {
        padding: 1rem;
        border-top: 1px solid #e5e7eb;
        background: white;
      }

      .generate-cv-button {
        width: 100%;
      }
    `,
  ],
})
export class ChatbotWidgetComponent implements OnInit, OnDestroy {
  private chatbotService = inject(ChatbotService);
  private authService = inject(AuthService);
  private workerProfileService = inject(WorkerProfileService);
  private messageService = inject(MessageService);

  isOpen = signal(false);
  isLoading = signal(false);
  isCompleted = signal(false);
  isGeneratingCv = signal(false);
  messages = signal<ChatbotMessage[]>([]);
  currentMessage = '';
  sessionId: string | null = null;
  hasUnreadMessages = signal(false);

  isWorker = signal(false);
  isAuthenticated = signal(false);

  @ViewChild('messageInput') messageInput?: ElementRef<HTMLInputElement>;
  
  private openChatbotSubscription?: Subscription;

  ngOnInit(): void {
    // Subscribe to open chatbot events from other components
    this.openChatbotSubscription = this.chatbotService.openChatbot$.subscribe(() => {
      this.openChatbot();
    });

    // Use computed signals from AuthService
    // Delay to ensure AuthService is initialized
    try {
      // Initial check
      setTimeout(() => {
        this.updateAuthStatus();
      }, 100);

      // Subscribe to auth state changes
      // Check periodically for auth state changes (every 1 second)
      setInterval(() => {
        this.updateAuthStatus();
      }, 1000);
    } catch (error) {
      //console.error('Error initializing chatbot widget:', error);
      this.isAuthenticated.set(false);
      this.isWorker.set(false);
    }
  }

  private updateAuthStatus(): void {
    try {
      const authenticated = this.authService.isAuthenticated();
      const wasAuthenticated = this.isAuthenticated();

      this.isAuthenticated.set(authenticated);

      if (authenticated) {
        const user = this.authService.currentUser();
        const isWorkerUser = user?.role === 'worker';
        this.isWorker.set(isWorkerUser);
      } else {
        this.isWorker.set(false);
      }
    } catch (error) {
      //  console.error('Error updating auth status:', error);
      this.isAuthenticated.set(false);
      this.isWorker.set(false);
    }
  }

  ngOnDestroy(): void {
    // Cleanup subscriptions
    if (this.openChatbotSubscription) {
      this.openChatbotSubscription.unsubscribe();
    }
  }

  toggleChat(): void {
    if (this.isOpen()) {
      this.isOpen.set(false);
    } else {
      this.openChatbot();
    }
  }

  /**
   * Open chatbot dialog and start session
   */
  openChatbot(): void {
    if (!this.isOpen()) {
      this.isOpen.set(true);
      this.startSession();
      this.focusInput();
    }
  }

  onDialogClose(): void {
    this.isOpen.set(false);
    this.hasUnreadMessages.set(false);
  }

  startSession(): void {
    if (this.sessionId && this.messages().length > 0) {
      return; // Session already started
    }

    this.isLoading.set(true);
    this.chatbotService.startSession().subscribe({
      next: (session) => {
        if (session) {
          this.sessionId = session.session_id;
          this.messages.set(session.messages || []);
          this.scrollToBottom();
        }
        this.isLoading.set(false);
        this.focusInput();
      },
      error: (error: any) => {
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: error.error?.message || 'Failed to start chat session',
        });
        this.isLoading.set(false);
      },
    });
  }

  sendMessage(): void {
    if (!this.currentMessage.trim() || !this.sessionId || this.isLoading() || this.isCompleted()) {
      return;
    }

    const userMessage = this.currentMessage.trim();
    this.currentMessage = '';

    // Add user message to UI immediately
    this.messages.update((msgs) => [
      ...msgs,
      { role: 'user', content: userMessage, timestamp: new Date().toISOString() },
    ]);
    this.scrollToBottom();

    this.isLoading.set(true);

    this.chatbotService.sendMessage(this.sessionId, userMessage).subscribe({
      next: (response) => {
        // Add assistant response
        this.messages.update((msgs) => [
          ...msgs,
          {
            role: 'assistant',
            content: response.message,
            timestamp: new Date().toISOString(),
          },
        ]);

        if (response.completed) {
          this.isCompleted.set(true);
          // Update worker profile with collected data
          // Use collected_data from response, fallback to updated session if not available
          const collectedData = response.collected_data || response.collected_data || {};
          console.log('Chatbot completed, collected data:', collectedData);
          this.updateProfileFromChatbot(collectedData);
        }

        this.scrollToBottom();
        this.isLoading.set(false);
        this.focusInput();
      },
      error: (error: any) => {
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: error.error?.message || 'Failed to send message',
        });
        this.isLoading.set(false);
      },
    });
  }

  private updateProfileFromChatbot(collectedData: Record<string, any>): void {
    try {
      // First, get current profile to use existing values for required fields
      this.workerProfileService.getMyProfile().subscribe({
        next: (profileResponse) => {
          const currentProfile = profileResponse.data;

          // Prepare personal information data
          const personalInfoData: any = {};
          let hasPersonalInfo = false;

          // Basic personal fields - use existing values if not provided
          // Note: first_name and last_name are required in UpdatePersonalInformationRequest
          personalInfoData.first_name =
            collectedData['first_name'] || currentProfile?.first_name || '';
          personalInfoData.last_name =
            collectedData['last_name'] || currentProfile?.last_name || '';

          // Always set hasPersonalInfo to true if we have first_name and last_name
          // (required fields) or if we have any other personal info fields
          if (personalInfoData.first_name && personalInfoData.last_name) {
            hasPersonalInfo = true;
          }

          // Phone fields (save these fields that don't need enums)
          if (collectedData['phone_number']) {
            personalInfoData.phone_number = collectedData['phone_number'];
            hasPersonalInfo = true;
          } else if (currentProfile?.phone_number) {
            personalInfoData.phone_number = currentProfile.phone_number;
            hasPersonalInfo = true;
          }

          if (collectedData['phone_country_code']) {
            personalInfoData.phone_country_code = collectedData['phone_country_code'];
            hasPersonalInfo = true;
          } else if (currentProfile?.phone_country_code) {
            personalInfoData.phone_country_code = currentProfile.phone_country_code;
            hasPersonalInfo = true;
          }

          // Nationality - NOT included because it must match enum values
          // The user can update it manually later through the profile form

          // Country of residence (save this field - it doesn't need enum)
          if (collectedData['current_country']) {
            personalInfoData.country_of_residence = collectedData['current_country'];
            hasPersonalInfo = true;
          } else if (currentProfile?.country_of_residence) {
            personalInfoData.country_of_residence = currentProfile.country_of_residence;
            hasPersonalInfo = true;
          }

          // Driver license (save this field - it's a boolean, doesn't need enum)
          if (
            collectedData['has_driver_license'] !== undefined &&
            collectedData['has_driver_license'] !== null
          ) {
            personalInfoData.has_driver_license = Boolean(collectedData['has_driver_license']);
            hasPersonalInfo = true;
          } else if (
            currentProfile?.has_driver_license !== undefined &&
            currentProfile?.has_driver_license !== null
          ) {
            personalInfoData.has_driver_license = currentProfile.has_driver_license;
            hasPersonalInfo = true;
          }

          // Birth date (save this field - it's a date, doesn't need enum)
          if (collectedData['birth_date']) {
            personalInfoData.birth_date = collectedData['birth_date'];
            hasPersonalInfo = true;
          } else if (currentProfile?.birth_date) {
            personalInfoData.birth_date = currentProfile.birth_date;
            hasPersonalInfo = true;
          }

          // Prepare profile data (for experience and education)
          const profileData: any = {};
          let hasProfileData = false;

          // Prepare education data (for education_records)
          let hasEducationData = false;
          const educationData: any = {};

          // Prepare job preferences data (for expected_salary)
          const jobPreferencesData: any = {};
          let hasJobPreferences = false;

          // Experience (must be a valid number)
          if (
            collectedData['experience'] !== undefined &&
            collectedData['experience'] !== null &&
            collectedData['experience'] !== ''
          ) {
            const exp = parseInt(String(collectedData['experience']));
            if (!isNaN(exp) && exp >= 0 && exp <= 50) {
              profileData.experience = exp;
              hasProfileData = true;
            }
          }

          // Education level (must be one of: basic, bachelor, masters, doctorate)
          if (collectedData['highest_education']) {
            const education = String(collectedData['highest_education']).toLowerCase();
            if (['basic', 'bachelor', 'masters', 'doctorate'].includes(education)) {
              profileData.highest_education = education;
              hasProfileData = true;
            }
          }

          // Education details (only if highest_education is bachelor, masters, or doctorate)
          // These will be saved via the education endpoint separately
          if (
            ['bachelor', 'masters', 'doctorate'].includes(
              String(collectedData['highest_education'] || '').toLowerCase()
            )
          ) {
            if (
              collectedData['education_degree'] ||
              collectedData['education_university'] ||
              collectedData['education_year'] ||
              collectedData['education_country']
            ) {
              hasEducationData = true;
              // Convert to education_records format
              const educationLevel = String(collectedData['highest_education'] || '').toLowerCase();
              // Map chatbot fields to education_records format
              educationData.education_records = [
                {
                  education_level: educationLevel,
                  university: collectedData['education_university'] || '',
                  major: collectedData['education_degree'] || '',
                  education_country: collectedData['education_country'] || '',
                  graduation_date: collectedData['education_year']
                    ? `${collectedData['education_year']}-06-01` // Default to June 1st if only year provided
                    : new Date().toISOString().split('T')[0],
                },
              ];
            }
          }

          // Expected salary (save this field - it's a string, doesn't need enum)
          if (collectedData['expected_salary']) {
            jobPreferencesData.expected_salary = String(collectedData['expected_salary']);
            hasJobPreferences = true;
          } else if (currentProfile?.expected_salary) {
            jobPreferencesData.expected_salary = currentProfile.expected_salary;
            hasJobPreferences = true;
          }

          // Note: profession and keyskills are NOT included because they must match enum values
          // The user can update them manually later through the profile form
          // Note: Other fields like marital_status, passport_no, passport_expiry, trade_category,
          // previous_employer, country_of_experience, basic_skills, working_hours_ability,
          // overtime_acceptance, accommodation_provided, food_provided, languages
          // will be stored in chatbot_sessions.collected_data and can be used for PDF generation

          // Update personal information first (if we have personal info)
          if (hasPersonalInfo) {
            this.workerProfileService.updatePersonalInformation(personalInfoData).subscribe({
              next: (response) => {
                // Reload profile to update the signal and ensure UI reflects changes
                this.workerProfileService.getMyProfile().subscribe({
                  next: () => {},
                  error: (reloadError) => {
                    //console.error('Error reloading profile:', reloadError);
                  },
                });

                // After personal info is updated, update education if needed
                if (hasEducationData) {
                  this.workerProfileService.updateEducation(educationData).subscribe({
                    next: () => {
                      // Education updated successfully, continue with profile update
                      this.continueWithProfileUpdate(
                        hasProfileData,
                        profileData,
                        hasJobPreferences,
                        jobPreferencesData
                      );
                    },
                    error: (error: any) => {
                      console.error('Education update error:', error);
                      // Continue with profile update even if education update fails
                      this.continueWithProfileUpdate(
                        hasProfileData,
                        profileData,
                        hasJobPreferences,
                        jobPreferencesData
                      );
                    },
                  });
                } else {
                  // No education data, continue with profile update
                  this.continueWithProfileUpdate(
                    hasProfileData,
                    profileData,
                    hasJobPreferences,
                    jobPreferencesData
                  );
                }
              },
              error: (error: any) => {
                // console.error('Personal info update error:', error);
                const errorMessage =
                  error.error?.message ||
                  (error.error?.errors
                    ? Object.values(error.error.errors).flat().join(', ')
                    : '') ||
                  'Failed to update profile. Please try again.';
                this.messageService.add({
                  severity: 'error',
                  summary: 'Error',
                  detail: errorMessage,
                });
              },
            });
          } else if (hasProfileData) {
            // Only profile data (experience, education) - no personal info
            this.workerProfileService.updateMyProfile(profileData).subscribe({
              next: (response: any) => {
                // Reload profile to update the signal and ensure UI reflects changes
                this.workerProfileService.getMyProfile().subscribe({
                  next: () => {},
                  error: (reloadError: any) => {
                    //  console.error('Error reloading profile:', reloadError);
                  },
                });

                // Update education if needed
                if (hasEducationData) {
                  this.workerProfileService.updateEducation(educationData).subscribe({
                    next: () => {
                      // Generate and save CV automatically after profile update
                      if (this.sessionId) {
                        this.generateAndSaveCv();
                      } else {
                        this.messageService.add({
                          severity: 'success',
                          summary: 'Success',
                          detail: 'Your profile has been updated successfully!',
                        });

                        // Close dialog after 2 seconds
                        setTimeout(() => {
                          this.isOpen.set(false);
                          this.isCompleted.set(false);
                          this.messages.set([]);
                          this.sessionId = null;
                        }, 2000);
                      }
                    },
                    error: (error: any) => {
                      console.error('Education update error:', error);
                      // Still show success and generate CV
                      if (this.sessionId) {
                        this.generateAndSaveCv();
                      }
                    },
                  });
                } else {
                  // Generate and save CV automatically after profile update
                  if (this.sessionId) {
                    this.generateAndSaveCv();
                  } else {
                    this.messageService.add({
                      severity: 'success',
                      summary: 'Success',
                      detail: 'Your profile has been updated successfully!',
                    });

                    // Close dialog after 2 seconds
                    setTimeout(() => {
                      this.isOpen.set(false);
                      this.isCompleted.set(false);
                      this.messages.set([]);
                      this.sessionId = null;
                    }, 2000);
                  }
                }
              },
              error: (error: any) => {
                // console.error('Profile update error:', error);
                const errorMessage =
                  error.error?.message ||
                  (error.error?.errors
                    ? Object.values(error.error.errors).flat().join(', ')
                    : '') ||
                  'Failed to update profile. Please try again.';
                this.messageService.add({
                  severity: 'error',
                  summary: 'Error',
                  detail: errorMessage,
                });
              },
            });
          } else {
            // No data to update
            this.messageService.add({
              severity: 'info',
              summary: 'Info',
              detail: 'No profile data to update. Please complete the chatbot conversation.',
            });
          }
        },
        error: (error: any) => {
          //console.error('Error loading profile:', error);
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: 'Failed to load profile. Please try again.',
          });
        },
      });
    } catch (error: any) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to update profile. Please try again.',
      });
    }
  }

  private continueWithProfileUpdate(
    hasProfileData: boolean,
    profileData: any,
    hasJobPreferences: boolean,
    jobPreferencesData: any
  ): void {
    // After personal info is updated, update profile data if needed
    if (hasProfileData) {
      this.workerProfileService.updateMyProfile(profileData).subscribe({
        next: (profileResponse) => {
          // After profile data is updated, update job preferences if needed
          if (hasJobPreferences) {
            this.workerProfileService.updateJobPreferences(jobPreferencesData).subscribe({
              next: () => {
                // Reload profile after all updates
                this.workerProfileService.getMyProfile().subscribe({
                  next: () => {},
                  error: (reloadError) => {
                    // console.error('Error reloading profile:', reloadError);
                  },
                });

                // Generate and save CV automatically after profile update
                if (this.sessionId) {
                  this.generateAndSaveCv();
                } else {
                  this.messageService.add({
                    severity: 'success',
                    summary: 'Success',
                    detail: 'Your profile has been updated successfully!',
                  });

                  // Close dialog after 2 seconds
                  setTimeout(() => {
                    this.isOpen.set(false);
                    this.isCompleted.set(false);
                    this.messages.set([]);
                    this.sessionId = null;
                  }, 2000);
                }
              },
              error: (error: any) => {
                // console.error('Job preferences update error:', error);
                // Still show success for profile update
                this.messageService.add({
                  severity: 'success',
                  summary: 'Success',
                  detail: 'Your profile has been updated successfully!',
                });
              },
            });
          } else {
            // Reload profile again after profile data update
            this.workerProfileService.getMyProfile().subscribe({
              next: () => {},
              error: (reloadError) => {
                // console.error('Error reloading profile:', reloadError);
              },
            });

            // Generate and save CV automatically after profile update
            if (this.sessionId) {
              this.generateAndSaveCv();
            } else {
              this.messageService.add({
                severity: 'success',
                summary: 'Success',
                detail: 'Your profile has been updated successfully!',
              });

              // Close dialog after 2 seconds
              setTimeout(() => {
                this.isOpen.set(false);
                this.isCompleted.set(false);
                this.messages.set([]);
                this.sessionId = null;
              }, 2000);
            }
          }
        },
        error: (error: any) => {
          // console.error('Profile update error:', error);
          const errorMessage =
            error.error?.message ||
            (error.error?.errors ? Object.values(error.error.errors).flat().join(', ') : '') ||
            'Failed to update profile. Please try again.';
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: errorMessage,
          });
        },
      });
    } else if (hasJobPreferences) {
      // Only job preferences to update (no profile data)
      this.workerProfileService.updateJobPreferences(jobPreferencesData).subscribe({
        next: () => {
          // Reload profile after job preferences update
          this.workerProfileService.getMyProfile().subscribe({
            next: () => {},
            error: (reloadError: any) => {
              // console.error('Error reloading profile:', reloadError);
            },
          });

          // Generate and save CV automatically after profile update
          if (this.sessionId) {
            this.generateAndSaveCv();
          } else {
            this.messageService.add({
              severity: 'success',
              summary: 'Success',
              detail: 'Your profile has been updated successfully!',
            });

            // Close dialog after 2 seconds
            setTimeout(() => {
              this.isOpen.set(false);
              this.isCompleted.set(false);
              this.messages.set([]);
              this.sessionId = null;
            }, 2000);
          }
        },
        error: (error: any) => {
          // console.error('Job preferences update error:', error);
          const errorMessage =
            error.error?.message ||
            (error.error?.errors ? Object.values(error.error.errors).flat().join(', ') : '') ||
            'Failed to update profile. Please try again.';
          this.messageService.add({
            severity: 'error',
            summary: 'Error',
            detail: errorMessage,
          });
        },
      });
    } else {
      // Only personal info was updated (no profile data or job preferences)
      // Generate and save CV automatically after profile update
      if (this.sessionId) {
        this.generateAndSaveCv();
      } else {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Your profile has been updated successfully!',
        });

        // Close dialog after 2 seconds
        setTimeout(() => {
          this.isOpen.set(false);
          this.isCompleted.set(false);
          this.messages.set([]);
          this.sessionId = null;
        }, 2000);
      }
    }
  }

  private scrollToBottom(): void {
    setTimeout(() => {
      const container = document.querySelector('.messages-container');
      if (container) {
        container.scrollTop = container.scrollHeight;
      }
    }, 100);
  }

  formatTime(timestamp: string): string {
    const date = new Date(timestamp);
    return date.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
  }

  /**
   * Generate and save CV automatically (called after profile update)
   */
  private generateAndSaveCv(): void {
    if (!this.sessionId) {
      return;
    }

    this.isGeneratingCv.set(true);
    this.chatbotService.generatePdfCv(this.sessionId).subscribe({
      next: async (response: any) => {
        // CV is automatically saved to profile in backend
        // Reload profile to get updated CV info
        this.workerProfileService.getMyProfile().subscribe({
          next: () => {},
          error: (reloadError: any) => {
            // console.error('Error reloading profile after CV generation:', reloadError);
          },
        });

        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Your profile has been updated and CV has been generated and saved!',
        });

        // Close dialog after 2 seconds
        setTimeout(() => {
          this.isOpen.set(false);
          this.isCompleted.set(false);
          this.messages.set([]);
          this.sessionId = null;
        }, 2000);

        this.isGeneratingCv.set(false);
      },
      error: (error: any) => {
        // console.error('CV generation error:', error);
        // Don't show error to user, just log it - profile was already updated successfully
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail:
            'Your profile has been updated successfully! CV generation will be available later.',
        });

        // Close dialog after 2 seconds
        setTimeout(() => {
          this.isOpen.set(false);
          this.isCompleted.set(false);
          this.messages.set([]);
          this.sessionId = null;
        }, 2000);

        this.isGeneratingCv.set(false);
      },
    });
  }

  /**
   * Generate PDF CV manually (user-triggered)
   */
  generatePdfCv(): void {
    if (!this.sessionId) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'No active session found. Please start a new conversation.',
      });
      return;
    }

    this.isGeneratingCv.set(true);
    this.chatbotService.generatePdfCv(this.sessionId).subscribe({
      next: async (response: any) => {
        // CV is automatically saved to profile in backend
        // Reload profile to get updated CV info
        this.workerProfileService.getMyProfile().subscribe({
          next: () => {},
          error: (reloadError: any) => {
            //  console.error('Error reloading profile after CV generation:', reloadError);
          },
        });

        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'CV generated and saved successfully! Downloading...',
        });

        // Download the PDF with authentication token
        try {
          const token = this.authService.getToken();
          if (!token) {
            throw new Error('No authentication token found');
          }

          // Use download_url if available, otherwise use cv_url
          const downloadUrl = response.download_url || response.cv_url;
          if (!downloadUrl) {
            throw new Error('No download URL provided');
          }

          // Fetch the PDF with authentication token
          const pdfResponse = await fetch(downloadUrl, {
            headers: {
              Authorization: `Bearer ${token}`,
            },
          });

          if (!pdfResponse.ok) {
            throw new Error(`Failed to download PDF: ${pdfResponse.statusText}`);
          }

          // Create blob and download
          const blob = await pdfResponse.blob();
          const url = window.URL.createObjectURL(blob);
          const link = document.createElement('a');
          link.href = url;
          link.download = `CV_${this.sessionId || 'generated'}.pdf`;
          document.body.appendChild(link);
          link.click();
          document.body.removeChild(link);
          window.URL.revokeObjectURL(url);

          this.isGeneratingCv.set(false);
        } catch (downloadError: any) {
          // console.error('PDF download error:', downloadError);
          this.messageService.add({
            severity: 'error',
            summary: 'Download Error',
            detail: downloadError.message || 'Failed to download PDF. Please try again.',
          });
          this.isGeneratingCv.set(false);
        }
      },
      error: (error: any) => {
        //console.error('CV generation error:', error);
        const errorMessage = error.error?.message || 'Failed to generate CV. Please try again.';
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: errorMessage,
        });
        this.isGeneratingCv.set(false);
      },
    });
  }

  /**
   * Restart the conversation with a fresh session
   */
  restartConversation(): void {
    if (this.isLoading()) {
      return;
    }

    const existingSessionId = this.sessionId;

    // Local reset of UI state
    this.messages.set([]);
    this.currentMessage = '';
    this.isCompleted.set(false);
    this.hasUnreadMessages.set(false);

    // If there is an existing session on the backend, delete it first
    if (existingSessionId) {
      this.isLoading.set(true);
      this.chatbotService.deleteSession(existingSessionId).subscribe({
        next: () => {
          this.sessionId = null;
          this.isLoading.set(false);
          this.startSession();
          this.focusInput();
        },
        error: (error: any) => {
          //  console.error('Error deleting chatbot session:', error);
          // Even if delete fails, try to start a new session so the user is not blocked
          this.sessionId = null;
          this.isLoading.set(false);
          this.startSession();
          this.focusInput();
        },
      });
    } else {
      // No existing session on backend, just start a new one
      this.sessionId = null;
      this.startSession();
      this.focusInput();
    }
  }

  /**
   * Focus the message input in a safe, reusable way
   */
  private focusInput(): void {
    // Small delay to ensure the dialog and input are fully rendered
    setTimeout(() => {
      if (this.messageInput?.nativeElement) {
        this.messageInput.nativeElement.focus();
      }
    }, 50);
  }
}
