import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { BaseService } from './base.service';
import { Observable } from 'rxjs';

@Injectable({ providedIn: 'root' })
export class ForgotPasswordService extends BaseService {

  constructor(http: HttpClient) {
    super(http);
  }

  sendResetEmail(email: string): Observable<any> {
    return this.http.post(`${this.baseUrl}/forgot-password/email`, { email }, {
      headers: this.getHeaders()
    });
  }
    sendResetLink(data: { email: string; workspace_id: number }): Observable<any> {
    return this.http.post(`${this.baseUrl}/forgot-password/send`, data);
    }
  resetPassword(data: { token: string; email: string; password: string; password_confirmation: string }): Observable<any> {
    return this.http.post(`${this.baseUrl}/reset-password`, data, {
      headers: this.getHeaders()
    });
  }
  validateResetToken(data: any): Observable<any> {
    return this.http.post(`${this.baseUrl}/forgot-password/validate`, data);
  }
}
