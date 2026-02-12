import {
  HttpInterceptorFn,
  HttpRequest,
  HttpHandlerFn,
  HttpEvent,
  HttpErrorResponse,
} from '@angular/common/http';
import { inject } from '@angular/core';
import { Router } from '@angular/router';
import { TranslateService } from '@ngx-translate/core'; 
import { Observable, throwError } from 'rxjs';
import { catchError } from 'rxjs/operators';
import { NotificationService } from '../../core/services/notification/notification.service';

export const AuthErrorInterceptor: HttpInterceptorFn = (
  req: HttpRequest<unknown>,
  next: HttpHandlerFn
): Observable<HttpEvent<unknown>> => {
  const router = inject(Router);
  const translateService = inject(TranslateService);
  const notificationService = inject(NotificationService);

  return next(req).pipe(
    catchError((error: HttpErrorResponse) => {
      if (error.status === 401) {
        console.error('Error 401: No autorizado', error);

        const errorMessage = translateService.instant(
          'MESSAGES.SESSION_EXPIRED'
        );
        notificationService.showError(errorMessage);

        //router.navigate(['/login']);
        localStorage.removeItem('authToken');
      } else if (error.status === 403) {
        console.error('Error 403: Acceso denegado', error);

        const errorMessage = error?.error?.message || translateService.instant('MESSAGES.ACCESS_DENIED');
        notificationService.showError(errorMessage);
      }

      return throwError(() => error);
    })
  );
};
