// src/app/services/session.service.ts
import { Injectable } from '@angular/core';
import { v4 as uuidv4 } from 'uuid';

@Injectable({
  providedIn: 'root',
})
export class SessionService {
  private sessionIdKey = 'session_tracking_id';

  constructor() {}

  public getSessionId(): string {
    let sessionId = localStorage.getItem(this.sessionIdKey);

    // Si el ID de sesión no existe, lo creamos y lo guardamos.
    if (!sessionId) {
      sessionId = uuidv4();
      localStorage.setItem(this.sessionIdKey, sessionId);
    }

    return sessionId;
  }

  public clearSessionId(): void {
    localStorage.removeItem(this.sessionIdKey);
  }
}
