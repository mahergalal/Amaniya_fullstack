import { Component, Input, OnInit, signal, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ButtonModule } from 'primeng/button';
import { CardModule } from 'primeng/card';
import { ProgressBarModule } from 'primeng/progressbar';
import { TagModule } from 'primeng/tag';
import { DialogModule } from 'primeng/dialog';
import { ScorecardService, CandidateScore } from '../../../../core/services/scorecard.service';
import { MessageService } from 'primeng/api';
import { ToastModule } from 'primeng/toast';

@Component({
  selector: 'app-scorecard',
  standalone: true,
  imports: [
    CommonModule,
    ButtonModule,
    CardModule,
    ProgressBarModule,
    TagModule,
    DialogModule,
    ToastModule
  ],
  template: `
    <div class="scorecard-container">
      @if (!score() && !isLoading()) {
        <button
          pButton
          type="button"
          label="Generate Score"
          icon="pi pi-chart-line"
          (click)="generateScore()"
          [loading]="isGenerating()"
          class="p-button-sm p-button-outlined">
        </button>
      }

      @if (isLoading()) {
        <div class="loading-state">
          <i class="pi pi-spin pi-spinner"></i>
          <span>Loading score...</span>
        </div>
      }

      @if (score() && !isLoading()) {
        <div class="scorecard-card">
          <!-- Score Header -->
          <div class="score-header">
            <div class="score-circle" [class]="getScoreClass()">
              <span class="score-number">{{ score()?.score }}</span>
              <span class="score-label">Score</span>
            </div>
            <div class="score-info">
              <h4 class="score-level">{{ score()?.score_level }}</h4>
              <p-tag 
                [value]="score()?.recommendation || 'CONSIDER'"
                [severity]="getRecommendationSeverity()"
                [rounded]="true">
              </p-tag>
            </div>
          </div>

          <!-- Breakdown -->
          @if (score()?.breakdown) {
            <div class="breakdown-section">
              <h5 class="section-title">Score Breakdown</h5>
              <div class="breakdown-items">
                @for (item of getBreakdownItems(); track item.label) {
                  <div class="breakdown-item">
                    <div class="breakdown-label">
                      <span>{{ item.label }}</span>
                      <span class="breakdown-value">{{ item.value }}/{{ item.max }}</span>
                    </div>
                    <p-progressBar 
                      [value]="(item.value / item.max) * 100"
                      [showValue]="false"
                      [styleClass]="'breakdown-progress'">
                    </p-progressBar>
                  </div>
                }
              </div>
            </div>
          }

          <!-- Summary -->
          @if (score()?.summary) {
            <div class="summary-section">
              <h5 class="section-title">Summary</h5>
              <p class="summary-text">{{ score()?.summary }}</p>
            </div>
          }

          <!-- Strengths & Weaknesses -->
          <div class="sw-section">
            @if (score() && score()!.strengths && score()!.strengths.length > 0) {
              <div class="sw-item strengths">
                <h5 class="section-title">
                  <i class="pi pi-check-circle text-green-600"></i>
                  Strengths
                </h5>
                <ul class="sw-list">
                  @for (strength of score()!.strengths; track $index) {
                    <li>{{ strength }}</li>
                  }
                </ul>
              </div>
            }

            @if (score() && score()!.weaknesses && score()!.weaknesses.length > 0) {
              <div class="sw-item weaknesses">
                <h5 class="section-title">
                  <i class="pi pi-exclamation-triangle text-orange-600"></i>
                  Areas for Improvement
                </h5>
                <ul class="sw-list">
                  @for (weakness of score()!.weaknesses; track $index) {
                    <li>{{ weakness }}</li>
                  }
                </ul>
              </div>
            }
          </div>

          <!-- Actions -->
          <div class="scorecard-actions">
            <button
              pButton
              type="button"
              label="Refresh Score"
              icon="pi pi-refresh"
              (click)="generateScore()"
              [loading]="isGenerating()"
              class="p-button-sm p-button-outlined">
            </button>
          </div>
        </div>
      }
    </div>

    <p-toast></p-toast>
  `,
  styles: [`
    .scorecard-container {
      margin-top: 1rem;
    }

    .loading-state {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 1rem;
      color: #6b7280;
    }

    .scorecard-card {
      background: white;
      border: 1px solid #e5e7eb;
      border-radius: 0.5rem;
      padding: 1.5rem;
    }

    .score-header {
      display: flex;
      align-items: center;
      gap: 1.5rem;
      margin-bottom: 1.5rem;
      padding-bottom: 1.5rem;
      border-bottom: 1px solid #e5e7eb;
    }

    .score-circle {
      width: 100px;
      height: 100px;
      border-radius: 50%;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      position: relative;
    }

    .score-circle.excellent {
      background: linear-gradient(135deg, #10b981, #059669);
      color: white;
    }

    .score-circle.good {
      background: linear-gradient(135deg, #3b82f6, #2563eb);
      color: white;
    }

    .score-circle.fair {
      background: linear-gradient(135deg, #f59e0b, #d97706);
      color: white;
    }

    .score-circle.poor {
      background: linear-gradient(135deg, #ef4444, #dc2626);
      color: white;
    }

    .score-number {
      font-size: 2rem;
      line-height: 1;
    }

    .score-label {
      font-size: 0.75rem;
      opacity: 0.9;
      margin-top: 0.25rem;
    }

    .score-info {
      flex: 1;
    }

    .score-level {
      font-size: 1.25rem;
      font-weight: 600;
      margin-bottom: 0.5rem;
      color: #111827;
    }

    .breakdown-section {
      margin-bottom: 1.5rem;
    }

    .section-title {
      font-size: 0.875rem;
      font-weight: 600;
      color: #374151;
      margin-bottom: 1rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }

    .breakdown-items {
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    .breakdown-item {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }

    .breakdown-label {
      display: flex;
      justify-content: space-between;
      font-size: 0.875rem;
      color: #6b7280;
    }

    .breakdown-value {
      font-weight: 600;
      color: #111827;
    }

    .breakdown-progress {
      height: 8px;
    }

    .summary-section {
      margin-bottom: 1.5rem;
      padding: 1rem;
      background: #f9fafb;
      border-radius: 0.375rem;
    }

    .summary-text {
      color: #4b5563;
      line-height: 1.6;
      margin: 0;
    }

    .sw-section {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 1rem;
      margin-bottom: 1.5rem;
    }

    @media (max-width: 768px) {
      .sw-section {
        grid-template-columns: 1fr;
      }
    }

    .sw-item {
      padding: 1rem;
      border-radius: 0.375rem;
    }

    .sw-item.strengths {
      background: #f0fdf4;
      border: 1px solid #bbf7d0;
    }

    .sw-item.weaknesses {
      background: #fffbeb;
      border: 1px solid #fed7aa;
    }

    .sw-list {
      list-style: none;
      padding: 0;
      margin: 0.5rem 0 0 0;
    }

    .sw-list li {
      padding: 0.5rem 0;
      padding-left: 1.5rem;
      position: relative;
      color: #4b5563;
      font-size: 0.875rem;
    }

    .sw-list li::before {
      content: '•';
      position: absolute;
      left: 0;
      color: #9ca3af;
    }

    .scorecard-actions {
      display: flex;
      justify-content: flex-end;
      padding-top: 1rem;
      border-top: 1px solid #e5e7eb;
    }
  `]
})
export class ScorecardComponent implements OnInit {
  @Input() applicationId!: number;
  
  private scorecardService = inject(ScorecardService);
  private messageService = inject(MessageService);

  score = signal<CandidateScore | null>(null);
  isLoading = signal(false);
  isGenerating = signal(false);

  ngOnInit(): void {
    this.loadScore();
  }

  loadScore(): void {
    if (!this.applicationId) return;

    this.isLoading.set(true);
    this.scorecardService.getApplicationScore(this.applicationId).subscribe({
      next: (score) => {
        this.score.set(score);
        this.isLoading.set(false);
      },
      error: (error) => {
        // Score doesn't exist yet, that's okay
        if (error.status !== 404) {
          console.error('Error loading score:', error);
        }
        this.isLoading.set(false);
      }
    });
  }

  generateScore(): void {
    if (!this.applicationId) return;

    this.isGenerating.set(true);
    this.scorecardService.scoreApplication(this.applicationId).subscribe({
      next: (score) => {
        this.score.set(score);
        this.isGenerating.set(false);
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Score generated successfully'
        });
      },
      error: (error) => {
        console.error('Error generating score:', error);
        this.isGenerating.set(false);
        this.messageService.add({
          severity: 'error',
          summary: 'Error',
          detail: error.error?.message || 'Failed to generate score'
        });
      }
    });
  }

  getScoreClass(): string {
    const scoreValue = this.score()?.score || 0;
    if (scoreValue >= 80) return 'excellent';
    if (scoreValue >= 60) return 'good';
    if (scoreValue >= 40) return 'fair';
    return 'poor';
  }

  getRecommendationSeverity(): 'success' | 'warning' | 'danger' | 'info' {
    const recommendation = this.score()?.recommendation;
    if (recommendation === 'RECOMMENDED') return 'success';
    if (recommendation === 'CONSIDER') return 'warning';
    return 'danger';
  }

  getBreakdownItems(): Array<{ label: string; value: number; max: number }> {
    const breakdown = this.score()?.breakdown || {};
    return [
      { label: 'Experience', value: breakdown.experience_years || 0, max: 25 },
      { label: 'Skills Match', value: breakdown.skills_match || 0, max: 30 },
      { label: 'Language', value: breakdown.language || 0, max: 10 },
      { label: 'Location', value: breakdown.location || 0, max: 10 },
      { label: 'Licenses', value: breakdown.licenses || 0, max: 10 },
      { label: 'Education', value: breakdown.education || 0, max: 10 },
      { label: 'Overall Fit', value: breakdown.overall_fit || 0, max: 5 },
    ];
  }
}

