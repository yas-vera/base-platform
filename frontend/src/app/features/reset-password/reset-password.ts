import { HttpClient } from '@angular/common/http';
import { Component, inject } from '@angular/core';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { ActivatedRoute, Router } from '@angular/router';
import { ForgotPasswordService } from '../../services/forgot-password.service';
import { CommonModule } from '@angular/common';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { MatButtonModule } from '@angular/material/button';
import { MatIcon } from '@angular/material/icon';
import { MatSnackBarModule } from '@angular/material/snack-bar';
import { CustomInputComponent } from '../../shared/components/Custom-Input/custom-input.component';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

@Component({
  selector: 'app-reset-password',
  imports: [
    CommonModule,
    ReactiveFormsModule,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatIcon,
    MatSnackBarModule,
    CustomInputComponent,
    TranslateModule 
  ],
  templateUrl: './reset-password.html',
  styleUrl: './reset-password.scss'
})
export class ResetPassword {
  private translate = inject(TranslateService);
 form!: FormGroup;
  token: string = '';
  email!: string;
  workspace!: string;
  loading = false;
  errorMessage = '';
  successMessage = '';

  constructor(
    private route: ActivatedRoute,
    private fb: FormBuilder,
     private forgotService: ForgotPasswordService,
    private http: HttpClient,
    private router: Router
  ) {}

  ngOnInit(): void {
    this.token = this.route.snapshot.queryParamMap.get('token') || '';
    const encodedEmail = this.route.snapshot.queryParamMap.get('email') || '';
    const encodedWorkspace = this.route.snapshot.queryParamMap.get('workspace') || '';

    this.email = atob(encodedEmail);
    this.workspace = atob(encodedWorkspace);
    this.validateToken(encodedEmail, encodedWorkspace);
    this.form = this.fb.group(
      {
        password: ['', [Validators.required, Validators.minLength(8)]],
        confirmPassword: ['', Validators.required]
      },
      {
        validators: this.confirmPasswordValidator
      }
    );

  }
  goToLogin() {
    this.router.navigate(['/login']);
  }
  resetPassword() {
    this.form.markAllAsTouched();
    if (this.form.invalid) return;

    if (this.form.value.password !== this.form.value.confirmPassword) {
      this.errorMessage = 'Las contraseñas no coinciden.';
      return;
    }

    this.loading = true;
    this.errorMessage = '';
    this.successMessage = '';

    const payload = {
      token: this.token,
      email: btoa(this.email), 
      workspace_id: btoa(this.workspace),
      password: this.form.value.password,
      password_confirmation: this.form.value.confirmPassword
    };
    this.forgotService.resetPassword(payload)
    .subscribe({
      next: (res) => {
        this.successMessage = res.message;
        this.loading = false;
      },
      error: (err) => {
          this.errorMessage = "token_not_found";
          this.loading = false;
        }
    });

  }
  confirmPasswordValidator(form: FormGroup) {
    const pass = form.get('password')?.value;
    const confirm = form.get('confirmPassword')?.value;

    return pass === confirm ? null : { passwordsMismatch: true };
  }

  validateToken(email: string, workspace: string) {
  const payload = {
    token: this.token,
    email,
    workspace_id: workspace
  };

  this.forgotService.validateResetToken(payload).subscribe({
    next: (res) => {
      if (!res.valid) {
        this.errorMessage = res.message || 'token_not_found';
      }
    },
    error: () => {
      this.errorMessage = 'token_not_found';
    }
  });
}

}
