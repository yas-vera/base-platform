// src/app/interceptors/session.interceptor.ts
import { HttpInterceptorFn } from '@angular/common/http';
import { inject } from '@angular/core';
import { SessionService } from '../services/session.service';

export const sessionInterceptor: HttpInterceptorFn = (req, next) => {
  const sessionService = inject(SessionService);
  const sessionId = sessionService.getSessionId();

  const modifiedRequest = req.clone({
    setHeaders: {
      'X-Session-ID': sessionId,
    },
  });

  return next(modifiedRequest);
};
