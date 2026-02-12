// src/app/services/external-auth.service.ts
import { Injectable } from '@angular/core';
import { HttpClient, HttpHeaders, HttpParams } from '@angular/common/http';
import { BehaviorSubject, Observable } from 'rxjs';
import { tap } from 'rxjs/operators';
import { environment } from '../../environments/environment';

interface ExternalLoginResponse {
  access_token: string;
  // otros campos que devuelva la API…
}

interface InteractionResponse {
  questionId?: string;
  text?: string;
  status: 'in_progress' | 'completed' | 'cancelled';
  // otros campos…
}

@Injectable({ providedIn: 'root' })
export class ExternalAuthService {
  private tokenSubject = new BehaviorSubject<string | null>(null);
  token$ = this.tokenSubject.asObservable();

  private baseUrl = environment.apiInterview;

  constructor(private http: HttpClient) {}

  login(data: {
    username: string;
    password: string;
  }): Observable<ExternalLoginResponse> {
    return this.http
      .post<ExternalLoginResponse>(`${this.baseUrl}/authenticate/`, data)
      .pipe(
        tap((res) => {
          // almacena el token en memoria y en localStorage
          this.tokenSubject.next(res.access_token);
          localStorage.setItem('external_api_token', res.access_token);
        })
      );
  }

  logout(): void {
    this.tokenSubject.next(null);
    localStorage.removeItem('external_api_token');
  }

  getHeaders(): HttpHeaders {
    const token =
      this.tokenSubject.value || localStorage.getItem('external_api_token');
    return new HttpHeaders({
      Authorization: `Bearer ${token}`,
      Accept: 'application/json',
    });
  }



}
