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
                  <i class="pi pi-check-circle" style="color: var(--accent-success);"></i>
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
                  <i class="pi pi-exclamation-triangle" style="color: var(--warning-color);"></i>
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
      color: var(--color-text-secondary);
    }

    .scorecard-card {
      background: var(--color-surface);
      border: 1px solid var(--color-border);
      border-radius: 0.5rem;
      padding: 1.5rem;
      color: var(--color-text-primary);
      transition: background-color 0.3s ease, border-color 0.3s ease, color 0.3s ease;
    }

    .score-header {
      display: flex;
      align-items: center;
      gap: 1.5rem;
      margin-bottom: 1.5rem;
      padding-bottom: 1.5rem;
      border-bottom: 1px solid var(--color-border);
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
      transition: all 0.3s ease;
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
      color: var(--color-text-primary);
      transition: color 0.3s ease;
    }

    .breakdown-section {
      margin-bottom: 1.5rem;
    }

    .section-title {
      font-size: 0.875rem;
      font-weight: 600;
      color: var(--color-text-primary);
      margin-bottom: 1rem;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      transition: color 0.3s ease;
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
      color: var(--color-text-secondary);
      transition: color 0.3s ease;
    }

    .breakdown-value {
      font-weight: 600;
      color: var(--color-text-primary);
      transition: color 0.3s ease;
    }

    .breakdown-progress {
      height: 8px;
    }

    .summary-section {
      margin-bottom: 1.5rem;
      padding: 1rem;
      background: var(--bg-secondary);
      border-radius: 0.375rem;
      transition: background-color 0.3s ease;
    }

    .summary-text {
      color: var(--color-text-secondary);
      line-height: 1.6;
      margin: 0;
      transition: color 0.3s ease;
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
      transition: background-color 0.3s ease, border-color 0.3s ease;
    }

    .sw-item.strengths {
      background: rgba(16, 185, 129, 0.1);
      border: 1px solid rgba(16, 185, 129, 0.3);
    }

    [data-dark-mode="true"] .sw-item.strengths {
      background: rgba(16, 185, 129, 0.15);
      border: 1px solid rgba(16, 185, 129, 0.4);
    }

    .sw-item.weaknesses {
      background: rgba(245, 158, 11, 0.1);
      border: 1px solid rgba(245, 158, 11, 0.3);
    }

    [data-dark-mode="true"] .sw-item.weaknesses {
      background: rgba(245, 158, 11, 0.15);
      border: 1px solid rgba(245, 158, 11, 0.4);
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
      color: var(--color-text-secondary);
      font-size: 0.875rem;
      transition: color 0.3s ease;
    }

    .sw-list li::before {
      content: '•';
      position: absolute;
      left: 0;
      color: var(--color-text-tertiary);
      transition: color 0.3s ease;
    }

    .scorecard-actions {
      display: flex;
      justify-content: flex-end;
      padding-top: 1rem;
      border-top: 1px solid var(--color-border);
      transition: border-color 0.3s ease;
    }

    /* Dark mode specific adjustments */
    [data-dark-mode="true"] .scorecard-card {
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
    }

    [data-dark-mode="true"] .summary-section {
      background: var(--bg-tertiary);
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
         // console.error('Error loading score:', error);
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
       // console.error('Error generating score:', error);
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

