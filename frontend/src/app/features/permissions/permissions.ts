import { CommonModule } from '@angular/common';
import { Component, inject, ViewChild } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatPaginator, MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatSort, MatSortModule } from '@angular/material/sort';
import { MatTableDataSource, MatTableModule } from '@angular/material/table';
import { PermissionsService } from '../../services/permission.services';
import { MatDialog } from '@angular/material/dialog';
import { PermissionsForm } from './permissions-form/permissions-form';
import { ConfirmDialog } from '../../shared/components/confirm-dialog/confirm-dialog';
import { CustomSearchInputComponent } from '../../shared/components/custom-search-input/custom-search-input.component';
import { NotificationService } from '../../core/services/notification/notification.service';
import { HttpErrorResponse } from '@angular/common/http';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { _KEYS } from '../../core/constants/keys.constant';
import { DatePipe } from '@angular/common';
import { debounceTime, distinctUntilChanged, Subject } from 'rxjs';

@Component({
  selector: 'app-permissions',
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
    DatePipe,
  ],
  templateUrl: './permissions.html',
  styleUrl: './permissions.scss',
})
export class Permissions {
  private permissionService = inject(PermissionsService);
  private dialog = inject(MatDialog);
  private notificationService = inject(NotificationService);
  private translate = inject(TranslateService);
  private filterSubject = new Subject<string>();

  allPossibleColumns: string[] = [
    'id',
    'workspaces',
    'name',
    'created_at',
    'updated_at',
  ];

  displayedColumns: string[] = [];

  dataSource = new MatTableDataSource<IPermissions>();
  totalItems = 0;
  currentPage = 1;
  pageSize = 10;
  filterValue = '';

  sortActive: string = '';
  sortDirection: 'asc' | 'desc' = 'asc';
  hoveredColumn: string | null = null;

  isLoading = false;
  public currentUserIsSuperAdmin: boolean = false;

  @ViewChild(MatPaginator) paginator!: MatPaginator;
  @ViewChild(MatSort) sort!: MatSort;

  ngOnInit() {
    this.sortActive = 'id';
    this.sortDirection = 'asc';
    this.getPermissions();
    this.currentUserIsSuperAdmin = this.isSuperAdmin;
    this.updateDisplayedColumns();

    this.filterSubject.pipe(
              debounceTime(400),
              distinctUntilChanged()
    ).subscribe(filterValue => {
      this.filterValue = filterValue.trim().toLowerCase();
      this.currentPage = 1;
      this.getPermissions();
    });
  }

  toggleSort(column: string) {
    if (this.sortActive === column) {
      this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
      this.sortActive = column;
      this.sortDirection = 'asc';
    }
    this.getPermissions();
  }

  get isSuperAdmin() {
    const userRaw = localStorage.getItem(_KEYS.USER_INFO);

    if (!userRaw) return false;

    try {
      const user = JSON.parse(userRaw);
      return user.roles?.includes(_KEYS.SUPERADMIN);
    } catch (error) {
      console.error('Error parsing user from localStorage:', error);
      return false;
    }
  }

  private updateDisplayedColumns(): void {
    if (this.currentUserIsSuperAdmin) {
      this.displayedColumns = [...this.allPossibleColumns];
    } else {
      this.displayedColumns = this.allPossibleColumns.filter(
        (col) => col !== 'workspaces'
      );
    }
  }

  openForm(permission?: IPermissions) {
    const dialogRef = this.dialog.open(PermissionsForm, {
      width: '400px',
      data: permission || null,
    });

    dialogRef.afterClosed().subscribe((result) => {
      if (result) {
        if (permission) {
          this.permissionService.update(permission.id, result).subscribe({
            next: () => {
              this.getPermissions();
              this.notificationService.showSuccess(
                this.translate.instant('MESSAGES.PERMISSION_EDIT_SUSCCES')
              );
            },
            error: (err: HttpErrorResponse) => {
              console.log(err);
              const msgErr = err.error.message;
              console.log(err);
              this.notificationService.showError(
                msgErr || 'Error create Permission'
              );
            },
          });
        } else {
          this.permissionService.create(result).subscribe({
            next: () => {
              this.getPermissions();
              this.notificationService.showSuccess(
                this.translate.instant('MESSAGES.PERMISSION_CREATE_SUSCCES')
              );
            },
            error: (err: HttpErrorResponse) => {
              console.error('Error creating Permission:', err);
              const msgErr = err.error.message;
              this.notificationService.showError(
                msgErr || 'Error create Permission'
              );
            },
          });
        }
      }
    });
  }

  getPermissions() {
    this.isLoading = true;
    const sortColumn = this.sortActive || '';
    const sortDirection = this.sortDirection || '';
    this.permissionService.getAll(this.filterValue, this.currentPage, this.pageSize, sortColumn, sortDirection).subscribe({
      next: (response) => {
        this.dataSource.data = response.data;
        this.totalItems = response.total;
        this.pageSize = response.per_page;
        this.currentPage = response.current_page;
        this.isLoading = false;
      },
      error: (err) => {
        console.error('Error:', err);
        const msgError = err.error.message
        this.notificationService.showError(msgError || 'Error Not Found');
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
    this.getPermissions();
  }

  edit(permission: IPermissions) {
    console.log('Edit permission:', permission);
    this.openForm(permission);
  }

  delete(workspace: IPermissions) {
    console.log('Delete workspace:', workspace);

    const translatedTitle = this.translate.instant(
      'MESSAGES.DELETE_PERMISSION_TITLE'
    );
    const translatedMessage = this.translate.instant(
      'MESSAGES.DELETE_PERMISSION_MESSAGE',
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
        this.permissionService.delete(workspace.id).subscribe(() => {
          this.notificationService.showSuccess(
            this.translate.instant('MESSAGES.DELETE_PERMISSION_SUSCCES')
          );
          
          this.getPermissions();
        });
      }
    });
  }
}
