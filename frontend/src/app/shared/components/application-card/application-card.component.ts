import { Component, Input, Output, EventEmitter } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TagModule } from 'primeng/tag';
import { AvatarModule } from 'primeng/avatar';
import { DividerModule } from 'primeng/divider';
import { Application } from '../../../core/models/application.model';
import { WorkerProfile } from '../../../core/models/worker-profile.model';

@Component({
  selector: 'app-application-card',
  standalone: true,
  imports: [
    CommonModule,
    RouterModule,
    CardModule,
    ButtonModule,
    TagModule,
    AvatarModule,
    DividerModule
  ],
  templateUrl: './application-card.component.html',
  styleUrl: './application-card.component.scss'
})
export class ApplicationCardComponent {
  @Input() application!: Application;
  @Output() viewProfile = new EventEmitter<number>();

  onViewProfile(): void {
    this.viewProfile.emit(this.application.worker_id);
  }

  getProfilePhoto(): string {
    const profile = this.application.worker_profile;
    if (profile?.profile_photo_path) {
      return profile.profile_photo_path;
    }
    if (this.application.worker?.profile_photo_path) {
      return this.application.worker.profile_photo_path;
    }
    return '';
  }

  getFullName(): string {
    const profile = this.application.worker_profile;
    if (profile?.full_name) {
      return profile.full_name;
    }
    if (profile?.first_name && profile?.last_name) {
      return `${profile.first_name} ${profile.last_name}`;
    }
    return this.application.worker?.name || 'Unknown';
  }

  getProfession(): string {
    return this.application.worker_profile?.profession || 'Not specified';
  }

  getExperience(): string {
    const experience = this.application.worker_profile?.experience;
    if (experience === undefined || experience === null) {
      return 'Not specified';
    }
    return `${experience} years`;
  }

  getLocation(): string {
    return this.application.worker_profile?.country_of_residence || 'Not specified';
  }

  getSkills(): string[] {
    return this.application.worker_profile?.skills?.slice(0, 3) || [];
  }

  getStatusSeverity(): 'success' | 'info' | 'warning' | 'danger' | 'secondary' {
    switch (this.application.status) {
      case 'accepted': return 'success';
      case 'under_review': return 'info';
      case 'rejected': return 'danger';
      case 'applied': return 'warning';
      default: return 'secondary';
    }
  }

  formatDate(dateString: string): string {
    return new Date(dateString).toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'short',
      day: 'numeric'
    });
  }

  getTimeAgo(dateString: string): string {
    const now = new Date();
    const date = new Date(dateString);
    const diffInMs = now.getTime() - date.getTime();
    const diffInDays = Math.floor(diffInMs / (1000 * 60 * 60 * 24));
    
    if (diffInDays === 0) {
      return 'Today';
    } else if (diffInDays === 1) {
      return 'Yesterday';
    } else if (diffInDays < 7) {
      return `${diffInDays} days ago`;
    } else if (diffInDays < 30) {
      const weeks = Math.floor(diffInDays / 7);
      return `${weeks} week${weeks > 1 ? 's' : ''} ago`;
    } else {
      const months = Math.floor(diffInDays / 30);
      return `${months} month${months > 1 ? 's' : ''} ago`;
    }
  }
}
