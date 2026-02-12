import { Injectable } from '@angular/core';
import { BaseService } from './base.service';
import { HttpClient, HttpParams } from '@angular/common/http';
import { Observable } from 'rxjs';


@Injectable({ providedIn: 'root' })
export class WorkspaceService extends BaseService {
  private readonly endpoint = `${this.baseUrl}/workspaces`;

  constructor(http: HttpClient) {
    super(http);
  }


  getAll(filter: string = '', page: number = 1, perPage: number = 1000, sortColumn?: string, sortDirection?: string): Observable<IWorkspaceResponse> {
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

    return this.http.get<IWorkspaceResponse>(this.endpoint, {
      headers: this.getHeaders(),
      params: params,
    });
  }

 
  getById(id: number): Observable<IWorkspace> {
    return this.http.get<IWorkspace>(`${this.endpoint}/${id}`, {
      headers: this.getHeaders(),
    });
  }


  create(data: Partial<IWorkspace>): Observable<IWorkspaceResponsePOST> {
    return this.http.post<IWorkspaceResponsePOST>(this.endpoint, data, {
      headers: this.getHeaders(),
    });
  }


  update(id: number, data: Partial<IWorkspace>): Observable<IWorkspace> {
    return this.http.put<IWorkspace>(`${this.endpoint}/${id}`, data, {
      headers: this.getHeaders(),
    });
  }

  delete(id: number): Observable<void> {
    return this.http.delete<void>(`${this.endpoint}/${id}`, {
      headers: this.getHeaders(),
    });
  }
}
