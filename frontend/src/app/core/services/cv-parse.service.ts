import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../../environments/environment';

export interface ParsedCVData {
  first_name?: string | null;
  last_name?: string | null;
  phone_number?: string | null;
  phone_country_code?: string | null;
  email?: string | null;
  nationality?: string | null;
  current_country?: string | null;
  birth_date?: string | null;
  gender?: string | null;
  experience?: number | null;
  keyskills?: string[];
  current_position?: string | null;
  work_experiences?: Array<{
    job_title: string;
    company_name: string;
    company_industry?: string | null;
    job_location?: string | null;
    city?: string | null;
    start_date: string;
    end_date?: string | null;
    is_current_job: boolean;
    description?: string | null;
  }>;
  highest_education?: string | null;
  course?: string | null;
  specialization?: string | null;
  institute_location?: string | null;
  education_records?: Array<{
    education_level: string;
    university: string;
    major: string;
    education_country: string;
    graduation_date?: string | null;
  }>;
  languages?: string[];
  certifications?: string[];
  has_driver_license?: boolean | null;
  visa_status?: string | null;
  bio?: string | null;
}

@Injectable({
  providedIn: 'root'
})
export class CVParseService {
  private http = inject(HttpClient);
  private apiUrl = `${environment.apiUrl}/cv`;

  /**
   * Parse CV file and extract structured data
   */
  parseCV(cvFile: File): Observable<ParsedCVData> {
    const formData = new FormData();
    formData.append('cv', cvFile);

    return this.http.post<{ success: boolean; data: ParsedCVData; message: string }>(
      `${this.apiUrl}/parse`,
      formData
    ).pipe(
      map((response) => response.data)
    );
  }
}

