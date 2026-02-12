import { Component, OnInit, Inject } from '@angular/core';
import {
  FormBuilder,
  FormGroup,
  ReactiveFormsModule,
  Validators,
  AbstractControl,
} from '@angular/forms';
import { MatButtonModule } from '@angular/material/button';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatInputModule } from '@angular/material/input';
import { CommonModule } from '@angular/common';

import { CustomInputComponent } from '../../../shared/components/Custom-Input/custom-input.component';
import { SelectRoleComponent } from '../../../shared/components/select-roles/select-roles.components';
import { SelectWorkspacesComponent } from '../../../shared/components/select-workspaces/select-workspaces.component';
import { _KEYS } from '../../../core/constants/keys.constant';

import { UsersService } from '../../../services/users.service';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { Subscription } from 'rxjs';
import { ModalHeaderComponent } from '../../../shared/components/modal-header/modal-header.component';

@Component({
  selector: 'app-users-form',
  standalone: true,
  imports: [
    MatFormFieldModule,
    ReactiveFormsModule,
    MatInputModule,
    MatButtonModule,
    CommonModule,
    CustomInputComponent,
    SelectRoleComponent,
    TranslateModule,
    SelectWorkspacesComponent,
    ModalHeaderComponent,
  ],
  templateUrl: './users-form.components.html',
  styleUrl: './users-form.components.scss',
})
export class UsersForm implements OnInit {
  form: FormGroup;
  isEditMode: boolean = false;
  userId: number | null = null;

  selectedPermissionNameForSelect: string | null = null;

  public currentUserIsSuperAdmin: boolean = false;
  public selectedWorkspaceIdForChild: number | null = null;
  private workspaceControlSubscription: Subscription | undefined;

  constructor(
    private fb: FormBuilder,
    private dialogRef: MatDialogRef<UsersForm>,
    private translate: TranslateService,
    private usersService: UsersService,
    @Inject(MAT_DIALOG_DATA) public data: IUser | null
  ) {
    this.dialogRef.disableClose = true;

    this.isEditMode = !!data?.id;
    this.userId = data?.id || null;

    let workspaceValidators: Validators[] = [];
    this.currentUserIsSuperAdmin = this.isSuperAdmin;

    if (this.currentUserIsSuperAdmin) {
      console.log(this.currentUserIsSuperAdmin);
      workspaceValidators.push(Validators.required);
    }

    this.form = this.fb.group({
      name: [
        data?.name || '',
        [Validators.required, Validators.pattern(/[a-zA-Z]/)],
      ],
      email: [data?.email || '', [Validators.required, Validators.email]],
      password: [
        '',
        this.isEditMode ? [] : [Validators.required, Validators.minLength(8)],
      ],
      roles: [
        data?.roles && data.roles.length > 0 ? data.roles[0] : null,
        Validators.required,
      ],

      workspace_id: [
        data?.workspace_id ? data.workspace_id : null,
        workspaceValidators,
      ],

      permissions: [
        data?.permissions && data.permissions.length > 0
          ? data.permissions[0].name
          : null,
      ],
    });

    this.selectedWorkspaceIdForChild =
      this.form.get('workspace_id')?.value || null;

    this.selectedPermissionNameForSelect =
      data?.permissions && data.permissions.length > 0
        ? data.permissions[0].name
        : null;
  }

  ngOnInit(): void {
    console.log(this.isEditMode);
    console.log(this.data);
    if (this.isEditMode) {
      this.form.get('password')?.clearValidators();
      this.form.get('password')?.updateValueAndValidity();

      console.log(this.form.get('workspace_id')?.value);
    }

    this.workspaceControlSubscription = this.form
      .get('workspace_id')
      ?.valueChanges.subscribe((workspaceId) => {
        this.selectedWorkspaceIdForChild = workspaceId;

        if (this.currentUserIsSuperAdmin) {
          const rolesControl = this.form.get('roles');
          if (rolesControl) {
            if (workspaceId !== null) {
              if (rolesControl.disabled) {
                rolesControl.enable();
              }
            } else {
              rolesControl.disable();
              rolesControl.setValue(null);
            }
          }
        }
      });

    const initialWorkspaceId = this.form.get('workspace_id')?.value;
    if (
      initialWorkspaceId !== null &&
      this.currentUserIsSuperAdmin &&
      this.isEditMode
    ) {
      this.form.get('roles')?.enable();
    } else if (this.currentUserIsSuperAdmin && !this.isEditMode) {
      this.form.get('roles')?.disable();
    } else if (!this.currentUserIsSuperAdmin) {
      this.form.get('roles')?.enable();
    }
  }

  ngOnDestroy(): void {
    if (this.workspaceControlSubscription) {
      this.workspaceControlSubscription.unsubscribe();
    }
  }

  onPermissionSelected(permissionName: string | null): void {
    const permissionsControl = this.form.get('permissions');
    if (permissionsControl) {
      permissionsControl.setValue(permissionName);
      permissionsControl.markAsDirty();
      permissionsControl.markAsTouched();
      permissionsControl.updateValueAndValidity();
    }
  }

  save(): void {
    this.form.markAllAsTouched();
    this.form.get('workspace_id')?.updateValueAndValidity();

    if (this.form.valid) {
      const formValue = { ...this.form.value };

      if (typeof formValue.roles === 'string' && formValue.roles) {
        formValue.roles = [formValue.roles];
      } else {
        formValue.roles = [];
      }

      if (typeof formValue.permissions === 'string' && formValue.permissions) {
        formValue.permissions = [formValue.permissions];
      } else {
        formValue.permissions = [];
      }

      if (
        this.isEditMode &&
        (!formValue.password || formValue.password === '')
      ) {
        delete formValue.password;
      }

      this.dialogRef.close(formValue);
    } else {
      console.log('Formulario de usuario inválido');
      this.form.markAllAsTouched();
    }
  }

  cancel(): void {
    this.dialogRef.close(false);
  }

  hasError(controlName: string, errorType: string): boolean {
    const control = this.form.get(controlName);
    return control
      ? control.hasError(errorType) && (control.dirty || control.touched)
      : false;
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

  get workspacesControl(): AbstractControl | null {
    return this.form.get('workspace_id');
  }

  get workspacesErrorMessage(): string {
    const control = this.workspacesControl;
    if (control && control.touched && control.invalid) {
      if (control.errors?.['required']) {
        return this.translate.instant('VALIDATION.WORKSPACE_REQUIRED');
      }
    }
    return '';
  }

  get showWorkspacesErrors(): boolean {
    const control = this.workspacesControl;
    return !!(control && control.touched && control.invalid);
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

  get emailControl(): AbstractControl | null {
    return this.form.get('email');
  }

  get emailErrorMessage(): string {
    const control = this.emailControl;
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

  get showEmailErrors(): boolean {
    const control = this.emailControl;
    return !!(control && control.touched && control.invalid);
  }

  get passwordControl(): AbstractControl | null {
    return this.form.get('password');
  }

  get passwordErrorMessage(): string {
    const control = this.passwordControl;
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

  get showPasswordErrors(): boolean {
    const control = this.passwordControl;
    return !!(control && control.touched && control.invalid);
  }

  get rolesControl(): AbstractControl | null {
    return this.form.get('roles');
  }

  get showRolesErrors(): boolean {
    const control = this.rolesControl;
    return !!control && control.invalid && (control.touched || control.dirty);
  }

  get rolesErrorMessage(): string {
    const control = this.rolesControl;
    if (!control || !control.errors) {
      return '';
    }
    if (control.hasError('required')) {
      return this.translate.instant('VALIDATION.ROLE_REQUIRED');
    }
    return '';
  }
}
