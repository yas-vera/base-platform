// permission.service.ts
import { Injectable } from '@angular/core';
import { AuthService } from './auth.service';
import { Observable, of } from 'rxjs';
import { map, take, switchMap } from 'rxjs/operators';
import { _KEYS } from '../core/constants/keys.constant';

@Injectable({ providedIn: 'root' })
export class PermissionGetService {
  constructor(private auth: AuthService) {}

  private getEffectivePermissions(): string[] {
    const user = this.auth.user;
    if (user && Array.isArray(user.permissions_all)) {
      return user.permissions_all;
    }

    try {
      const raw = localStorage.getItem(_KEYS.USER_INFO);
      if (!raw) {
        return [];
      }
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed.permissions_all)
        ? parsed.permissions_all
        : [];
    } catch (err) {
      return [];
    }
  }

  // Síncrono: uso rápido en templates o lógica TS
  hasPermission(permission: string): boolean {
    const perms = this.getEffectivePermissions();
    return perms.includes(permission);
  }

  // Síncrono: todos los permisos requeridos
  hasPermissions(required: string[]): boolean {
    const perms = this.getEffectivePermissions();
    return required.every((p) => perms.includes(p));
  }

  // Observador de permisos para reaccionar a cambios de user$
  observePermissions(): Observable<string[]> {
    return this.auth.user$.pipe(
      map((u) =>
        u && Array.isArray(u.permissions_all) ? u.permissions_all : []
      )
    );
  }

  // Útil en guards asíncronos: espera al primer valor de user$ y evalúa
  ensurePermissions$(required: string[]): Observable<boolean> {
    return this.auth.user$.pipe(
      take(1),
      map((u) => {
        if (!u) return false;
        const perms = Array.isArray(u.permissions_all) ? u.permissions_all : [];
        return required.every((p) => perms.includes(p));
      })
    );
  }
}
