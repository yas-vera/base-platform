import { Component, Inject, OnDestroy, OnInit } from '@angular/core';
import {
  FormBuilder,
  FormGroup,
  ReactiveFormsModule,
  Validators,
  AbstractControl,
} from '@angular/forms';
import { CommonModule } from '@angular/common';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { CustomInputComponent } from '../../../shared/components/Custom-Input/custom-input.component';
import { MatIconModule } from '@angular/material/icon';
import { ModalHeaderComponent } from '../../../shared/components/modal-header/modal-header.component';
import { SelectRoleComponent } from '../../../shared/components/select-roles/select-roles.components';
import { Subscription } from 'rxjs';

@Component({
  selector: 'app-workspace-form',
  imports: [
    MatFormFieldModule,
    ReactiveFormsModule,
    MatInputModule,
    MatButtonModule,
    CustomInputComponent,
    TranslateModule,
    MatIconModule,
    ModalHeaderComponent,
    SelectRoleComponent,
    CommonModule
  ],
  templateUrl: './workspace-form.html',
  styleUrl: './workspace-form.scss',
})
export class WorkspaceForm implements OnInit, OnDestroy {
  form: FormGroup;
  userForm!: FormGroup;
  private workspaceNameSubscription: Subscription | null = null;
  isUserEditable: boolean = false;

  constructor(
    private fb: FormBuilder,
    private dialogRef: MatDialogRef<WorkspaceForm>,
    private translate: TranslateService,
    @Inject(MAT_DIALOG_DATA) public data: IWorkspace | null
  ) {
    this.dialogRef.disableClose = true;

    this.form = this.fb.group({
      name: [
        data?.name || '',
        [Validators.required, Validators.pattern(/.*[a-zA-ZáéíóúÁÉÍÓÚñÑ].*/)],
      ],
      slug: [
        data?.slug || '',
        [Validators.required, Validators.pattern(/.*[a-zA-ZáéíóúÁÉÍÓÚñÑ].*/)],
      ],
      description: [data?.description || ''],
    });

    if (!this.data) {
      this.userForm = this.fb.group({
        name: [
          'User default',
          [Validators.required, Validators.pattern(/^[a-zA-Z0-9. ]+$/)],
        ],
        password: ['12345678', [Validators.required, Validators.minLength(8)]],
        email: ['', [Validators.required, Validators.email]],
        roles: ['administrator', Validators.required],
      });

      // Disable user form by default
      //this.userForm.disable();

      const nameControl = this.form.get('name');
      if (nameControl && this.userForm) {
        this.workspaceNameSubscription = nameControl.valueChanges.subscribe(
          (workspaceName: string) => {
            const emailControl = this.userForm?.get('email');
            if (emailControl && !emailControl.dirty) {
              let base = (workspaceName || '').toString().trim().toLowerCase();

              if (base.endsWith('.')) {
                base = base.replace(/\.$/, '1');
              }

              const normalized = base
                .replace(/\s+/g, '.')
                .replace(/[^a-z0-9.\-]/g, '');

              const email = normalized ? `${normalized}@example.com` : '';
              emailControl.setValue(email);
            }
          }
        );
      }
    }
  }

  ngOnInit(): void {}

  ngOnDestroy(): void {
    if (this.workspaceNameSubscription) {
      this.workspaceNameSubscription.unsubscribe();
    }
  }

  save() {
    this.form.markAllAsTouched();
    if (this.userForm) {
      this.userForm.markAllAsTouched();

      const rolesControl = this.userForm.get('roles');
      if (rolesControl && !rolesControl.value) {
        rolesControl.setValue('administrator');
        rolesControl.updateValueAndValidity();
      }
    }

    const workspaceFormValid = this.form.valid;
    const userFormValid = this.userForm ? this.userForm.valid : true;

    if (workspaceFormValid && userFormValid) {
      const workspaceData = this.form.value;
      const userData = this.userForm ? this.userForm.getRawValue() : null;

      this.dialogRef.close({
        workspace: workspaceData,
        user: userData,
      });
    } else {
      console.log('workspaceFormValid:', workspaceFormValid);
      console.log('userFormValid:', userFormValid);
      console.log('formulario invalido');

      this.form.markAllAsTouched();
      if (this.userForm) {
        this.userForm.markAllAsTouched();
      }
    }
  }

  cancel() {
    this.dialogRef.close();
  }

  get nameControl(): AbstractControl | null {
    return this.form.get('name');
  }

  get nameErrorMessage(): string {
    const control = this.nameControl;
    if (control && control.touched && control.invalid) {
      if (control.errors?.['required']) {
        return this.translate.instant('VALIDATION.NAME');
      }
      if (control.errors?.['pattern']) {
        return this.translate.instant('VALIDATION.NAME_CONSTAIN');
      }
    }
    return '';
  }

  get showNameErrors(): boolean {
    const control = this.nameControl;
    return !!(control && control.touched && control.invalid);
  }

  get slugControl(): AbstractControl | null {
    return this.form.get('slug');
  }

  get slugErrorMessage(): string {
    const control = this.slugControl;
    if (control && control.touched && control.invalid) {
      if (control.errors?.['required']) {
        return this.translate.instant('VALIDATION.SLUG');
      }
      if (control.errors?.['pattern']) {
        return this.translate.instant('VALIDATION.SLUG_CONSTAIN');
      }
    }
    return '';
  }

  get showSlugErrors(): boolean {
    const control = this.slugControl;
    return !!(control && control.touched && control.invalid);
  }

  get userNameControl(): AbstractControl | null {
    return this.userForm ? this.userForm.get('name') : null;
  }

  get userPasswordControl(): AbstractControl | null {
    return this.userForm ? this.userForm.get('password') : null;
  }

  get userEmailControl(): AbstractControl | null {
    return this.userForm ? this.userForm.get('email') : null;
  }

  get userRolesControl(): AbstractControl | null {
    return this.userForm ? this.userForm.get('roles') : null;
  }

  get userNameErrorMessage(): string {
    const control = this.userNameControl;
    if (control && control.touched && control.invalid) {
      if (control.errors?.['required']) {
        return this.translate.instant('VALIDATION.NAME');
      }
      if (control.errors?.['pattern']) {
        return this.translate.instant('VALIDATION.NAME_CONSTAIN');
      }
    }
    return '';
  }

  get showUserNameErrors(): boolean {
    const control = this.userNameControl;
    return !!(control && control.touched && control.invalid);
  }

  get userPasswordErrorMessage(): string {
    const control = this.userPasswordControl;
    if (control && control.touched && control.invalid) {
      if (control.errors?.['required']) {
        return this.translate.instant('VALIDATION.PASSWORD_REQUIRED');
      }
      if (control.errors?.['minlength']) {
        const requiredLength = control.errors?.['minlength'].requiredLength;
        return this.translate.instant('VALIDATION.PASSWORD_MIN_LENGTH', {
          min: requiredLength,
        });
      }
    }
    return '';
  }

  get showUserPasswordErrors(): boolean {
    const control = this.userPasswordControl;
    return !!(control && control.touched && control.invalid);
  }

  get userEmailErrorMessage(): string {
    const control = this.userEmailControl;
    if (control && control.touched && control.invalid) {
      if (control.errors?.['required']) {
        return this.translate.instant('VALIDATION.EMAIL');
      }
      if (control.errors?.['email']) {
        return this.translate.instant('VALIDATION.EMAIL_FORMAT');
      }
    }
    return '';
  }

  get showUserEmailErrors(): boolean {
    const control = this.userEmailControl;
    return !!(control && control.touched && control.invalid);
  }

  get showUserRolesErrors(): boolean {
    const control = this.userRolesControl;
    return !!control && control.invalid && (control.touched || control.dirty);
  }

  get userRolesErrorMessage(): string {
    const control = this.userRolesControl;
    if (!control || !control.errors) {
      return '';
    }
    if (control.hasError('required')) {
      return this.translate.instant('VALIDATION.ROLE_REQUIRED');
    }
    return '';
  }

  toggleUserEdit() {
    this.isUserEditable = !this.isUserEditable;
    if (this.userForm) {
      if (this.isUserEditable) {
        this.userForm.enable();
      } else {
        this.userForm.disable();
      }
    }
  }
}
