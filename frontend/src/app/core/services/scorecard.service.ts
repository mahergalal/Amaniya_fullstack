import { Injectable, inject } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';
import { map } from 'rxjs/operators';
import { environment } from '../../../environments/environment';

export interface ScoreBreakdown {
  experience_years?: number;
  skills_match?: number;
  language?: number;
  location?: number;
  licenses?: number;
  education?: number;
  overall_fit?: number;
}

export interface CandidateScore {
  score: number;
  breakdown: ScoreBreakdown;
  summary: string;
  strengths: string[];
  weaknesses: string[];
  recommendation: 'RECOMMENDED' | 'CONSIDER' | 'NOT_RECOMMENDED';
  score_level?: string;
  created_at?: string;
}

export interface JobScoreStatistics {
  total_candidates: number;
  average_score: number;
  highest_score: number;
  lowest_score: number;
  recommended_count: number;
  consider_count: number;
  not_recommended_count: number;
}

@Injectable({
  providedIn: 'root'
})
export class ScorecardService {
  private http = inject(HttpClient);
  private apiUrl = `${environment.apiUrl}`;

  /**
   * Score a candidate for an application
   */
  scoreApplication(applicationId: number): Observable<CandidateScore> {
    return this.http.post<{ success: boolean; data: CandidateScore; message: string }>(
      `${this.apiUrl}/applications/${applicationId}/score`,
      {}
    ).pipe(
      map((response) => response.data)
    );
  }

  /**
   * Get score for an application
   */
  getApplicationScore(applicationId: number): Observable<CandidateScore> {
    return this.http.get<{ success: boolean; data: CandidateScore; message: string }>(
      `${this.apiUrl}/applications/${applicationId}/score`
    ).pipe(
      map((response) => response.data)
    );
  }

  /**
   * Get all scores for a job
   */
  getJobScores(jobId: number): Observable<CandidateScore[]> {
    return this.http.get<{ success: boolean; data: CandidateScore[]; message: string }>(
      `${this.apiUrl}/jobs/${jobId}/scores`
    ).pipe(
      map((response) => response.data)
    );
  }

  /**
   * Get score statistics for a job
   */
  getJobScoreStatistics(jobId: number): Observable<JobScoreStatistics> {
    return this.http.get<{ success: boolean; data: JobScoreStatistics; message: string }>(
      `${this.apiUrl}/jobs/${jobId}/scores/statistics`
    ).pipe(
      map((response) => response.data)
    );
  }
}

