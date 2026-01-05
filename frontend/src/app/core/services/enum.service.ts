import { Injectable } from '@angular/core';
import { Observable, forkJoin, of } from 'rxjs';
import { map, catchError, shareReplay } from 'rxjs/operators';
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
  // Cache for professions to avoid multiple API calls
  private professionsCache$?: Observable<ApiResponse<EnumOption[]>>;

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
   * Uses caching and parallel loading for better performance
   */
  getAllProfessions(): Observable<ApiResponse<EnumOption[]>> {
    // Return cached observable if available
    if (!this.professionsCache$) {
      // Fetch both skilled and unskilled professions in parallel using forkJoin
      this.professionsCache$ = forkJoin({
        skilled: this.getSkilledProfessionals().pipe(
          catchError(error => {
            //console.error('Error fetching skilled professionals:', error);
            return of<ApiResponse<EnumOption[]>>({ success: false, message: 'Error', data: [] });
          })
        ),
        unskilled: this.getUnskilledWorkers().pipe(
          catchError(error => {
           // console.error('Error fetching unskilled workers:', error);
            return of<ApiResponse<EnumOption[]>>({ success: false, message: 'Error', data: [] });
          })
        )
      }).pipe(
        map(({ skilled, unskilled }) => {
          // Combine and sort professions
          const skilledProfessions = (skilled.success && skilled.data) ? skilled.data : [];
          const unskilledWorkers = (unskilled.success && unskilled.data) ? unskilled.data : [];
          
          const allProfessions = [
            ...skilledProfessions.map(p => ({ ...p, category: 'Skilled Professional' })),
            ...unskilledWorkers.map(p => ({ ...p, category: 'Unskilled Worker' }))
          ].sort((a, b) => a.label.localeCompare(b.label));

          return {
            success: true,
            message: 'All professions retrieved successfully',
            data: allProfessions
          };
        }),
        // Cache the result and share it with all subscribers
        shareReplay(1)
      );
    }

    return this.professionsCache$;
  }

  /**
   * Validate profession using AI
   * Checks if the text is a valid profession and corrects spelling if needed
   */
  validateProfession(profession: string): Observable<ApiResponse<{
    is_valid: boolean;
    is_profession: boolean;
    corrected: string | null;
    message: string | null;
  }>> {
    return this.apiService.post<{
      is_valid: boolean;
      is_profession: boolean;
      corrected: string | null;
      message: string | null;
    }>('/enums/validate-profession', { profession });
  }
}
