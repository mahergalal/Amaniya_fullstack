import { Component, OnInit, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { ThemeInitializerService } from './core/services/theme-initializer.service';
import { ConnectivityService } from './core/services/connectivity.service';
import { environment } from '../environments/environment';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [RouterOutlet],
  templateUrl: './app.html',
  styleUrl: './app.scss'
})
export class App implements OnInit {
  private themeInitializer = inject(ThemeInitializerService);
  private connectivityService = inject(ConnectivityService);
  title = 'Amaniya Job Portal';

  ngOnInit(): void {
    // Initialize theme system on app startup
    this.themeInitializer.initializeTheme();
    
    // Initialize server connectivity monitoring
    // This will automatically start health checks and clear localStorage when server is offline
    if (!environment.production) {
      console.log('App: Initializing connectivity monitoring');
    }
  }
}
