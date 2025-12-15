import { Component, EventEmitter, Output, signal, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ButtonModule } from 'primeng/button';
import { VoiceService, SpeechToTextResponse } from '../../../../core/services/voice.service';

@Component({
  selector: 'app-voice-input',
  standalone: true,
  imports: [CommonModule, ButtonModule],
  template: `
    <div class="voice-input-container">
      <div class="voice-controls">
        @if (!isRecording()) {
          <button 
            pButton 
            type="button"
            label="Record Voice"
            icon="pi pi-microphone"
            (click)="startRecording()"
            class="p-button-primary">
          </button>
        } @else {
          <div class="recording-status">
            <div class="recording-indicator">
              <span class="recording-dot"></span>
              <span class="recording-text">Recording...</span>
            </div>
            <button 
              pButton 
              type="button"
              label="Stop & Process"
              icon="pi pi-stop"
              (click)="stopRecording()"
              class="p-button-danger">
            </button>
          </div>
        }
      </div>

      @if (isProcessing()) {
        <div class="processing-status">
          <i class="pi pi-spin pi-spinner"></i>
          <span>Processing audio...</span>
        </div>
      }

      @if (transcribedText()) {
        <div class="transcription-result">
          <p class="transcription-label">Transcribed Text:</p>
          <p class="transcription-text">{{ transcribedText() }}</p>
        </div>
      }

      @if (errorMessage()) {
        <div class="error-message">
          <i class="pi pi-exclamation-triangle"></i>
          <span>{{ errorMessage() }}</span>
        </div>
      }
    </div>
  `,
  styles: [`
    .voice-input-container {
      padding: 1rem;
      border: 2px dashed #ddd;
      border-radius: 8px;
      background: #f9f9f9;
    }

    .voice-controls {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 1rem;
      margin-bottom: 1rem;
    }

    .recording-status {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 1rem;
    }

    .recording-indicator {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .recording-dot {
      width: 12px;
      height: 12px;
      background: #ef4444;
      border-radius: 50%;
      animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.5; }
    }

    .recording-text {
      font-weight: 600;
      color: #ef4444;
    }

    .processing-status {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      padding: 1rem;
      color: #3b82f6;
    }

    .transcription-result {
      margin-top: 1rem;
      padding: 1rem;
      background: white;
      border-radius: 4px;
      border: 1px solid #e5e7eb;
    }

    .transcription-label {
      font-weight: 600;
      margin-bottom: 0.5rem;
      color: #374151;
    }

    .transcription-text {
      color: #6b7280;
      line-height: 1.5;
    }

    .error-message {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.75rem;
      background: #fee2e2;
      color: #dc2626;
      border-radius: 4px;
      margin-top: 1rem;
    }
  `]
})
export class VoiceInputComponent {
  private voiceService = inject(VoiceService);
  
  @Output() dataExtracted = new EventEmitter<SpeechToTextResponse['extracted_data']>();

  isRecording = signal(false);
  isProcessing = signal(false);
  transcribedText = signal<string>('');
  errorMessage = signal<string>('');

  private mediaRecorder: MediaRecorder | null = null;
  private audioChunks: Blob[] = [];

  async startRecording(): Promise<void> {
    try {
      const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
      
      this.mediaRecorder = new MediaRecorder(stream);
      this.audioChunks = [];

      this.mediaRecorder.ondataavailable = (event) => {
        if (event.data.size > 0) {
          this.audioChunks.push(event.data);
        }
      };

      this.mediaRecorder.onstop = () => {
        this.processRecording();
        stream.getTracks().forEach(track => track.stop());
      };

      this.mediaRecorder.start();
      this.isRecording.set(true);
      this.errorMessage.set('');
    } catch (error: any) {
      this.errorMessage.set('Failed to access microphone: ' + (error.message || 'Unknown error'));
      console.error('Error starting recording:', error);
    }
  }

  stopRecording(): void {
    if (this.mediaRecorder && this.isRecording()) {
      this.mediaRecorder.stop();
      this.isRecording.set(false);
    }
  }

  private async processRecording(): Promise<void> {
    if (this.audioChunks.length === 0) {
      this.errorMessage.set('No audio recorded');
      return;
    }

    this.isProcessing.set(true);
    this.errorMessage.set('');

    try {
      const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
      const audioFile = new File([audioBlob], 'recording.webm', { type: 'audio/webm' });

      this.voiceService.speechToText(audioFile, 'ar').subscribe({
        next: (response) => {
          this.transcribedText.set(response.text);
          this.dataExtracted.emit(response.extracted_data);
          this.isProcessing.set(false);
        },
        error: (error) => {
          this.errorMessage.set('Failed to process audio: ' + (error.error?.message || 'Unknown error'));
          this.isProcessing.set(false);
          console.error('Error processing audio:', error);
        }
      });
    } catch (error: any) {
      this.errorMessage.set('Failed to process recording: ' + (error.message || 'Unknown error'));
      this.isProcessing.set(false);
      console.error('Error processing recording:', error);
    }
  }
}

