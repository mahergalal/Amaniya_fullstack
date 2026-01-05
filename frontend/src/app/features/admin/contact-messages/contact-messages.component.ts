import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { CardModule } from 'primeng/card';
import { ButtonModule } from 'primeng/button';
import { TableModule } from 'primeng/table';
import { TagModule } from 'primeng/tag';
import { InputTextModule } from 'primeng/inputtext';
import { InputTextareaModule } from 'primeng/inputtextarea';
import { DropdownModule } from 'primeng/dropdown';
import { DialogModule } from 'primeng/dialog';
import { ToastModule } from 'primeng/toast';
import { TooltipModule } from 'primeng/tooltip';
import { MessageService } from 'primeng/api';
import { ApiService } from '../../../core/services/api.service';
import { HeaderComponent } from '../../../shared/components/header/header.component';
import { FooterComponent } from '../../../shared/components/footer/footer.component';

export interface ContactMessage {
  id: number;
  full_name: string;
  email: string;
  contact_number: string;
  country: string | null;
  subject: string;
  subject_label: string;
  message: string;
  status: 'new' | 'read' | 'replied' | 'archived';
  status_label: string;
  admin_notes: string | null;
  replied_by: number | null;
  replied_at: string | null;
  created_at: string;
  updated_at: string;
  created_ago: string;
  replied_by_user?: {
    id: number;
    name: string;
    email: string;
  };
}

interface ContactMessageStats {
  total: number;
  new: number;
  read: number;
  replied: number;
  archived: number;
}

@Component({
  selector: 'app-contact-messages',
  standalone: true,
  imports: [
    CommonModule,
    FormsModule,
    CardModule,
    ButtonModule,
    TableModule,
    TagModule,
    InputTextModule,
    InputTextareaModule,
    DropdownModule,
    DialogModule,
    ToastModule,
    TooltipModule,
    HeaderComponent,
    FooterComponent,
  ],
  templateUrl: './contact-messages.component.html',
  styleUrl: './contact-messages.component.scss',
  providers: [MessageService],
})
export class ContactMessagesComponent implements OnInit {
  private apiService = inject(ApiService);
  private messageService = inject(MessageService);

  // Signals
  isLoading = signal(false);
  messages = signal<ContactMessage[]>([]);
  stats = signal<ContactMessageStats>({
    total: 0,
    new: 0,
    read: 0,
    replied: 0,
    archived: 0,
  });
  selectedMessage = signal<ContactMessage | null>(null);
  showMessageDialog = signal(false);
  showStatusDialog = signal(false);

  // Filters
  searchTerm = signal('');
  statusFilter = signal<string>('');
  subjectFilter = signal<string>('');

  statusOptions = [
    { label: 'All Status', value: '' },
    { label: 'New', value: 'new' },
    { label: 'Read', value: 'read' },
    { label: 'Replied', value: 'replied' },
    { label: 'Archived', value: 'archived' },
  ];

  subjectOptions = [
    { label: 'All Subjects', value: '' },
    { label: 'General Inquiry', value: 'general' },
    { label: 'Support Request', value: 'support' },
    { label: 'Sales Inquiry', value: 'sales' },
    { label: 'Partnership', value: 'partnership' },
    { label: 'Feedback', value: 'feedback' },
    { label: 'Other', value: 'other' },
  ];

  // Status update form
  statusUpdateForm = {
    status: '',
    admin_notes: '',
  };

  ngOnInit(): void {
    this.loadMessages();
    this.loadStats();
  }

  async loadMessages(): Promise<void> {
    this.isLoading.set(true);
    try {
      const params: any = {
        per_page: 100,
      };

      if (this.searchTerm()) {
        params.search = this.searchTerm();
      }

      if (this.statusFilter()) {
        params.status = this.statusFilter();
      }

      if (this.subjectFilter()) {
        params.subject = this.subjectFilter();
      }

      const response = await this.apiService.get<any>('/contact-requests', params).toPromise();
      // Handle both nested and flat response structures
      const messagesData = response?.data?.data || response?.data || [];
      this.messages.set(messagesData);
    } catch (error) {
     // console.error('Failed to load contact messages:', error);
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: 'Failed to load contact messages',
      });
    } finally {
      this.isLoading.set(false);
    }
  }

  async loadStats(): Promise<void> {
    try {
      const response = await this.apiService.get<any>('/contact-requests/stats').toPromise();
      this.stats.set(response?.data || this.stats());
    } catch (error) {
      //console.error('Failed to load stats:', error);
    }
  }

  viewMessage(message: ContactMessage): void {
    this.selectedMessage.set(message);
    this.showMessageDialog.set(true);
  }

  openStatusDialog(message: ContactMessage): void {
    this.selectedMessage.set(message);
    this.statusUpdateForm = {
      status: message.status,
      admin_notes: message.admin_notes || '',
    };
    this.showStatusDialog.set(true);
  }

  async updateStatus(): Promise<void> {
    if (!this.selectedMessage()) return;

    try {
      const response = await this.apiService
        .patch<any>(`/contact-requests/${this.selectedMessage()!.id}/status`, this.statusUpdateForm)
        .toPromise();

      if (response?.success) {
        this.messageService.add({
          severity: 'success',
          summary: 'Success',
          detail: 'Message status updated successfully',
        });
        this.showStatusDialog.set(false);
        await this.loadMessages();
        await this.loadStats();
      }
    } catch (error: any) {
      this.messageService.add({
        severity: 'error',
        summary: 'Error',
        detail: error?.error?.message || 'Failed to update message status',
      });
    }
  }

  getStatusSeverity(
    status: string
  ): 'success' | 'secondary' | 'info' | 'warning' | 'danger' | 'contrast' | undefined {
    const severities: {
      [key: string]: 'success' | 'secondary' | 'info' | 'warning' | 'danger' | 'contrast';
    } = {
      new: 'danger',
      read: 'info',
      replied: 'success',
      archived: 'secondary',
    };
    return severities[status] || 'info';
  }

  onSearch(): void {
    this.loadMessages();
  }

  onFilterChange(): void {
    this.loadMessages();
  }
}
