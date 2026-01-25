export const environment = {
  production: false,
  // For local development, use localhost. For production testing, use the production API
  // apiUrl: 'http://localhost:8000/api/v1',
  apiUrl: 'https://amaniyajobs.com/api/v1',
  baseUrl: 'https://amaniyajobs.com', // Base URL for API (without /api/v1); also used for Echo authEndpoint
  appName: 'Amaniya Job Portal',
  siteUrl: 'http://localhost:4200',
  googleClientId: '850571989401-k9n75dh3u562sfcfp4g2lh50aakp7gke.apps.googleusercontent.com',
  defaultLanguage: 'en',
  /** Pusher key for Laravel Echo real-time. Set in .env/build for production. If empty, real-time is disabled. */
  pusherKey: undefined as string | undefined,
  /** Pusher cluster (e.g. mt1, eu). Optional. */
  pusherCluster: undefined as string | undefined,
};

