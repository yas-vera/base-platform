import { Injectable } from '@angular/core';
import { BaseService } from './base.service';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';



export interface IExternalCredentials {
  email: string;
  password_hash: string;
  workspace_id: number;
}


@Injectable({ providedIn: 'root' })
export class UsersService extends BaseService {
  private readonly endpoint = `${this.baseUrl}/users`;

  constructor(http: HttpClient) {
    super(http);
  }


  getAll(filter: string = '', page: number = 1, perPage: number = 10, sortColumn?: string, sortDirection?: string): Observable<IApiResponse> {
    let params: any = new HttpParams()
      .set('page', page.toString())
      .set('per_page', perPage.toString());

    if (filter && filter.trim().length > 0) {
      params = params.set('filter', filter);
    }

    if (sortColumn) {
      params = params.set('sort_by', sortColumn);
    }

    if (sortDirection) {
      params = params.set('sort_dir', sortDirection);
    }

    return this.http.get<IApiResponse>(this.endpoint, {
      headers: this.getHeaders(),
      params: params,
    });
  }

  getById(id: number): Observable<IUser> {
    return this.http.get<IUser>(`${this.endpoint}/${id}`, {
      headers: this.getHeaders(),
    });
  }


  create(data: Partial<IUser>): Observable<IUsersPayload> {
    return this.http.post<IUsersPayload>(this.endpoint, data, {
      headers: this.getHeaders(),
    });
  }


  update(id: number, data: Partial<IUser>): Observable<IUser> {
    return this.http.put<IUser>(`${this.endpoint}/${id}`, data, {
      headers: this.getHeaders(),
    });
  }

  delete(id: number): Observable<void> {
    return this.http.delete<void>(`${this.endpoint}/${id}`, {
      headers: this.getHeaders(),
    });
  }

  changePassword(passwordData: { current_password: string, new_password: string, new_password_confirmation: string }): Observable<any> {
    return this.http.put(`${this.baseUrl}/user/password`, passwordData, {
      headers: this.getHeaders(),
    });
  }

  updateProfile(data: Partial<IProfile>): Observable<IUser> {
    return this.http.put<IUser>(`${this.baseUrl}/user/profile`, data, {
      headers: this.getHeaders(),
    });
  }

  getExternalCredentials(): Observable<IExternalCredentials> {
    return this.http.get<IExternalCredentials>(`${this.endpoint}/external-credentials`, {
      headers: this.getHeaders(),
    });
  }

}