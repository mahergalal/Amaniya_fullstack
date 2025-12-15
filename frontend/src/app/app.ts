import { Component, OnInit, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { ThemeInitializerService } from './core/services/theme-initializer.service';
import { ConnectivityService } from './core/services/connectivity.service';
import { InactivityService } from './core/services/inactivity.service';
import { AuthService } from './core/services/auth.service';
import { ChatbotWidgetComponent } from './features/chatbot/chatbot-widget/chatbot-widget.component';
import { environment } from '../environments/environment';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [RouterOutlet, ChatbotWidgetComponent],
  templateUrl: './app.html',
  styleUrl: './app.scss'
})
export class App implements OnInit {
  private themeInitializer = inject(ThemeInitializerService);
  private connectivityService = inject(ConnectivityService);
  private inactivityService = inject(InactivityService);
  private authService = inject(AuthService);
  title = 'Amaniya Job Portal';

  ngOnInit(): void {
    // Initialize theme system on app startup
    this.themeInitializer.initializeTheme();
    
    // Initialize server connectivity monitoring
    // This will automatically start health checks and clear localStorage when server is offline
    if (!environment.production) {
      console.log('App: Initializing connectivity monitoring');
    }
    
    // Initialize inactivity monitoring if user is authenticated
    if (this.authService.isAuthenticated()) {
      this.inactivityService.startMonitoring();
      
      if (!environment.production) {
        console.log('App: Started inactivity monitoring (10 minute timeout)');
      }
    }
    
    // Listen for inactivity warnings
    this.inactivityService.warning$.subscribe((remainingSeconds) => {
      console.warn(`Session will expire in ${remainingSeconds} seconds due to inactivity`);
      // You can show a toast notification here if desired
    });
  }
}
