import { Component, OnInit, inject } from '@angular/core';
import { RouterOutlet } from '@angular/router';
import { ThemeInitializerService } from './core/services/theme-initializer.service';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [RouterOutlet],
  templateUrl: './app.html',
  styleUrl: './app.scss'
})
export class App implements OnInit {
  private themeInitializer = inject(ThemeInitializerService);
  title = 'Amaniya Job Portal';

  ngOnInit(): void {
    // Initialize theme system on app startup
    this.themeInitializer.initializeTheme();
  }
}
