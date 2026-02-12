import { BreakpointObserver, Breakpoints } from '@angular/cdk/layout';
import { CommonModule } from '@angular/common';
import { Component, inject, OnInit, ViewChild } from '@angular/core';
import { MatButtonModule } from '@angular/material/button';
import { MatIconModule } from '@angular/material/icon';
import { MatListModule } from '@angular/material/list';
import { MatSidenav, MatSidenavModule } from '@angular/material/sidenav';
import { MatToolbarModule } from '@angular/material/toolbar';
import { SessionService } from '../../services/session.service';
import {
  Router,
  RouterLink,
  RouterOutlet,
  RouterLinkActive,
} from '@angular/router';
import { AuthService } from '../../services/auth.service';
import { _KEYS } from '../../core/constants/keys.constant';
import { TranslateModule } from '@ngx-translate/core';
import { TranslateService } from '@ngx-translate/core';
import { FormsModule } from '@angular/forms';
import { Observable, Subscription  } from 'rxjs';
import { PermissionGetService } from '../../services/permision-get.service';
import { APP_VERSION } from '../../../environments/version';

@Component({
  selector: 'app-layout',
  imports: [
    CommonModule,
    RouterOutlet,
    RouterLink,
    RouterLinkActive,
    MatSidenavModule,
    MatListModule,
    MatButtonModule,
    MatToolbarModule,
    MatIconModule,
    TranslateModule,
    FormsModule,
  ],
  templateUrl: './layout.html',
  styleUrl: './layout.scss',
})
export class Layout implements OnInit {
  private authService = inject(AuthService);
  private sessionService = inject(SessionService);
  private perm = inject(PermissionGetService);
 
  private versionSubscription!: Subscription;
  version = APP_VERSION;
  router = inject(Router);

  public translate = inject(TranslateService);

  @ViewChild('sidenav') sidenav!: MatSidenav;
  appVersion = '1.0.0'; 
  isSmallScreen = false;
  breakpointObserver = inject(BreakpointObserver);
  activeLanguage: string = '';
  

  ngOnInit() {

    this.breakpointObserver
      .observe([Breakpoints.XSmall, Breakpoints.Small])
      .subscribe((result) => {
        this.isSmallScreen = result.matches;
        if (this.sidenav) {
          if (this.isSmallScreen) {
            this.sidenav.close();
          } else {
            this.sidenav.open();
          }
        }
      });

    this.activeLanguage = this.translate.currentLang;

    this.translate.onLangChange.subscribe((event) => {
      this.activeLanguage = event.lang;
      localStorage.setItem('user_language', event.lang);
    });

  }

  closeSidenavOnMobile() {
    if (this.isSmallScreen) {
      this.sidenav.close();
    }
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

  get isAdmin() {
    const userRaw = localStorage.getItem(_KEYS.USER_INFO);

    if (!userRaw) return false;

    try {
      const user = JSON.parse(userRaw);
      return user.roles?.includes(_KEYS.ADMIN);
    } catch (error) {
      console.error('Error parsing user from localStorage:', error);
      return false;
    }
  }

  logout() {
    this.authService.logout().subscribe({
      next: () => {
        localStorage.removeItem(_KEYS.ACCESS_TOKEN);
        
        this.sessionService.clearSessionId();

        this.router.navigate(['/auth/login']);
      },
      error: (err) => {
        console.error('Error en logout', err);
        localStorage.removeItem(_KEYS.ACCESS_TOKEN);
        this.router.navigate(['/auth/login']);
      },
    });
  }

  changeLanguage(event: Event) {
    const selectElement = event.target as HTMLSelectElement;
    const lang = selectElement.value;
    this.translate.use(lang);
  }

  getCurrentLanguage(): string {
    return this.translate.currentLang;
  }

  canViewWorkspaces() {
    return this.perm.hasPermission('view workspaces');
  }

  canViewUsers() {
    return this.perm.hasPermission('view users');
  }

  canViewRoles() {
    return this.perm.hasPermission('view roles');
  }

  canViewPermissions() {
    return this.perm.hasPermission('view permissions');
  }

}
