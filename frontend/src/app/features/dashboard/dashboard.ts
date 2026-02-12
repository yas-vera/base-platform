import { Component, inject, ViewChild } from '@angular/core';
import { MatCardModule } from '@angular/material/card';
import { MatProgressBarModule } from '@angular/material/progress-bar';
import { MatIconModule } from '@angular/material/icon';
import { UsersService } from '../../services/users.service';
import { RoleService } from '../../services/role.service';
import { PermissionsService } from '../../services/permission.services';
import { RouterModule } from '@angular/router';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

@Component({
  selector: 'app-dashboard',
  imports: [
    MatCardModule,
    MatProgressBarModule,
    MatIconModule,
    RouterModule,
    TranslateModule,
  ],
  templateUrl: './dashboard.html',
  styleUrl: './dashboard.scss',
})
export class Dashboard {
  private UsersService = inject(UsersService);
  private RolesService = inject(RoleService);
  private PermissionService = inject(PermissionsService);

  sortActive: string = '';
  sortDirection: 'asc' | 'desc' = 'asc';

  isLoading = false;
  currentPage = 1;
  pageSize = 10;
  filterValue = '';

  totalUsers = 0;
  totalRoles = 0;
  totalPermission = 0;

  userCount: number = 15;

  ngOnInit() {
    // this.getUsers();
    // this.getRoles();
    // this.getPermissions();
    
  }

  

  

  
}
