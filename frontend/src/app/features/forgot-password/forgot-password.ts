import { Component } from '@angular/core';
import { FormBuilder, FormControl, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIcon } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { MatSnackBar, MatSnackBarModule } from '@angular/material/snack-bar';
import { CustomInputComponent } from '../../shared/components/Custom-Input/custom-input.component';
import { TranslateModule } from '@ngx-translate/core';
import { ForgotPasswordService } from '../../services/forgot-password.service';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'app-forgot-password',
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
  templateUrl: './forgot-password.html',
  styleUrl: './forgot-password.scss'
})
export class ForgotPassword {
    workspaces: any[] = [];
    step = 1;
    successMessage = '';
    emailForm = new FormGroup({
    email: new FormControl('', [Validators.required, Validators.email]),
    
  });

    constructor(
      private fb: FormBuilder,
      private forgotService: ForgotPasswordService,
      private snackbar: MatSnackBar
    ) {}

   onSubmit() {
        if (this.emailForm.invalid) return;
        const email = this.emailForm.value.email!;
        this.forgotService.sendResetEmail(email)
          .subscribe({
            next: (res) => {
              this.workspaces = res.workspaces;
              if (this.workspaces.length === 1) {
                const ws = this.workspaces[0];

                this.forgotService.sendResetLink({ email, workspace_id: ws.workspace_id })
                  .subscribe({
                    next: (resp) => {
                      this.successMessage = resp.message || "EMAIL_SENT_GENERIC";
                    },
                    error: (err) => console.error(err)
                  });

                return;
              }
              this.step = 2;
            },
            error: () => {
              this.snackbar.open('Error enviando correo', 'OK', { duration: 3000 });
            }
          });
      }
selectWorkspace(ws: any) {
  const email = this.emailForm.value.email!;

  this.forgotService.sendResetLink({ email, workspace_id: ws.workspace_id })
    .subscribe({
      next: (res) => {
        this.successMessage = res.message || "EMAIL_SENT_GENERIC";
      },
      error: (err) => console.error(err)
    });
}

}
