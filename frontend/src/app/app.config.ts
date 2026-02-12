import {
  ApplicationConfig,
  provideBrowserGlobalErrorListeners,
  provideZonelessChangeDetection,
  importProvidersFrom,
} from '@angular/core';
import { provideRouter } from '@angular/router';

import { routes } from './app.routes';
import {
  provideHttpClient,
  withInterceptors,
  withFetch,
} from '@angular/common/http';
import { LoaderInterceptor } from './core/interceptors/loader.interceptor';

import { HttpClient } from '@angular/common/http';
import {
  TranslateLoader,
  TranslateModule,
  TranslateService,
} from '@ngx-translate/core';
import { TranslateHttpLoader } from '@ngx-translate/http-loader';

import { languageInterceptor } from './core/interceptors/language.interceptor';
import { APP_INITIALIZER, LOCALE_ID } from '@angular/core';
import { appInitializerFactory } from './core/initializers/translate-initializer';
import { provideAnimationsAsync } from '@angular/platform-browser/animations/async';
import { providePrimeNG } from 'primeng/config';
import Aura from '@primeuix/themes/aura';
import localeIt from '@angular/common/locales/it';
import { lastValueFrom } from 'rxjs';
import { registerLocaleData } from '@angular/common';
import { AuthErrorInterceptor } from './core/interceptors/auth-error.interceptor';
import { sessionInterceptor } from './interceptors/session-interceptor';

registerLocaleData(localeIt, 'it-IT');
export function HttpLoaderFactory(http: HttpClient) {
  return new TranslateHttpLoader(http, './assets/i18n/', '.json');
}

export const appConfig: ApplicationConfig = {
  providers: [
    provideBrowserGlobalErrorListeners(),
    provideAnimationsAsync(),
    providePrimeNG({
      theme: {
        preset: Aura,
      },
    }),
    provideZonelessChangeDetection(),
    provideRouter(routes),
    importProvidersFrom(
      TranslateModule.forRoot({
        loader: {
          provide: TranslateLoader,
          useFactory: HttpLoaderFactory,
          deps: [HttpClient],
        },
      })
    ),
    provideHttpClient(
      withFetch(),
      withInterceptors([
        LoaderInterceptor,
        languageInterceptor,
        AuthErrorInterceptor,
        sessionInterceptor
      ])
    ),
    {
      provide: APP_INITIALIZER,
      useFactory: appInitializerFactory,
      deps: [TranslateService], 
      multi: true,
    },
    { provide: LOCALE_ID, useValue: 'it-IT' },
  ],
};
