// @ts-nocheck - SSR file, only used during SSR build
import { bootstrapApplication } from '@angular/platform-server';
import { App } from './app/app';
import { appConfig } from './app/app.config.server';

const bootstrap = () => bootstrapApplication(App, appConfig);

export default bootstrap;

