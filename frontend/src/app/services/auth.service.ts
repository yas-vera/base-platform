import { Injectable } from '@angular/core';
import { BaseService } from './base.service';
import { HttpClient } from '@angular/common/http';
import { BehaviorSubject, Observable, tap } from 'rxjs';
import { _KEYS } from '../core/constants/keys.constant';

@Injectable({ providedIn: 'root' })
export class AuthService extends BaseService {
  private userSubject = new BehaviorSubject<IUser | null>(this.loadUserFromStorage());
  user$ = this.userSubject.asObservable();

  constructor(http: HttpClient) {
    super(http);
  }

  private loadUserFromStorage(): IUser | null {
    try {
      const raw = localStorage.getItem(_KEYS.USER_INFO);
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  }

  setUser(user: IUser | null) {
    if (user) {
      localStorage.setItem(_KEYS.USER_INFO, JSON.stringify(user));
    } else {
      localStorage.removeItem(_KEYS.USER_INFO);
    }
    this.userSubject.next(user);
  }

  get user() {
    return this.userSubject.value;
  }

  login(data: { email: string; password: string, workspace_id: number }): Observable<LoginResponse> {
    return this.http.post<LoginResponse>(`${this.baseUrl}/login`, data, {
      headers: this.getHeaders(),
    }).pipe(
      tap(res => {
        if (res?.user) this.setUser(res.user);
        if (res?.access_token) localStorage.setItem(_KEYS.ACCESS_TOKEN, res.access_token);
      })
    );
  }

  logout(): Observable<any> {
    return this.http
      .post(`${this.baseUrl}/logout`, {}, { headers: this.getHeaders() })
      .pipe(
        tap(() => {
          this.setUser(null);
          localStorage.removeItem(_KEYS.ACCESS_TOKEN);
        })
      );
  }

  checkWorkspaces(email: string): Observable<any> {
    return this.http.post(`${this.baseUrl}/login/check-workspaces`, { email }, {
      headers: this.getHeaders(),
    });
  }



}

