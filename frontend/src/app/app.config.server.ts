// @ts-nocheck - SSR file, only used during SSR build
import {
  ApplicationConfig,
  mergeApplicationConfig,
} from '@angular/core';
import { provideServerRendering } from '@angular/platform-server';
import { appConfig as clientAppConfig } from './app.config';

const serverConfig: ApplicationConfig = {
  providers: [
    provideServerRendering(),
  ],
};

export const appConfig = mergeApplicationConfig(clientAppConfig, serverConfig);

