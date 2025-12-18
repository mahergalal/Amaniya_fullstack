import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../../environments/environment';

export interface SpeechToTextResponse {
  text: string;
  extracted_data: {
    first_name?: string | null;
    last_name?: string | null;
    profession?: string | null;
    nationality?: string | null;
    phone_number?: string | null;
    raw_text: string;
  };
}

@Injectable({
  providedIn: 'root'
})
export class VoiceService {
  private http = inject(HttpClient);
  private apiUrl = `${environment.apiUrl}/voice`;

  /**
   * Convert speech to text
   * Language: 'ar' for Arabic, 'en' for English, 'auto' for auto-detection
   */
  speechToText(audioFile: File, language: string = 'auto'): Observable<SpeechToTextResponse> {
    const formData = new FormData();
    formData.append('audio', audioFile);
    formData.append('language', language);

    return this.http.post<{ success: boolean; data: SpeechToTextResponse; message: string }>(
      `${this.apiUrl}/speech-to-text`,
      formData
    ).pipe(
      map((response) => response.data)
    );
  }
}

