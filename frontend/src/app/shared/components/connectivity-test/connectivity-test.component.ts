import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ButtonModule } from 'primeng/button';
import { ConnectivityService } from '../../../core/services/connectivity.service';

@Component({
  selector: 'app-connectivity-test',
  standalone: true,
  imports: [CommonModule, ButtonModule],
  template: `
    <div class="connectivity-test-panel" *ngIf="showTestPanel">
      <h4>Connectivity Test Panel</h4>
      <div class="test-buttons">
        <button 
          pButton 
          label="Simulate Network Offline" 
          severity="warning"
          size="small"
          (click)="simulateNetworkOffline()">
        </button>
        <button 
          pButton 
          label="Simulate Network Online" 
          severity="success"
          size="small"
          (click)="simulateNetworkOnline()">
        </button>
        <button 
          pButton 
          label="Simulate Server Offline" 
          severity="danger"
          size="small"
          (click)="simulateServerOffline()">
        </button>
        <button 
          pButton 
          label="Simulate Server Online" 
          severity="info"
          size="small"
          (click)="simulateServerOnline()">
        </button>
      </div>
      <div class="status-info">
        <p><strong>Network:</strong> {{ isNetworkOnline ? 'Online' : 'Offline' }}</p>
        <p><strong>Server:</strong> {{ isServerOnline ? 'Online' : 'Offline' }}</p>
      </div>
    </div>
    <button 
      pButton 
      icon="pi pi-cog"
      [text]="true"
      [rounded]="true"
      size="small"
      class="test-toggle-btn"
      (click)="toggleTestPanel()"
      pTooltip="Toggle Connectivity Test Panel">
    </button>
  `,
  styles: [`
    .connectivity-test-panel {
      position: fixed;
      top: 80px;
      right: 20px;
      background: white;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 16px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      z-index: 1000;
      min-width: 250px;
    }

    .connectivity-test-panel h4 {
      margin: 0 0 12px 0;
      color: #333;
      font-size: 14px;
    }

    .test-buttons {
      display: flex;
      flex-direction: column;
      gap: 8px;
      margin-bottom: 12px;
    }

    .test-buttons button {
      width: 100%;
    }

    .status-info {
      font-size: 12px;
      color: #666;
    }

    .status-info p {
      margin: 4px 0;
    }

    .test-toggle-btn {
      position: fixed;
      top: 20px;
      right: 20px;
      z-index: 1001;
    }

    /* Dark theme support */
    :host-context(.dark-theme) .connectivity-test-panel {
      background: #2d3748;
      border-color: #4a5568;
      color: white;
    }

    :host-context(.dark-theme) .connectivity-test-panel h4 {
      color: white;
    }

    :host-context(.dark-theme) .status-info {
      color: #a0aec0;
    }
  `]
})
export class ConnectivityTestComponent {
  private connectivityService = inject(ConnectivityService);
  
  showTestPanel = false;
  isNetworkOnline = true;
  isServerOnline = true;

  constructor() {
    // Subscribe to connectivity status
    this.connectivityService.connectivityStatus$.subscribe(status => {
      this.isNetworkOnline = status.network;
      this.isServerOnline = status.server;
    });
  }

  toggleTestPanel(): void {
    this.showTestPanel = !this.showTestPanel;
  }

  simulateNetworkOffline(): void {
    this.connectivityService.simulateNetworkOffline();
  }

  simulateNetworkOnline(): void {
    this.connectivityService.simulateNetworkOnline();
  }

  simulateServerOffline(): void {
    this.connectivityService.simulateServerOffline();
  }

  simulateServerOnline(): void {
    this.connectivityService.simulateServerOnline();
  }
}
