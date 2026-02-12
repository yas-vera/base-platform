import { Routes } from '@angular/router';
import { Login } from './features/login/login';
import { Layout } from './features/layout/layout';
import { Dashboard } from './features/dashboard/dashboard';
import { authGuard } from './guards/auth.guard';
import { Workspace } from './features/workspace/workspace';
import { _KEYS } from './core/constants/keys.constant';
import { Users } from './features/users/users';
import { Roles } from './features/roles/roles';
import { Permissions } from './features/permissions/permissions';
import { Profile } from './features/profile/profile.components';
import { ForgotPassword } from './features/forgot-password/forgot-password';
import { ResetPassword } from './features/reset-password/reset-password';

export const routes: Routes = [
  {
    path: '',
    redirectTo: 'login',
    pathMatch: 'full',
  },
  {
    path: 'login',
    component: Login,
  },
  {
    path: 'forgot-password',
    component: ForgotPassword
  },
  {
    path: 'reset-password',
    component: ResetPassword
  },
  {
    path: '',
    component: Layout,
    children: [
      {
        path: 'dashboard',
        component: Dashboard,
        canActivate: [authGuard],
      },
      {
        path: 'workspaces',
        component: Workspace,
        canActivate: [authGuard],
        data: { requiredPermission: ['view workspaces'] }
      },
      {
        path: 'users',
        component: Users,
        canActivate: [authGuard],
        data: { requiredPermission: ['view users'] }
      },
      {
        path: 'roles',
        component: Roles,
        canActivate: [authGuard],
        data: { requiredPermission: ['view roles'] }
      },
      {
        path: 'permissions',
        component: Permissions,
        canActivate: [authGuard],
        data: { requiredPermission: ['view permissions'] }
      },
      {
        path: 'profile',
        component: Profile,
        canActivate: [authGuard],
      },
    ],
  },
  { path: '**', redirectTo: 'login' },
];
