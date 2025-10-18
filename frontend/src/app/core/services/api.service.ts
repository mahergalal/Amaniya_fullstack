import { Injectable, inject } from '@angular/core';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';
import { environment } from '../../../environments/environment';
import { ApiResponse } from '../models';

@Injectable({
  providedIn: 'root'
})
export class ApiService {
  private http = inject(HttpClient);
  private baseUrl = environment.apiUrl;

  get<T>(endpoint: string, params?: any): Observable<ApiResponse<T>> {
    let httpParams = new HttpParams();
    
    if (params) {
      Object.keys(params).forEach(key => {
        if (params[key] !== null && params[key] !== undefined && params[key] !== '') {
          httpParams = httpParams.set(key, params[key].toString());
        }
      });
    }

    // Add cache-busting parameter to prevent caching issues
    httpParams = httpParams.set('_t', Date.now().toString());

    return this.http.get<ApiResponse<T>>(`${this.baseUrl}${endpoint}`, { params: httpParams });
  }

  post<T>(endpoint: string, data: any): Observable<ApiResponse<T>> {
    const isFormData = data instanceof FormData;
    console.log('API POST Request:', {
      url: `${this.baseUrl}${endpoint}`,
      data: isFormData ? '[FormData]' : data,
      isFormData: isFormData
    });
    
    // Log FormData contents if available
    if (isFormData) {
      console.log('FormData contents:');
      (data as FormData).forEach((value, key) => {
        console.log(`  ${key}:`, value);
      });
    }
    
    // Handle FormData differently to allow file uploads
    if (isFormData) {
      return this.http.post<ApiResponse<T>>(`${this.baseUrl}${endpoint}`, data);
    } else {
      return this.http.post<ApiResponse<T>>(`${this.baseUrl}${endpoint}`, data, {
        headers: {
          'Content-Type': 'application/json'
        }
      });
    }
  }

  put<T>(endpoint: string, data: any): Observable<ApiResponse<T>> {
    return this.http.put<ApiResponse<T>>(`${this.baseUrl}${endpoint}`, data);
  }

  patch<T>(endpoint: string, data: any): Observable<ApiResponse<T>> {
    return this.http.patch<ApiResponse<T>>(`${this.baseUrl}${endpoint}`, data);
  }

  delete<T>(endpoint: string, data?: any): Observable<ApiResponse<T>> {
    const options = data ? { body: data } : {};
    return this.http.delete<ApiResponse<T>>(`${this.baseUrl}${endpoint}`, options);
  }
}

