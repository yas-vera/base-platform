import { HttpClient } from '@angular/common/http';
import { Component, inject } from '@angular/core';
import { FormsModule, NgForm } from '@angular/forms';
import { Router } from '@angular/router';
import { AuthService } from '../../services/auth.service';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatButtonModule } from '@angular/material/button';
import { _KEYS } from '../../core/constants/keys.constant';
import { MatSnackBar, MatSnackBarModule } from '@angular/material/snack-bar';
import { FormGroup, FormControl, Validators } from '@angular/forms';
import { ReactiveFormsModule } from '@angular/forms';
import { CustomInputComponent } from '../../shared/components/Custom-Input/custom-input.component';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { MatIcon } from '@angular/material/icon';
import { APP_VERSION } from '../../../environments/version';


interface LoginCredentials {
  email: string;
  password: string;
  workspace_id: number;
}

@Component({
  selector: 'app-login',
  imports: [
    ReactiveFormsModule,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatIcon,
    MatSnackBarModule,
    CustomInputComponent,
    TranslateModule
  ],
  templateUrl: './login.html',
  styleUrl: './login.scss',
})
export class Login {
  private authService = inject(AuthService);
  private router = inject(Router);
  private translate = inject(TranslateService);
  version = APP_VERSION;

  loginStep: 'email' | 'workspace' | 'password' = 'email';
  workspaces: any[] = [];
  selectedWorkspaceName: string = '';


  constructor(private snackBar: MatSnackBar) {}

  loginForm = new FormGroup({
    email: new FormControl('', [Validators.required, Validators.email]),
    password: new FormControl('', [Validators.required]),
    workspace_id: new FormControl<number | null>(null, [Validators.required]),
  });

  fieldTouched: { [key: string]: boolean } = {
    email: false,
    password: false,
  };

  onSubmit(): void {
    if (this.loginForm.valid) {
      const credentials: LoginCredentials = this.loginForm.value as LoginCredentials;


      this.authService.login(credentials).subscribe({
        next: (response: any) => {
          if (response.access_token) {
            localStorage.setItem(_KEYS.ACCESS_TOKEN, response.access_token);
            localStorage.setItem(
              _KEYS.USER_INFO,
              JSON.stringify(response.user)
            );

            localStorage.removeItem('interviewStatusLocal');
            localStorage.removeItem('code_invitation');
            localStorage.removeItem('interview_code');
            localStorage.removeItem('interviewStart');
            this.authService.setUser(response.user);

            if (response.user?.must_change_password) {
                // replaceUrl evita que el usuario vuelva atrás a rutas protegidas
                this.router.navigateByUrl('/profile', { replaceUrl: true });
                return;
            }


            this.router.navigateByUrl('/dashboard');
          }
        },
        error: (err) => {
          console.error('Login Error:', err);
          this.showError(
            err?.error?.message || this.translate.instant('MESSAGES.LOGIN_ERROR')
          );
        },
      });
    } else {
      this.loginForm.markAllAsTouched();
      this.showError(this.translate.instant('MESSAGES.COMPLETE_FORM_ER'));
    }
  }
  goToForgotPassword() {
    this.router.navigate(['/forgot-password']);
  }
  showError(message: string) {
    this.snackBar.open(message, 'Close', {
      duration: 4000,
      panelClass: ['error-snackbar'],
      horizontalPosition: 'right',
      verticalPosition: 'top',
    });
  }

  checkEmailContext(): void {
    const email = this.loginForm.get('email')?.value;

    if (this.loginForm.get('email')?.valid && email) {
      this.authService.checkWorkspaces(email).subscribe({
        next: (res) => {
          this.workspaces = res.workspaces;

          if (res.count === 1) {
            // Caso 1: Solo un workspace, saltamos a password
            this.loginForm.patchValue({ workspace_id: res.workspaces[0].id });
            this.selectedWorkspaceName = res.workspaces[0].name;
            this.loginStep = 'password';
          } else {
            // Caso 2: Múltiples, mostramos selector
            this.loginStep = 'workspace';
          }
        },
        error: (err) => {
          this.showError(this.translate.instant(err.error.message));
        }
      });
    } else {
      this.loginForm.get('email')?.markAsTouched();
    }
  }

  selectWorkspace(ws: any): void {
    this.loginForm.patchValue({ workspace_id: ws.id });
    this.selectedWorkspaceName = ws.name;
    this.loginStep = 'password';
  }

  resetFlow() {
    this.loginStep = 'email';
    this.loginForm.get('password')?.reset();
    this.loginForm.get('workspace_id')?.reset();
  }



}
