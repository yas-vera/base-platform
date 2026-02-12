import { Component, inject, ViewChild } from '@angular/core';
import { CommonModule } from '@angular/common';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatPaginator, MatPaginatorModule, PageEvent } from '@angular/material/paginator';
import { MatSort, MatSortModule, Sort } from '@angular/material/sort';
import { MatTableDataSource, MatTableModule } from '@angular/material/table';
import { UsersService } from '../../services/users.service';
import { MatDialog } from '@angular/material/dialog';
import { UsersForm } from './users-form/users-form.components';
import { ConfirmDialog } from '../../shared/components/confirm-dialog/confirm-dialog';
import { CustomSearchInputComponent } from '../../shared/components/custom-search-input/custom-search-input.component';
import { NotificationService } from '../../core/services/notification/notification.service';
import { HttpErrorResponse } from '@angular/common/http';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { _KEYS } from '../../core/constants/keys.constant';
import { DatePipe } from '@angular/common';
import { debounceTime, distinctUntilChanged, Subject } from 'rxjs';
import { PermissionGetService } from '../../services/permision-get.service';

@Component({
  selector: 'app-users',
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
    TranslateModule
  ],
  templateUrl: './users.html',
  styleUrl: './users.scss',
})
export class Users {
  private UsersService = inject(UsersService);
  private dialog = inject(MatDialog);
  private notificationService = inject(NotificationService);
  private translate = inject(TranslateService);
  private filterSubject = new Subject<string>();
  private perm = inject(PermissionGetService);

  allPossibleColumns: string[] = [
    'id',
    'workspaces',
    'name',
    'email',
    'rol',
    'actions',
  ];

  displayedColumns: string[] = [];

  dataSource = new MatTableDataSource<IUser>();
  totalUsers = 0;
  currentPage = 1;
  pageSize = 10;
  filterValue = '';

  isLoading = false;
  highlightedRowId: number | null = null;
  public currentUserIsSuperAdmin: boolean = false;

  @ViewChild(MatPaginator) paginator!: MatPaginator;
  @ViewChild(MatSort) sort!: MatSort;

  sortActive: string = '';
  sortDirection: 'asc' | 'desc' = 'asc';
  hoveredColumn: string | null = null;


  ngOnInit() {
    this.sortActive = 'id';
    this.sortDirection = 'asc';
    this.getWorkspaces();
    this.currentUserIsSuperAdmin = this.isSuperAdmin;
    this.updateDisplayedColumns();
    this.updateDisplayedColumnsActions();

    this.filterSubject.pipe(
      debounceTime(400),
      distinctUntilChanged()
    ).subscribe(filterValue => {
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

  openForm(user?: IUser) {
    const dialogRef = this.dialog.open(UsersForm, {
      width: '400px',
      data: user || null,
      
    });

    dialogRef.afterClosed().subscribe((result) => {
      if (result) {
        if (user) {
          this.UsersService.update(user.id, result).subscribe({
            next: () => {
              this.getWorkspaces();
               setTimeout(() => {
                this.highlightedRowId = user.id;
                setTimeout(() => (this.highlightedRowId = null), 2000);
              }, 300);
              this.notificationService.showSuccess(
                this.translate.instant('MESSAGES.USER_EDIT_SUSCCES')
              );
            },
            error: (err: HttpErrorResponse) => {
              const msgErr = err.error.message;
             
              this.notificationService.showError(msgErr || 'Error edit User');
            },
          });
        } else {
          this.UsersService.create(result).subscribe({
            next: (response) => {
              const newId = response?.data.id;
              const newTotal = response?.meta?.total;
              if (newTotal !== undefined && newTotal > 0) {
                this.currentPage = Math.ceil(newTotal / this.pageSize);
              }
              this.getWorkspaces();
               setTimeout(() => {
                    this.highlightedRowId = newId;
                    setTimeout(() => (this.highlightedRowId = null), 2000);
                  }, 300);
              this.notificationService.showSuccess(
                this.translate.instant('MESSAGES.USER_CREATE_SUSCCES')
              );
            },
            error: (err: HttpErrorResponse) => {
              console.error('Error creating user:', err);
              
              const msgErr = err.error.error;
              this.notificationService.showError(msgErr || 'Error create User');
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
    this.UsersService.getAll(this.filterValue, this.currentPage, this.pageSize, sortColumn, sortDirection).subscribe({
      next: (response) => {
        this.dataSource.data = response.data;
        this.totalUsers = response.total;
        this.pageSize = response.per_page;
        this.currentPage = response.current_page;
        this.isLoading = false;
         if (this.paginator) {
            this.paginator.pageIndex = this.currentPage - 1;
            this.paginator.pageSize = this.pageSize;
            this.paginator.length = this.totalUsers;
          }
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
    this.getWorkspaces();
  }

  edit(user: IUser) {
    console.log('Edit user:', user);
    this.openForm(user);
  }

  delete(workspace: IUser) {
    console.log('Delete workspace:', workspace);

    const translatedTitle = this.translate.instant(
      'MESSAGES.DELETE_USER_TITLE'
    );
    const translatedMessage = this.translate.instant(
      'MESSAGES.DELETE_USER_MESSAGE',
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
        this.UsersService.delete(workspace.id).subscribe(() => {
          this.notificationService.showSuccess(
            this.translate.instant('MESSAGES.DELETE_USER_SUSCCES')
          );
          this.getWorkspaces();
        });
      }
    });
  }

  canCreateUsers() {
    return this.perm.hasPermission('create users');
  }

  canEditUsers() {
    return this.perm.hasPermission('edit users');
  }

  canDeleteUsers() {
    return this.perm.hasPermission('delete users');
  }

  private updateDisplayedColumnsActions(): void {
    if (this.canDeleteUsers() || this.canEditUsers()) {
      this.displayedColumns = [...this.allPossibleColumns];
    } else {
      this.displayedColumns = this.allPossibleColumns.filter(
        (col) => col !== 'actions'
      );
    }
  }



}
