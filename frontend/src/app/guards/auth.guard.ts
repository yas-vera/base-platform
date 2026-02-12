// auth.guard.sync.ts
import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { MatSnackBar } from '@angular/material/snack-bar';
import { TranslateService } from '@ngx-translate/core';
import { AuthService } from '../services/auth.service';
import { PermissionGetService } from '../services/permision-get.service';
import { _KEYS } from '../core/constants/keys.constant';

export const authGuard: CanActivateFn = (route, state) => {
  const router = inject(Router);
  const snackBar = inject(MatSnackBar);
  const translate = inject(TranslateService);
  const auth = inject(AuthService);
  const perm = inject(PermissionGetService);

  const token = localStorage.getItem(_KEYS.ACCESS_TOKEN);
  if (!token) {
    router.navigate(['/login']);
    return false;
  }
  const user = auth.user;

  if (!user) {
    router.navigate(['/login']);
    return false;
  }
  if (user?.must_change_password) {
    if (state.url !== '/profile') {
      router.navigate(['/profile'], { replaceUrl: true });
      return false;
    }
  }
  const requiredFromRoute = route.data?.['requiredPermission'];
  const requiredPermissions: string[] = Array.isArray(requiredFromRoute)
    ? requiredFromRoute
    : requiredFromRoute
    ? [requiredFromRoute]
    : [];

  if (requiredPermissions.length === 0) return true;


  const allowed = perm.hasPermissions(requiredPermissions);
  if (!allowed) {
    snackBar.open(translate.instant('MESSAGES.NO_PERMISSION'), translate.instant('MESSAGES.CLOSE'), { duration: 3000 });
    router.navigate(['/dashboard']);
    return false;
  }

  return true;
};
