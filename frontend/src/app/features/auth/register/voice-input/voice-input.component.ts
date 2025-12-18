import { Component, EventEmitter, Output, Input, signal, inject, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ButtonModule } from 'primeng/button';
import { TooltipModule } from 'primeng/tooltip';
import { MessageService } from 'primeng/api';
import { VoiceService, SpeechToTextResponse } from '../../../../core/services/voice.service';

@Component({
  selector: 'app-voice-input',
  standalone: true,
  imports: [CommonModule, ButtonModule, TooltipModule],
  template: `
    @if (compact) {
      <!-- Compact inline mode (like ChatGPT) -->
      <div class="voice-input-compact">
        @if (!isRecording() && !isProcessing()) {
          <button 
            pButton 
            type="button"
            icon="pi pi-microphone"
            (click)="startRecording()"
            class="p-button-text p-button-rounded voice-icon-btn"
            [pTooltip]="getTooltipText()"
            tooltipPosition="top">
          </button>
        } @else if (isRecording()) {
          <button 
            pButton 
            type="button"
            icon="pi pi-stop"
            (click)="stopRecording()"
            class="p-button-text p-button-rounded voice-icon-btn recording"
            [pTooltip]="'Stop recording'"
            tooltipPosition="top">
          </button>
        } @else if (isProcessing()) {
          <i class="pi pi-spin pi-spinner voice-icon-btn processing" [pTooltip]="'Processing audio...'" tooltipPosition="top"></i>
        }
        
        <!-- Show error message in compact mode -->
        @if (errorMessage() && !isRecording() && !isProcessing()) {
          <span class="compact-error" [pTooltip]="errorMessage()" tooltipPosition="bottom">
            <i class="pi pi-exclamation-triangle text-red-500"></i>
          </span>
        }
        
        <!-- Show success indicator in compact mode -->
        @if (transcribedText() && !isRecording() && !isProcessing() && !errorMessage()) {
          <span class="compact-success" [pTooltip]="'Transcribed: ' + transcribedText()" tooltipPosition="bottom">
            <i class="pi pi-check-circle text-green-500"></i>
          </span>
        }
      </div>
    } @else {
      <!-- Full mode (original) -->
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
    }
  `,
  styles: [`
    .voice-input-compact {
      display: inline-flex;
      align-items: center;
      margin-left: 0.5rem;
    }

    .voice-icon-btn {
      width: 2rem;
      height: 2rem;
      padding: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: #6b7280;
      transition: color 0.2s;
    }

    .voice-icon-btn:hover {
      color: #3b82f6;
      background-color: rgba(59, 130, 246, 0.1);
    }

    .voice-icon-btn.recording {
      color: #ef4444;
      animation: pulse-icon 1.5s infinite;
    }

    .voice-icon-btn.processing {
      color: #3b82f6;
    }

    .compact-error,
    .compact-success {
      display: inline-flex;
      align-items: center;
      margin-left: 0.25rem;
      font-size: 0.875rem;
    }

    .compact-error i,
    .compact-success i {
      font-size: 1rem;
    }

    @keyframes pulse-icon {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.6; }
    }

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
export class VoiceInputComponent implements OnDestroy {
  private voiceService = inject(VoiceService);
  private messageService = inject(MessageService);
  
  @Input() compact: boolean = false;
  @Output() dataExtracted = new EventEmitter<SpeechToTextResponse['extracted_data']>();
  @Output() transcriptionComplete = new EventEmitter<SpeechToTextResponse>();

  isRecording = signal(false);
  isProcessing = signal(false);
  transcribedText = signal<string>('');
  errorMessage = signal<string>('');
  
  /**
   * Get tooltip text based on current state
   */
  getTooltipText(): string {
    if (this.errorMessage()) {
      return `Error: ${this.errorMessage()}`;
    }
    if (this.transcribedText()) {
      return `Transcribed: ${this.transcribedText()}`;
    }
    return 'Record voice';
  }
  
  ngOnDestroy(): void {
    // Clean up audio stream if component is destroyed while recording
    this.cleanup();
  }
  
  private cleanup(): void {
    this.stopAudioLevelMonitoring();
    
    if (this.audioStream) {
      this.audioStream.getTracks().forEach(track => track.stop());
      this.audioStream = null;
    }
    if (this.mediaRecorder && this.isRecording()) {
      this.mediaRecorder.stop();
      this.isRecording.set(false);
    }
    if (this.audioContext) {
      this.audioContext.close().catch(console.error);
      this.audioContext = null;
    }
  }

  /**
   * Set up audio level monitoring to detect if there's actual speech
   */
  private setupAudioLevelMonitoring(stream: MediaStream): void {
    try {
      // Create AudioContext if it doesn't exist
      const AudioContextClass = window.AudioContext || (window as any).webkitAudioContext;
      if (!AudioContextClass) {
        console.warn('AudioContext not supported in this browser');
        return;
      }

      this.audioContext = new AudioContextClass();
      
      // Resume audio context if it's suspended (required by some browsers)
      if (this.audioContext.state === 'suspended') {
        this.audioContext.resume().then(() => {
          console.log('AudioContext resumed');
        }).catch(err => {
          console.warn('Could not resume AudioContext:', err);
        });
      }

      const source = this.audioContext.createMediaStreamSource(stream);
      this.analyser = this.audioContext.createAnalyser();
      this.analyser.fftSize = 2048; // Increased for better frequency resolution
      this.analyser.smoothingTimeConstant = 0.3; // Lower for more responsive detection
      this.analyser.minDecibels = -90;
      this.analyser.maxDecibels = -10;
      
      source.connect(this.analyser);

      const dataArray = new Uint8Array(this.analyser.frequencyBinCount);
      const timeDataArray = new Uint8Array(this.analyser.fftSize);

      console.log('Audio level monitoring started. FFT size:', this.analyser.fftSize, 'Frequency bins:', this.analyser.frequencyBinCount);

      this.audioLevelCheckInterval = setInterval(() => {
        if (this.analyser && this.isRecording()) {
          // Get frequency data (for detecting speech patterns)
          this.analyser.getByteFrequencyData(dataArray);
          
          // Also get time domain data (for overall volume)
          this.analyser.getByteTimeDomainData(timeDataArray);
          
          // Calculate average from frequency data (speech detection)
          let freqSum = 0;
          let maxFreq = 0;
          for (let i = 0; i < dataArray.length; i++) {
            freqSum += dataArray[i];
            if (dataArray[i] > maxFreq) {
              maxFreq = dataArray[i];
            }
          }
          const freqAverage = freqSum / dataArray.length;
          
          // Calculate RMS (Root Mean Square) from time domain data (overall volume)
          let sumSquares = 0;
          for (let i = 0; i < timeDataArray.length; i++) {
            const normalized = (timeDataArray[i] - 128) / 128;
            sumSquares += normalized * normalized;
          }
          const rms = Math.sqrt(sumSquares / timeDataArray.length);
          const volume = Math.round(rms * 100); // Convert to 0-100 scale
          
          // Use the higher of frequency average or volume for detection
          const audioLevel = Math.max(freqAverage, volume);
          
          // Track max level
          if (audioLevel > this.maxAudioLevel) {
            this.maxAudioLevel = audioLevel;
          }
          
          // Store samples for later analysis
          this.audioLevelSamples.push(audioLevel);
          
          // Keep only last 100 samples (about 5 seconds at 50ms intervals)
          if (this.audioLevelSamples.length > 100) {
            this.audioLevelSamples.shift();
          }
          
          // Log every 20 samples (about once per second) for debugging
          if (this.audioLevelSamples.length % 20 === 0) {
            console.log('Audio level check:', {
              current: audioLevel.toFixed(2),
              max: this.maxAudioLevel.toFixed(2),
              avg: this.getAverageAudioLevel().toFixed(2),
              volume: volume,
              freqAvg: freqAverage.toFixed(2),
              maxFreq: maxFreq
            });
          }
        }
      }, 50); // Check every 50ms
    } catch (error) {
      console.error('Could not set up audio level monitoring:', error);
      // Continue without monitoring if it fails, but log the error
    }
  }

  /**
   * Stop audio level monitoring
   */
  private stopAudioLevelMonitoring(): void {
    if (this.audioLevelCheckInterval) {
      clearInterval(this.audioLevelCheckInterval);
      this.audioLevelCheckInterval = null;
    }
    if (this.analyser) {
      this.analyser.disconnect();
      this.analyser = null;
    }
  }

  /**
   * Get average audio level from samples
   */
  private getAverageAudioLevel(): number {
    if (this.audioLevelSamples.length === 0) return 0;
    const sum = this.audioLevelSamples.reduce((a, b) => a + b, 0);
    return sum / this.audioLevelSamples.length;
  }

  private mediaRecorder: MediaRecorder | null = null;
  private audioChunks: Blob[] = [];
  private recordingStartTime: number = 0;
  private audioStream: MediaStream | null = null;
  private audioContext: AudioContext | null = null;
  private analyser: AnalyserNode | null = null;
  private audioLevelCheckInterval: any = null;
  private maxAudioLevel: number = 0;
  private audioLevelSamples: number[] = [];

  async startRecording(): Promise<void> {
    try {
      // Request microphone access with specific constraints
      // echoCancellation and noiseSuppression help filter out background noise
      const stream = await navigator.mediaDevices.getUserMedia({ 
        audio: {
          echoCancellation: true,
          noiseSuppression: true,
          autoGainControl: true
        } 
      });
      
      this.audioStream = stream;
      this.recordingStartTime = Date.now();
      this.mediaRecorder = new MediaRecorder(stream);
      this.audioChunks = [];
      this.maxAudioLevel = 0;
      this.audioLevelSamples = [];

      // Set up audio level monitoring
      this.setupAudioLevelMonitoring(stream);

      this.mediaRecorder.ondataavailable = (event) => {
        if (event.data.size > 0) {
          this.audioChunks.push(event.data);
        }
      };

      this.mediaRecorder.onstop = () => {
        // Stop audio level monitoring
        this.stopAudioLevelMonitoring();
        
        const recordingDuration = Date.now() - this.recordingStartTime;
        console.log('Recording stopped. Duration:', recordingDuration, 'ms');
        console.log('Max audio level detected:', this.maxAudioLevel);
        console.log('Average audio level:', this.getAverageAudioLevel());
        
        // Check if recording was too short (less than 1.5 seconds is likely accidental or too short)
        if (recordingDuration < 1500) {
          console.warn('Recording too short, likely accidental click');
          this.errorMessage.set('Recording was too short. Please speak clearly for at least 2 seconds.');
          this.isProcessing.set(false);
          this.audioChunks = [];
          stream.getTracks().forEach(track => track.stop());
          this.cleanup();
          
          // Show error toast
          try {
            this.messageService.add({
              severity: 'warn',
              summary: 'Recording Too Short',
              detail: 'Please record for at least 2 seconds.',
              life: 3000
            });
          } catch (e) {
            console.warn('Recording too short');
          }
          
          // Clear error after 5 seconds in compact mode
          if (this.compact) {
            setTimeout(() => {
              this.errorMessage.set('');
            }, 5000);
          }
          return;
        }
        
        // Check audio file size first (more reliable than audio levels)
        const totalSize = this.audioChunks.reduce((sum, chunk) => sum + chunk.size, 0);
        const sizePerSecond = totalSize / (recordingDuration / 1000);
        
        console.log('File size validation:', {
          totalSize: `${(totalSize / 1024).toFixed(2)} KB`,
          duration: `${(recordingDuration / 1000).toFixed(1)}s`,
          sizePerSecond: `${(sizePerSecond / 1024).toFixed(2)} KB/s`
        });
        
        // Check if audio level was too low (likely silence or background noise)
        const avgLevel = this.getAverageAudioLevel();
        
        // Audio level detection worked if we got any non-zero values
        const audioLevelDetectionWorked = this.maxAudioLevel > 0 || avgLevel > 0;
        
        // File size validation: expect at least 1KB per second for valid speech
        // Lowered threshold because audio level detection is unreliable
        // This is the PRIMARY and MOST RELIABLE validation method
        const hasValidFileSize = sizePerSecond >= 1000; // Lowered from 2000 to 1000 bytes/sec
        
        // Audio level thresholds - very low since audio level detection can be unreliable
        // Audio level of 0.5-1 might still be valid speech (depends on mic sensitivity)
        const hasSignificantAudio = this.maxAudioLevel > 0.5 || (avgLevel > 0.5 && this.audioLevelSamples.length > 20);
        
        console.log('Audio validation:', {
          maxLevel: this.maxAudioLevel,
          avgLevel: avgLevel.toFixed(2),
          samples: this.audioLevelSamples.length,
          hasSignificantAudio,
          hasValidFileSize,
          sizePerSecond: `${(sizePerSecond / 1024).toFixed(2)} KB/s`,
          totalSize: `${(totalSize / 1024).toFixed(2)} KB`,
          detectionWorked: audioLevelDetectionWorked,
          note: 'File size is the primary validation - audio levels are for debugging only'
        });
        
        // PRIMARY VALIDATION: File size is the most reliable indicator
        // If file size is valid (>= 1KB/sec), ALWAYS allow processing regardless of audio levels
        // Audio level detection varies by microphone and browser, so we trust file size more
        if (!hasValidFileSize) {
          console.warn('File size per second too low - likely empty or corrupted recording');
          this.errorMessage.set('Recording appears to be empty or corrupted. Please try again and ensure you are speaking clearly.');
          this.isProcessing.set(false);
          this.audioChunks = [];
          stream.getTracks().forEach(track => track.stop());
          this.cleanup();
          
          // Show error toast
          try {
            this.messageService.add({
              severity: 'error',
              summary: 'Recording Error',
              detail: 'Recording appears to be empty. Please try again.',
              life: 5000
            });
          } catch (e) {
            console.error('Recording validation failed');
          }
          
          // Clear error after 8 seconds in compact mode
          if (this.compact) {
            setTimeout(() => {
              this.errorMessage.set('');
            }, 8000);
          }
          return;
        }
        
        // If file size is valid, proceed with processing
        // Audio level is only used for logging/debugging, not for rejection
        if (hasValidFileSize) {
          if (!hasSignificantAudio) {
            console.log('⚠️ Audio levels are low but file size is valid - allowing processing (file size is more reliable)');
          } else {
            console.log('✅ Both file size and audio levels are good - proceeding');
          }
          // Continue with processing - file size validation passed
        }
        
        this.processRecording();
        stream.getTracks().forEach(track => track.stop());
        this.audioStream = null;
      };

      this.mediaRecorder.start();
      this.isRecording.set(true);
      this.errorMessage.set('');
      
      // Warn user about background audio
      console.log('🎤 Recording started. Please ensure:');
      console.log('1. ✅ No other tabs/applications are playing audio');
      console.log('2. ✅ You are in a quiet environment');
      console.log('3. ✅ Speak clearly into the microphone');
      console.log('4. ✅ Record for at least 2 seconds');
      
      // Show user-friendly message
      try {
        this.messageService.add({
          severity: 'info',
          summary: 'Recording Started',
          detail: 'Please speak clearly. Ensure no other tabs are playing audio.',
          life: 3000
        });
      } catch (e) {
        // MessageService might not be available
      }
    } catch (error: any) {
      this.errorMessage.set('Failed to access microphone: ' + (error.message || 'Unknown error'));
      console.error('Error starting recording:', error);
      
      // Provide helpful error messages
      if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
        this.errorMessage.set('Microphone permission denied. Please allow microphone access and try again.');
      } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
        this.errorMessage.set('No microphone found. Please connect a microphone and try again.');
      } else if (error.name === 'NotReadableError' || error.name === 'TrackStartError') {
        this.errorMessage.set('Microphone is being used by another application. Please close other apps and try again.');
      }
    }
  }

  stopRecording(): void {
    if (this.mediaRecorder && this.isRecording()) {
      const recordingDuration = Date.now() - this.recordingStartTime;
      
      // Require minimum 1.5 seconds of recording
      if (recordingDuration < 1500) {
        console.warn('Recording stopped too quickly:', recordingDuration, 'ms');
        this.errorMessage.set('Recording is too short. Please record for at least 2 seconds.');
        this.isProcessing.set(false);
        this.mediaRecorder.stop();
        this.isRecording.set(false);
        this.audioChunks = [];
        if (this.audioStream) {
          this.audioStream.getTracks().forEach(track => track.stop());
          this.audioStream = null;
        }
        this.cleanup();
        
        // Show error toast
        try {
          this.messageService.add({
            severity: 'warn',
            summary: 'Recording Too Short',
            detail: 'Please record for at least 2 seconds.',
            life: 3000
          });
        } catch (e) {
          console.warn('Recording too short');
        }
        
        // Clear error after 5 seconds in compact mode
        if (this.compact) {
          setTimeout(() => {
            this.errorMessage.set('');
          }, 5000);
        }
        return;
      }
      
      // Set processing state before stopping
      this.isProcessing.set(true);
      this.mediaRecorder.stop();
      this.isRecording.set(false);
    }
  }

  private async processRecording(): Promise<void> {
    if (this.audioChunks.length === 0) {
      this.errorMessage.set('No audio recorded');
      return;
    }

    // Check audio file size - if too small, it's probably empty or just noise
    const totalSize = this.audioChunks.reduce((sum, chunk) => sum + chunk.size, 0);
    if (totalSize < 5000) { // Lowered threshold to 5KB - file size is more reliable
      console.warn('Audio file too small:', totalSize, 'bytes');
      this.errorMessage.set('Recording is too short or contains no speech. Please speak clearly for at least 2 seconds and try again.');
      this.isProcessing.set(false);
      this.audioChunks = [];
      return;
    }

    // Audio level validation is unreliable and varies by microphone/browser
    // File size validation is more reliable, so we only log audio levels for debugging
    const avgLevel = this.getAverageAudioLevel();
    console.log('Audio level info (for debugging):', {
      avgLevel: avgLevel.toFixed(2),
      maxLevel: this.maxAudioLevel,
      fileSize: `${(totalSize / 1024).toFixed(2)} KB`,
      note: 'File size validation passed - proceeding with transcription'
    });
    
    // Only reject if file size AND audio levels are both suspiciously low
    // This prevents false rejections when audio level detection is unreliable
    if (totalSize < 10000 && avgLevel < 1 && this.maxAudioLevel < 5) {
      console.warn('Both file size and audio levels are very low - likely empty recording');
      this.errorMessage.set('Recording appears to be empty. Please try again and ensure you are speaking clearly.');
      this.isProcessing.set(false);
      this.audioChunks = [];
      return;
    }

    this.isProcessing.set(true);
    this.errorMessage.set('');

    try {
      const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
      const audioFile = new File([audioBlob], 'recording.webm', { type: 'audio/webm' });
      
      console.log('Audio file details:', {
        size: audioFile.size,
        type: audioFile.type,
        sizeInKB: (audioFile.size / 1024).toFixed(2)
      });

      // Final validation before sending to API
      const fileSizeKB = (audioFile.size / 1024).toFixed(2);
      const recordingDuration = Date.now() - this.recordingStartTime;
      
      // Auto-detect language - Whisper will detect Arabic or English automatically
      const language = 'auto';
      
      console.log('📤 Sending audio file to speech-to-text API:', {
        fileName: audioFile.name,
        fileSize: `${fileSizeKB} KB`,
        fileType: audioFile.type,
        language: language,
        duration: `${(recordingDuration / 1000).toFixed(1)}s`,
        maxAudioLevel: this.maxAudioLevel,
        avgAudioLevel: this.getAverageAudioLevel().toFixed(2),
        samples: this.audioLevelSamples.length,
        note: 'Language will be auto-detected from speech'
      });

      // Additional safety check: if file is suspiciously small for the duration, warn
      const expectedMinSize = (recordingDuration / 1000) * 5; // ~5KB per second minimum
      if (audioFile.size < expectedMinSize * 1024) {
        console.warn('⚠️ Audio file size seems too small for recording duration');
      }

      this.voiceService.speechToText(audioFile, language).subscribe({
        next: (response) => {
          console.log('Speech-to-text success:', response);
          this.transcribedText.set(response.text || '');
          this.dataExtracted.emit(response.extracted_data);
          this.transcriptionComplete.emit(response);
          this.isProcessing.set(false);
          this.errorMessage.set('');
          
          // Show success message if text was transcribed
          if (response.text) {
            try {
              this.messageService.add({
                severity: 'success',
                summary: 'Transcription Complete',
                detail: `Transcribed: ${response.text.substring(0, 50)}${response.text.length > 50 ? '...' : ''}`,
                life: 5000
              });
            } catch (e) {
              // MessageService might not be available, just log
              console.log('Transcription successful:', response.text);
            }
            
            // Clear success indicator after 5 seconds in compact mode
            if (this.compact) {
              setTimeout(() => {
                this.transcribedText.set('');
              }, 5000);
            }
          } else {
            // No text transcribed - show warning
            this.errorMessage.set('No text was transcribed from the recording. Please try again.');
            try {
              this.messageService.add({
                severity: 'warn',
                summary: 'No Transcription',
                detail: 'The recording could not be transcribed. Please try speaking more clearly.',
                life: 5000
              });
            } catch (e) {
              console.warn('No text transcribed');
            }
          }
        },
        error: (error) => {
          console.error('Error processing audio:', error);
          
          // Extract error message from different possible error formats
          let errorMsg = 'Failed to process audio';
          if (error?.error?.message) {
            errorMsg = error.error.message;
          } else if (error?.error?.errors) {
            // Laravel validation errors
            const errors = error.error.errors;
            errorMsg = Object.values(errors).flat().join(', ');
          } else if (error?.message) {
            errorMsg = error.message;
          } else if (typeof error?.error === 'string') {
            errorMsg = error.error;
          } else if (error?.status === 0 || error?.statusText === 'Unknown Error') {
            errorMsg = 'Network error. Please check your internet connection and try again.';
          } else if (error?.status === 404) {
            errorMsg = 'Speech-to-text service not found. Please contact support.';
          } else if (error?.status === 500) {
            errorMsg = 'Server error. Please try again later.';
          } else if (error?.status === 429) {
            errorMsg = 'Service temporarily unavailable. Please try again in a moment.';
          }
          
          this.errorMessage.set(errorMsg);
          this.isProcessing.set(false);
          
          // Show error toast
          try {
            this.messageService.add({
              severity: 'error',
              summary: 'Transcription Failed',
              detail: errorMsg,
              life: 6000
            });
          } catch (e) {
            console.error('Error showing toast:', e);
            // Fallback: show alert if MessageService is not available
            alert(`Transcription failed: ${errorMsg}`);
          }
          
          // Clear error message after 10 seconds in compact mode
          if (this.compact) {
            setTimeout(() => {
              this.errorMessage.set('');
            }, 10000);
          }
        }
      });
    } catch (error: any) {
      this.errorMessage.set('Failed to process recording: ' + (error.message || 'Unknown error'));
      this.isProcessing.set(false);
      console.error('Error processing recording:', error);
    }
  }
}

