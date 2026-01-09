import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, Subject } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../../environments/environment';
import { LanguageService } from './language.service';

export interface ChatbotMessage {
  role: 'user' | 'assistant';
  content: string;
  timestamp?: string;
}

export interface ChatbotSession {
  session_id: string;
  status: 'in_progress' | 'completed' | 'abandoned';
  messages: ChatbotMessage[];
  collected_data: Record<string, any>;
  created_at?: string;
  completed_at?: string;
}

export interface ChatbotResponse {
  message: string;
  completed: boolean;
  collected_data: Record<string, any>;
  messages: ChatbotMessage[];
}

@Injectable({
  providedIn: 'root'
})
export class ChatbotService {
  private http = inject(HttpClient);
  private languageService = inject(LanguageService);
  private apiUrl = `${environment.apiUrl}/chatbot`;
  
  // Subject to control chatbot widget open/close from other components
  private openChatbotSubject = new Subject<void>();
  public openChatbot$ = this.openChatbotSubject.asObservable();
  
  /**
   * Trigger chatbot widget to open
   */
  openChatbot(): void {
    this.openChatbotSubject.next();
  }

  /**
   * Start a new chatbot session
   */
  startSession(): Observable<ChatbotSession> {
    const language = this.languageService.currentLanguage();
    return this.http.post<{ success: boolean; data: ChatbotSession; message: string }>(
      `${this.apiUrl}/start`,
      { language }
    ).pipe(
      map((response) => response.data)
    );
  }

  /**
   * Send message to chatbot
   */
  sendMessage(sessionId: string, message: string): Observable<ChatbotResponse> {
    const language = this.languageService.currentLanguage();
    return this.http.post<{ success: boolean; data: ChatbotResponse; message: string }>(
      `${this.apiUrl}/message`,
      { session_id: sessionId, message, language }
    ).pipe(
      map((response) => response.data)
    );
  }

  /**
   * Get session details
   */
  getSession(sessionId: string): Observable<ChatbotSession> {
    return this.http.get<{ success: boolean; data: ChatbotSession; message: string }>(
      `${this.apiUrl}/session/${sessionId}`
    ).pipe(
      map((response) => response.data)
    );
  }

  /**
   * Complete session
   */
  completeSession(sessionId: string): Observable<{ collected_data: Record<string, any> }> {
    return this.http.post<{ success: boolean; data: { collected_data: Record<string, any> }; message: string }>(
      `${this.apiUrl}/session/${sessionId}/complete`,
      {}
    ).pipe(
      map((response) => response.data)
    );
  }

  /**
   * Delete session
   */
  deleteSession(sessionId: string): Observable<void> {
    return this.http.delete<{ success: boolean; message: string }>(
      `${this.apiUrl}/session/${sessionId}`
    ).pipe(
      map(() => void 0)
    );
  }

  /**
   * Generate PDF CV from chatbot collected data
   */
  generatePdfCv(sessionId: string): Observable<{ cv_path: string; cv_url: string; download_url: string }> {
    const language = this.languageService.currentLanguage();
    return this.http.post<{ success: boolean; data: { cv_path: string; cv_url: string; download_url: string }; message: string }>(
      `${this.apiUrl}/generate-cv`,
      { session_id: sessionId, language }
    ).pipe(
      map((response) => response.data)
    );
  }
}

