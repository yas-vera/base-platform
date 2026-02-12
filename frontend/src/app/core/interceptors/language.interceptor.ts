import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { TranslateService } from '@ngx-translate/core';

export const languageInterceptor: HttpInterceptorFn = (req, next) => {
  const translate = inject(TranslateService); // Inyectar el servicio aquí

  // Obtiene el idioma actual de ngx-translate
  // Prioriza el idioma guardado en localStorage, si existe
  const currentLang = localStorage.getItem('user_language') || translate.currentLang || translate.getDefaultLang();

  // Clona la petición y añade el encabezado Accept-Language
  const modifiedRequest = req.clone({
    setHeaders: {
      'Accept-Language': currentLang
    }
  });

  // Pasa la petición modificada al siguiente manejador
  return next(modifiedRequest);
};