import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { ApiResponse } from '../models';

export interface ChangePasswordPayload {
  current_password: string;
  new_password: string;
  new_password_confirmation: string;
}

export interface DeleteAccountPayload {
  password: string;
  reason?: string | null;
  feedback?: string | null;
  acknowledge: boolean;
}

@Injectable({
  providedIn: 'root'
})
export class AccountSettingsService {
  private apiService = inject(ApiService);

  changePassword(payload: ChangePasswordPayload): Observable<ApiResponse> {
    return this.apiService.post('/auth/change-password', payload);
  }

  deleteAccount(payload: DeleteAccountPayload): Observable<ApiResponse> {
    return this.apiService.delete('/auth/delete-account', payload);
  }
}


