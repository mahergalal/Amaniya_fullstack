import { environment } from '../../../environments/environment';

/**
 * Logger utility that disables console output in production
 * This prevents console statements from appearing in the browser console
 */
class Logger {
  private isProduction = environment.production;

  log(...args: any[]): void {
    if (!this.isProduction) {
     // console.log(...args);
    }
  }

  warn(...args: any[]): void {
    if (!this.isProduction) {
     // console.warn(...args);
    }
  }

  error(...args: any[]): void {
    if (!this.isProduction) {
     // console.error(...args);
    }
  }

  info(...args: any[]): void {
    if (!this.isProduction) {
      //console.info(...args);
    }
  }

  debug(...args: any[]): void {
    if (!this.isProduction) {
     // console.debug(...args);
    }
  }
}

export const logger = new Logger();

/**
 * Override global console methods to disable them in production
 * This ensures all console statements throughout the app are silenced in production
 */
export function disableConsoleInProduction(): void {
  if (environment.production) {
    // Override all console methods to be no-ops in production
    const noop = () => {};
    
   // console.log = noop;
   // console.warn = noop;
   // console.error = noop;
   // console.info = noop;
   // console.debug = noop;
   // console.trace = noop;
   // console.table = noop;
   // console.group = noop;
   // console.groupEnd = noop;
   // console.groupCollapsed = noop;
   // console.time = noop;
   // console.timeEnd = noop;
   // console.count = noop;
   // console.clear = noop;
  }
}

