import { CommonModule } from '@angular/common';
import {
  ChangeDetectorRef,
  Component,
  inject,
  OnDestroy,
  OnInit,
  ViewChild,
} from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import {
  MatPaginator,
  MatPaginatorModule,
  PageEvent,
} from '@angular/material/paginator';
import { MatSort, MatSortModule } from '@angular/material/sort';
import { MatTableDataSource, MatTableModule } from '@angular/material/table';
import { RoleService } from '../../services/role.service';
import { MatDialog } from '@angular/material/dialog';
import { ConfirmDialog } from '../../shared/components/confirm-dialog/confirm-dialog';
import { RolesForm } from './roles-form/roles-form';
import { CustomSearchInputComponent } from '../../shared/components/custom-search-input/custom-search-input.component';
import { HttpErrorResponse } from '@angular/common/http';
import { NotificationService } from '../../core/services/notification/notification.service';
import { MatChipsModule } from '@angular/material/chips';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { DatePipe } from '@angular/common';
import { _KEYS } from '../../core/constants/keys.constant';
import { PermissionsDialogComponent } from '../../shared/components/permissions-dialog/permissions-dialog.component';
import {
  debounceTime,
  distinctUntilChanged,
  Subject,
  Subscription,
} from 'rxjs';
import { DeviceService } from '../../services/device.service';
import { PermissionGetService } from '../../services/permision-get.service';

@Component({
  selector: 'app-roles',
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
    MatChipsModule,
    TranslateModule,
  ],
  templateUrl: './roles.html',
  styleUrl: './roles.scss',
})
export class Roles implements OnInit, OnDestroy {
  private roleService = inject(RoleService);
  private dialog = inject(MatDialog);
  private notificationService = inject(NotificationService);
  private translate = inject(TranslateService);
  private filterSubject = new Subject<string>();
  private perm = inject(PermissionGetService);

  isMobile = false;
  private subscription!: Subscription;

  allPossibleColumns: string[] = [
    'id',
    'workspaces',
    'name',
    'permissions',
    'actions',
  ];

  displayedColumns: string[] = [];

  dataSource = new MatTableDataSource<IRole>();
  totalItems = 0;
  currentPage = 1;
  pageSize = 10;
  filterValue = '';

  sortActive: string = '';
  sortDirection: 'asc' | 'desc' = 'asc';
  hoveredColumn: string | null = null;

  isLoading = false;
  highlightedRowId: number | null = null;
  
  public currentUserIsSuperAdmin: boolean = false;

  @ViewChild(MatPaginator) paginator!: MatPaginator;
  @ViewChild(MatSort) sort!: MatSort;

  constructor(
    public deviceService: DeviceService,
    private cdr: ChangeDetectorRef
  ) {}

  ngOnInit() {
    this.subscription = this.deviceService.isMobile$.subscribe((value) => {
      this.isMobile = value;
      this.cdr.detectChanges();
    });
    this.sortActive = 'id';
    this.sortDirection = 'asc';
    this.getRoles();
    this.currentUserIsSuperAdmin = this.isSuperAdmin;
    this.updateDisplayedColumns();
    this.updateDisplayedColumnsActions();

    this.filterSubject
      .pipe(debounceTime(400), distinctUntilChanged())
      .subscribe((filterValue) => {
        this.filterValue = filterValue.trim().toLowerCase();
        this.currentPage = 1;
        this.getRoles();
      });
  }

  ngOnDestroy() {
    this.subscription.unsubscribe();
  }

  toggleSort(column: string) {
    if (this.sortActive === column) {
      this.sortDirection = this.sortDirection === 'asc' ? 'desc' : 'asc';
    } else {
      this.sortActive = column;
      this.sortDirection = 'asc';
    }
    this.getRoles();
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

  openForm(role?: IRole) {
    const dialogRef = this.dialog.open(RolesForm, {
      width: '700px',
      maxHeight: '80vh',
      data: role || null,
      panelClass: 'custom-dialog-container',
      autoFocus: false,
    });

    dialogRef.afterClosed().subscribe((result) => {
      if (result) {
        if (role) {
          this.roleService.update(role.id, result).subscribe({
            next: () => {
              this.getRoles();
              setTimeout(() => {
                this.highlightedRowId = role.id;
                setTimeout(() => (this.highlightedRowId = null), 2000);
              }, 300);
              this.notificationService.showSuccess(
                this.translate.instant('MESSAGES.ROLE_EDIT_SUSCCES')
              );
            },
            error: (err: HttpErrorResponse) => {
              const msgErr = err.error.message;
              this.notificationService.showError(msgErr || 'Error create Role');
            },
          });
        } else {
          this.roleService.create(result).subscribe({
            next: (response) => {
              const newId = response?.data.id;
              const newTotal = response?.meta?.total;
              if (newTotal !== undefined && newTotal > 0) {
                this.currentPage = Math.ceil(newTotal / this.pageSize);
              }
              this.getRoles();
              setTimeout(() => {
                this.highlightedRowId = newId;
                setTimeout(() => (this.highlightedRowId = null), 2000);
              }, 300);
              this.notificationService.showSuccess(
                this.translate.instant('MESSAGES.ROLE_CREATE_SUSCCES')
              );
            },
            error: (err: HttpErrorResponse) => {
              console.log(err);
              const msgErr = err.error.message;
              this.notificationService.showError(msgErr || 'Error create Role');
            },
          });
        }
      }
    });
  }

  openPermissionsDialog(permissions: any[]): void {
    this.dialog.open(PermissionsDialogComponent, {
      width: '400px',
      data: { permissions: permissions },
    });
  }

  getRoles() {
    this.isLoading = true;
    const sortColumn = this.sortActive || '';
    const sortDirection = this.sortDirection || '';
    this.roleService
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
          const msgError = err.error.message;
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
    this.getRoles();
  }

  edit(role: IRole) {
    console.log('Edit role:', role);
    this.openForm(role);
  }

  delete(role: IRole) {
    console.log('Delete role:', role);

    const translatedTitle = this.translate.instant(
      'MESSAGES.DELETE_ROLE_TITLE'
    );
    const translatedMessage = this.translate.instant(
      'MESSAGES.DELETE_ROLE_MESSAGE',
      { name: role.name }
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
        this.roleService.delete(role.id).subscribe({
          next: () => {
            this.getRoles();
            this.notificationService.showSuccess(
              this.translate.instant('MESSAGES.DELETE_ROLE_SUSCCES')
            );
          },
          error: (err) => {
            //this.notificationService.showError('Error deleting role');
            console.error('Error deleting role:', err);
          },
        });
      }
    });
  }

  canCreateRoles() {
    return this.perm.hasPermission('create roles');
  }

  canEditRoles() {
    return this.perm.hasPermission('edit roles');
  }

  canDeleteRoles() {
    return this.perm.hasPermission('delete roles');
  }

  private updateDisplayedColumnsActions(): void {
    if (this.canDeleteRoles() || this.canEditRoles()) {
      this.displayedColumns = [...this.allPossibleColumns];
    } else {
      this.displayedColumns = this.allPossibleColumns.filter(
        (col) => col !== 'actions'
      );
    }
  }
}
