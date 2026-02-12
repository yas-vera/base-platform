import { TranslateService } from '@ngx-translate/core';
import { HttpClient } from '@angular/common/http'; 
import { TranslateHttpLoader } from '@ngx-translate/http-loader'; 
import { filter, take } from 'rxjs/operators'; 

export function HttpLoaderFactory(http: HttpClient) {
  return new TranslateHttpLoader(http, './assets/i18n/', '.json');
}

// Función de inicialización
export function appInitializerFactory(translate: TranslateService) {
  return () => new Promise<void>(resolve => {
   
    translate.addLangs(['en', 'es', 'it']);

    let storedLang = localStorage.getItem('user_language');
    const browserLang = translate.getBrowserLang();
    let langToUse: string;

    if (storedLang && translate.getLangs().includes(storedLang)) {
      langToUse = storedLang;
    } else if (browserLang && translate.getLangs().includes(browserLang)) {
      langToUse = browserLang;
      localStorage.setItem('user_language', langToUse); 
    } else {
      langToUse = 'en'; 
      localStorage.setItem('user_language', langToUse); 
    }

    translate.setDefaultLang('en');

    translate.use(langToUse).subscribe({
      next: () => {
        resolve(); 
      },
      error: (err) => {
        console.error(`Error al cargar el idioma ${langToUse}:`, err);
        resolve();
      }
    });
  });
}