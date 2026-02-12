import { Injectable } from '@angular/core';
import { BaseService } from './base.service';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';


@Injectable({ providedIn: 'root' })
export class PermissionsService extends BaseService {
  private readonly endpoint = `${this.baseUrl}/permissions`;

  constructor(http: HttpClient) {
    super(http);
  }


  getAll(filter: string = '', page: number = 1, perPage: number = 10, sortColumn?: string, sortDirection?: string): Observable<IPermissionsResponse> {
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

    return this.http.get<IPermissionsResponse>(this.endpoint, {
      headers: this.getHeaders(),
      params: params,
    });
  }

  getPermissionsByWorkspace(id: number): Observable<IPermissions> {
    return this.http.get<IPermissions>(`${this.endpoint}/by-workspace/${id}`, {
      headers: this.getHeaders(),
    });
  }

 
  getById(id: number): Observable<IPermissions> {
    return this.http.get<IPermissions>(`${this.endpoint}/${id}`, {
      headers: this.getHeaders(),
    });
  }


  create(data: Partial<IPermissions>): Observable<IPermissions> {
    return this.http.post<IPermissions>(this.endpoint, data, {
      headers: this.getHeaders(),
    });
  }


  update(id: number, data: Partial<IPermissions>): Observable<IPermissions> {
    return this.http.put<IPermissions>(`${this.endpoint}/${id}`, data, {
      headers: this.getHeaders(),
    });
  }

  delete(id: number): Observable<void> {
    return this.http.delete<void>(`${this.endpoint}/${id}`, {
      headers: this.getHeaders(),
    });
  }
}
