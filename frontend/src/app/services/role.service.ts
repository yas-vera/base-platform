import { Injectable } from '@angular/core';
import { BaseService } from './base.service';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';


@Injectable({ providedIn: 'root' })
export class RoleService extends BaseService {
  private readonly endpoint = `${this.baseUrl}/roles`;

  constructor(http: HttpClient) {
    super(http);
  }


  getAll(filter: string = '', page: number = 1, perPage: number = 10, sortColumn?: string, sortDirection?: string): Observable<IRoleResponse> {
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
    return this.http.get<IRoleResponse>(this.endpoint, {
      headers: this.getHeaders(),
      params: params,
    });
  }

  getByWorkspaceId(id:number): Observable<IRoleWorkspacesResponse> {
    return this.http.get<IRoleWorkspacesResponse>(`${this.endpoint}/by-workspace/${id}`, {
      headers: this.getHeaders(),
    });
  }

 
  getById(id: number): Observable<IRole> {
    return this.http.get<IRole>(`${this.endpoint}/${id}`, {
      headers: this.getHeaders(),
    });
  }


  create(data: Partial<IRole>): Observable<IRoleResponsePOST> {
    return this.http.post<IRoleResponsePOST>(this.endpoint, data, {
      headers: this.getHeaders(),
    });
  }


  update(id: number, data: Partial<IRole>): Observable<IRole> {
    return this.http.put<IRole>(`${this.endpoint}/${id}`, data, {
      headers: this.getHeaders(),
    });
  }

  delete(id: number): Observable<void> {
    return this.http.delete<void>(`${this.endpoint}/${id}`, {
      headers: this.getHeaders(),
    });
  }
}
