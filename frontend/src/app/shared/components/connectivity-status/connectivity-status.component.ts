import { Component, inject, OnInit, OnDestroy } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ConnectivityService } from '../../../core/services/connectivity.service';
import { Subscription } from 'rxjs';

@Component({
  selector: 'app-connectivity-status',
  standalone: true,
  imports: [CommonModule],
  template: `
    <!-- Network Offline Banner -->
    <div *ngIf="!isNetworkOnline" class="connectivity-banner network-offline">
      <div class="banner-content">
        <i class="pi pi-wifi-off"></i>
        <span>No internet connection. Please check your WiFi or network settings.</span>
      </div>
    </div>

    <!-- Network Restored Banner -->
    <div *ngIf="isNetworkOnline && wasNetworkOffline" class="connectivity-banner network-online">
      <div class="banner-content">
        <i class="pi pi-wifi"></i>
        <span>Internet connection restored!</span>
      </div>
    </div>

    <!-- Server Offline Banner -->
    <div *ngIf="isNetworkOnline && !isServerOnline" class="connectivity-banner server-offline">
      <div class="banner-content">
        <i class="pi pi-server"></i>
        <span>Server is offline. Please check your connection or try again later.</span>
      </div>
    </div>

    <!-- Server Online Banner -->
    <div *ngIf="isNetworkOnline && isServerOnline && wasServerOffline" class="connectivity-banner server-online">
      <div class="banner-content">
        <i class="pi pi-check-circle"></i>
        <span>Server is back online!</span>
      </div>
    </div>
  `,
  styles: [`
    .connectivity-banner {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 9999;
      padding: 12px 20px;
      font-weight: 500;
      text-align: center;
      animation: slideDown 0.3s ease-out;
    }

    .connectivity-banner.network-offline {
      background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
      color: white;
      box-shadow: 0 2px 10px rgba(245, 158, 11, 0.3);
    }

    .connectivity-banner.network-online {
      background: linear-gradient(135deg, #10b981 0%, #059669 100%);
      color: white;
      box-shadow: 0 2px 10px rgba(16, 185, 129, 0.3);
    }

    .connectivity-banner.server-offline {
      background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
      color: white;
      box-shadow: 0 2px 10px rgba(239, 68, 68, 0.3);
    }

    .connectivity-banner.server-online {
      background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
      color: white;
      box-shadow: 0 2px 10px rgba(59, 130, 246, 0.3);
    }

    .banner-content {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .banner-content i {
      font-size: 1.1rem;
    }

    @keyframes slideDown {
      from {
        transform: translateY(-100%);
        opacity: 0;
      }
      to {
        transform: translateY(0);
        opacity: 1;
      }
    }

    /* Add top padding to body when banner is shown */
    :host-context(body) {
      padding-top: 0;
    }

    .connectivity-banner.network-offline ~ *,
    .connectivity-banner.server-offline ~ * {
      margin-top: 60px;
    }
  `]
})
export class ConnectivityStatusComponent implements OnInit, OnDestroy {
  private connectivityService = inject(ConnectivityService);
  private subscription?: Subscription;

  // Network connectivity
  isNetworkOnline = true;
  wasNetworkOffline = false;

  // Server connectivity
  isServerOnline = true;
  wasServerOffline = false;

  ngOnInit(): void {
    // Subscribe to connectivity status changes
    this.subscription = this.connectivityService.connectivityStatus$.subscribe(status => {
      // Handle network connectivity changes
      if (!status.network && this.isNetworkOnline) {
        // Network just went offline
        this.wasNetworkOffline = true;
        this.isNetworkOnline = false;
        
        // Hide the "back online" message after 3 seconds
        setTimeout(() => {
          this.wasNetworkOffline = false;
        }, 3000);
      } else if (status.network && !this.isNetworkOnline) {
        // Network is back online
        this.isNetworkOnline = true;
        this.wasNetworkOffline = true;
        
        // Hide the "back online" message after 3 seconds
        setTimeout(() => {
          this.wasNetworkOffline = false;
        }, 3000);
      }

      // Handle server connectivity changes
      if (!status.server && this.isServerOnline) {
        // Server just went offline
        this.wasServerOffline = true;
        this.isServerOnline = false;
        
        // Hide the "back online" message after 3 seconds
        setTimeout(() => {
          this.wasServerOffline = false;
        }, 3000);
      } else if (status.server && !this.isServerOnline) {
        // Server is back online
        this.isServerOnline = true;
        this.wasServerOffline = true;
        
        // Hide the "back online" message after 3 seconds
        setTimeout(() => {
          this.wasServerOffline = false;
        }, 3000);
      }
    });
  }

  ngOnDestroy(): void {
    if (this.subscription) {
      this.subscription.unsubscribe();
    }
  }
}
