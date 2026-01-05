import { bootstrapApplication } from '@angular/platform-browser';
import { appConfig } from './app/app.config';
import { App } from './app/app';
import { disableConsoleInProduction } from './app/core/utils/logger.util';
import { environment } from './environments/environment';

// Disable console output in production before app starts
disableConsoleInProduction();

bootstrapApplication(App, appConfig)
  .catch((err) => {
    // Only log in development
    if (!environment.production) {
     // console.error(err);
    }
  });
