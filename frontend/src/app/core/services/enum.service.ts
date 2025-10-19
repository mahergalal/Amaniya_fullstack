import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { ApiService } from './api.service';
import { ApiResponse } from '../models';

export interface EnumOption {
  value: string;
  label: string;
  description?: string;
}

export interface EnumOptions {
  skilled_professionals: EnumOption[];
  unskilled_workers: EnumOption[];
  professional_levels: EnumOption[];
  worker_types: EnumOption[];
  languages: EnumOption[];
  countries: EnumOption[];
  genders: EnumOption[];
}

@Injectable({
  providedIn: 'root'
})
export class EnumService {
  constructor(private apiService: ApiService) {}

  /**
   * Get all enum options
   */
  getAllEnums(): Observable<ApiResponse<EnumOptions>> {
    return this.apiService.get<EnumOptions>('/enums');
  }

  /**
   * Get skilled professionals
   */
  getSkilledProfessionals(): Observable<ApiResponse<EnumOption[]>> {
    return this.apiService.get<EnumOption[]>('/enums/skilled-professionals');
  }

  /**
   * Get unskilled workers
   */
  getUnskilledWorkers(): Observable<ApiResponse<EnumOption[]>> {
    return this.apiService.get<EnumOption[]>('/enums/unskilled-workers');
  }

  /**
   * Get professional levels
   */
  getProfessionalLevels(): Observable<ApiResponse<EnumOption[]>> {
    return this.apiService.get<EnumOption[]>('/enums/professional-levels');
  }

  /**
   * Get worker types
   */
  getWorkerTypes(): Observable<ApiResponse<EnumOption[]>> {
    return this.apiService.get<EnumOption[]>('/enums/worker-types');
  }

  /**
   * Get languages
   */
  getLanguages(): Observable<ApiResponse<EnumOption[]>> {
    return this.apiService.get<EnumOption[]>('/enums/languages');
  }

  /**
   * Get countries
   */
  getCountries(): Observable<ApiResponse<EnumOption[]>> {
    return this.apiService.get<EnumOption[]>('/enums/countries');
  }

  /**
   * Get genders
   */
  getGenders(): Observable<ApiResponse<EnumOption[]>> {
    return this.apiService.get<EnumOption[]>('/enums/genders');
  }

  /**
   * Get all professions (skilled + unskilled) combined
   */
  getAllProfessions(): Observable<ApiResponse<EnumOption[]>> {
    return new Observable(observer => {
      // Fetch both skilled and unskilled professions
      const skilled$ = this.getSkilledProfessionals();
      const unskilled$ = this.getUnskilledWorkers();

      // Combine both streams
      const combined$ = new Observable<ApiResponse<EnumOption[]>>(subscriber => {
        let skilledProfessions: EnumOption[] = [];
        let unskilledWorkers: EnumOption[] = [];
        let completed = 0;

        const checkComplete = () => {
          completed++;
          if (completed === 2) {
            // Combine and sort professions
            const allProfessions = [
              ...skilledProfessions.map(p => ({ ...p, category: 'Skilled Professional' })),
              ...unskilledWorkers.map(p => ({ ...p, category: 'Unskilled Worker' }))
            ].sort((a, b) => a.label.localeCompare(b.label));

            subscriber.next({
              success: true,
              message: 'All professions retrieved successfully',
              data: allProfessions
            });
            subscriber.complete();
          }
        };

        skilled$.subscribe({
          next: (response) => {
            if (response.success && response.data) {
              skilledProfessions = response.data;
            }
            checkComplete();
          },
          error: (error) => {
            console.error('Error fetching skilled professionals:', error);
            checkComplete();
          }
        });

        unskilled$.subscribe({
          next: (response) => {
            if (response.success && response.data) {
              unskilledWorkers = response.data;
            }
            checkComplete();
          },
          error: (error) => {
            console.error('Error fetching unskilled workers:', error);
            checkComplete();
          }
        });
      });

      combined$.subscribe(observer);
    });
  }
}
