import { Component, inject, OnInit, ViewChild } from '@angular/core';
import { WorkspaceService } from '../../services/workspace.service';
import { MatTableDataSource, MatTableModule } from '@angular/material/table';
import {
  MatPaginator,
  MatPaginatorModule,
  PageEvent,
} from '@angular/material/paginator';
import { MatSort, MatSortModule } from '@angular/material/sort';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatButtonModule } from '@angular/material/button';
import { CommonModule } from '@angular/common';
import { MatIconModule } from '@angular/material/icon';
import { MatDialog } from '@angular/material/dialog';
import { WorkspaceForm } from './workspace-form/workspace-form';
import { ConfirmDialog } from '../../shared/components/confirm-dialog/confirm-dialog';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { CustomSearchInputComponent } from '../../shared/components/custom-search-input/custom-search-input.component';
import { DatePipe } from '@angular/common';
import { NotificationService } from '../../core/services/notification/notification.service';
import { HttpErrorResponse } from '@angular/common/http';
import { debounceTime, distinctUntilChanged, Subject } from 'rxjs';
import { UsersService } from '../../services/users.service';
import { DefaultUserInfoDialogComponent } from '../../shared/components/default-user-info-dialog/default-user-info-dialog.component';
import { RoleService } from '../../services/role.service';

@Component({
  selector: 'app-workspace',
  imports: [
    CommonModule,
    MatTableModule,
    MatPaginatorModule,
    MatSortModule,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatIconModule,
    CustomSearchInputComponent,
    TranslateModule,
  ],
  templateUrl: './workspace.html',
  styleUrl: './workspace.scss',
})
export class Workspace implements OnInit {
  private workspaceService = inject(WorkspaceService);
  private usersService = inject(UsersService);
  private dialog = inject(MatDialog);
  private notificationService = inject(NotificationService);
  private translate = inject(TranslateService);
  private filterSubject = new Subject<string>();
  private roleService = inject(RoleService);

  displayedColumns: string[] = [
    'id',
    'name',
    'slug',
    'created_at',
    'updated_at',
    'actions',
  ];

  dataSource = new MatTableDataSource<IWorkspace>();
  totalItems = 0;
  currentPage = 1;
  pageSize = 10;
  filterValue = '';

  sortActive: string = '';
  sortDirection: 'asc' | 'desc' = 'asc';
  hoveredColumn: string | null = null;

  isLoading = false;
  highlightedRowId: number | null = null;
  @ViewChild(MatPaginator) paginator!: MatPaginator;
  @ViewChild(MatSort) sort!: MatSort;
  ngOnInit() {
    this.sortActive = 'id';
    this.sortDirection = 'asc';
    this.getWorkspaces();

    this.filterSubject
      .pipe(debounceTime(400), distinctUntilChanged())
      .subscribe((filterValue) => {
        this.filterValue = filterValue.trim().toLowerCase();
        this.currentPage = 1;
        this.getWorkspaces();
      });
  }

  toggleSort(column: string) {
    if (this.sortActive === column) {
      this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
      this.sortActive = column;
      this.sortDirection = 'asc';
    }
    this.getWorkspaces();
  }

  openForm(workspace?: IWorkspace) {
    const dialogRef = this.dialog.open(WorkspaceForm, {
      width: '400px',
      data: workspace || null,
    });

    dialogRef.afterClosed().subscribe((result) => {
      if (result) {
        const workspaceData = result.workspace ?? result;
        const defaultUser = result.user ?? null;

        if (workspace) {
          this.workspaceService.update(workspace.id, workspaceData).subscribe({
            next: () => {
              this.getWorkspaces();
              setTimeout(() => {
                this.highlightedRowId = workspace.id;
                setTimeout(() => (this.highlightedRowId = null), 2000);
              }, 300);
              this.notificationService.showSuccess(
                this.translate.instant('MESSAGES.WORKSPACES_EDIT_SUSCCES')
              );
            },
            error: (err: HttpErrorResponse) => {
              const msgErr = err.error.message;
              this.notificationService.showError(
                msgErr || 'Error edit Workspace'
              );
            },
          });
        } else {
          this.workspaceService.create(workspaceData).subscribe({
            next: (createdWorkspace) => {
              if (defaultUser) {
                const workspaceId =
                  (createdWorkspace as any).id ??
                  (createdWorkspace as any).data?.id;

                const adminPermissions = [
                  'view users',
                  'create users',
                  'edit users',
                  'delete users',
                  'assign roles',
                  'assign permissions',
                  'view roles',
                  'create roles',
                  'edit roles',
                  'delete roles',
                  'view permissions',
                  'create permissions',
                  'edit permissions',
                  'delete permissions'
                ];

                this.roleService
                  .create({
                    name: 'administrator',
                    guard_name: 'api',
                    workspace_id: workspaceId,
                    permissions: adminPermissions,
                  })
                  .subscribe({
                    next: () =>
                      console.log(
                        `Role administrator creado en workspace ${workspaceId}`
                      ),
                    error: (err) =>
                      console.error('Error creando role administrator', err),
                  });

                if (!workspaceId) {
                  console.error(
                    'No se pudo determinar el ID del workspace creado para asociar el usuario por defecto.',
                    createdWorkspace
                  );
                  this.notificationService.showError(
                    this.translate.instant(
                      'MESSAGES.WORKSPACES_CREATE_USER_NO_WORKSPACE'
                    ) || 'Workspace created but user could not be linked.'
                  );
                  const newId = createdWorkspace?.data.id;
                  const newTotal = createdWorkspace?.meta?.total;
                  if (newTotal !== undefined && newTotal > 0) {
                    this.currentPage = Math.ceil(newTotal / this.pageSize);
                  }
                 
                  setTimeout(() => {
                    this.highlightedRowId = newId;
                    setTimeout(() => (this.highlightedRowId = null), 2000);
                  }, 300);
                   this.getWorkspaces();
                  return;
                }

                let rolesValue: any = defaultUser.roles;
                if (typeof rolesValue === 'string' && rolesValue) {
                  rolesValue = [rolesValue];
                } else if (!Array.isArray(rolesValue)) {
                  rolesValue = [];
                }

                const userPayload: any = {
                  name: defaultUser.name,
                  email: defaultUser.email,
                  password: defaultUser.password,
                  roles: rolesValue,
                  workspace_id: workspaceId,
                  permissions: [],
                };

                this.usersService.create(userPayload).subscribe({
                  next: () => {
                    this.notificationService.showSuccess(
                      this.translate.instant('MESSAGES.USER_CREATE_SUSCCES')
                    );

                    const roleLabel =
                      typeof defaultUser.roles === 'string'
                        ? defaultUser.roles
                        : Array.isArray(defaultUser.roles)
                        ? defaultUser.roles[0]
                        : '';

                    this.dialog.open(DefaultUserInfoDialogComponent, {
                      width: '400px',
                      data: {
                        name: defaultUser.name,
                        email: defaultUser.email,
                        password: defaultUser.password,
                        role: roleLabel,
                      },
                    });
                  const newId = createdWorkspace?.data.id;
                  const newTotal = createdWorkspace?.meta?.total;
                  if (newTotal !== undefined && newTotal > 0) {
                    this.currentPage = Math.ceil(newTotal / this.pageSize);
                  }
                 
                  setTimeout(() => {
                    this.highlightedRowId = newId;
                    setTimeout(() => (this.highlightedRowId = null), 2000);
                  }, 300);
                    this.getWorkspaces();
                  },
                  error: (err: HttpErrorResponse) => {
                    const msgErr = err.error.message;
                    this.notificationService.showError(
                      msgErr || 'Error create User'
                    );
                    const newId = createdWorkspace?.data.id;
                    const newTotal = createdWorkspace?.meta?.total;
                    if (newTotal !== undefined && newTotal > 0) {
                      this.currentPage = Math.ceil(newTotal / this.pageSize);
                    }
                  
                    setTimeout(() => {
                      this.highlightedRowId = newId;
                      setTimeout(() => (this.highlightedRowId = null), 2000);
                    }, 300);
                    this.getWorkspaces();
                  },
                });
              } else {
                  const newId = createdWorkspace?.data.id;
                  const newTotal = createdWorkspace?.meta?.total;
                  if (newTotal !== undefined && newTotal > 0) {
                    this.currentPage = Math.ceil(newTotal / this.pageSize);
                  }
                 
                  setTimeout(() => {
                    this.highlightedRowId = newId;
                    setTimeout(() => (this.highlightedRowId = null), 2000);
                  }, 300);
                this.getWorkspaces();
              }

              this.notificationService.showSuccess(
                this.translate.instant('MESSAGES.WORKSPACES_CREATE_SUSCCES')
              );
            },
            error: (err: HttpErrorResponse) => {
              console.error('Error creating workspace:', err);

              const msgErr = err.error.message;
              this.notificationService.showError(
                msgErr || 'Error create Workspace'
              );
            },
          });
        }
      }
    });
  }
  getWorkspaces() {
    this.isLoading = true;
    const sortColumn = this.sortActive || '';
    const sortDirection = this.sortDirection || '';
    this.workspaceService
      .getAll(
        this.filterValue,
        this.currentPage,
        this.pageSize,
        sortColumn,
        sortDirection
      )
      .subscribe({
        next: (response) => {
          this.dataSource.data = response.data;
          this.totalItems = response.total;
          this.pageSize = response.per_page;
          this.currentPage = response.current_page;
          this.isLoading = false;
          if (this.paginator) {
            this.paginator.pageIndex = this.currentPage - 1;
            this.paginator.pageSize = this.pageSize;
            this.paginator.length = this.totalItems;
          }
        },
        error: (err) => {
          console.error('Error:', err);
          this.isLoading = false;
        },
      });
  }

  applyFilter(filterValue: string) {
    this.filterSubject.next(filterValue);
  }

  onPageChange(event: PageEvent): void {
    this.currentPage = event.pageIndex + 1;
    this.pageSize = event.pageSize;
    this.getWorkspaces();
  }

  edit(workspace: IWorkspace) {
    console.log('Edit workspace:', workspace);
    this.openForm(workspace);
  }

  delete(workspace: IWorkspace) {
    console.log('Delete workspace:', workspace);
    const translatedTitle = this.translate.instant(
      'MESSAGES.DELETE_WORKSPACES_TITLE'
    );
    const translatedMessage = this.translate.instant(
      'MESSAGES.DELETE_WORKSPACES_MESSAGE',
      { name: workspace.name }
    );

    const dialogRef = this.dialog.open(ConfirmDialog, {
      width: '350px',
      data: {
        title: translatedTitle,
        message: translatedMessage,
      },
    });

    dialogRef.afterClosed().subscribe((confirmed) => {
      if (confirmed) {
        this.workspaceService.delete(workspace.id).subscribe(() => {
          this.notificationService.showSuccess(
            this.translate.instant('MESSAGES.DELETE_WORKSPACES_SUSCCES')
          );
          this.getWorkspaces();
        });
      }
    });
  }
}
