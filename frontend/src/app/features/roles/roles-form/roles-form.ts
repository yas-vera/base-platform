import { Component, Inject } from '@angular/core';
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
import { CustomInputComponent } from '../../../shared/components/Custom-Input//custom-input.component';
import { SelectPermissionComponent } from '../../../shared/components/select-permission/select-permissioon.components';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { SelectWorkspacesComponent } from '../../../shared/components/select-workspaces/select-workspaces.component';
import { _KEYS } from '../../../core/constants/keys.constant';
import { CommonModule } from '@angular/common';
import { Subscription } from 'rxjs';
import { ModalHeaderComponent } from '../../../shared/components/modal-header/modal-header.component';
import { SelectRoleComponent } from '../../../shared/components/select-roles/select-roles.components';

@Component({
  selector: 'app-roles-form',
  imports: [
    MatFormFieldModule,
    ReactiveFormsModule,
    MatInputModule,
    MatButtonModule,
    CustomInputComponent,
    SelectPermissionComponent,
    TranslateModule,
    SelectWorkspacesComponent,
    CommonModule,
    ModalHeaderComponent,
    SelectRoleComponent,
  ],
  templateUrl: './roles-form.html',
  styleUrl: './roles-form.scss',
})
export class RolesForm {
  form: FormGroup;
  selectedPermissionNamesForSelect: string[] | null = null;
  isEditMode: boolean = false;
  roleNameOptions: string[] = ['administrator'];

  public currentUserIsSuperAdmin: boolean = false;
  public selectedWorkspaceIdForChild: number | null = null;
  private workspaceControlSubscription: Subscription | undefined;

  constructor(
    private fb: FormBuilder,
    private dialogRef: MatDialogRef<RolesForm>,
    protected translate: TranslateService,
    @Inject(MAT_DIALOG_DATA) public data: IRole | null
  ) {
    this.dialogRef.disableClose = true;

    this.isEditMode = !!data?.id;
    const initialPermissionNames: string[] = this.data?.permissions || [];

    console.log(this.data);

    let workspaceValidators: Validators[] = [];
    this.currentUserIsSuperAdmin = this.isSuperAdmin;

    if (this.currentUserIsSuperAdmin) {
      console.log(this.currentUserIsSuperAdmin);
      workspaceValidators.push(Validators.required);
    }

    if (this.isEditMode && this.data?.workspace_id) {
      this.selectedWorkspaceIdForChild = this.data.workspace_id;
    } else if (!this.currentUserIsSuperAdmin) {
      const userRaw = localStorage.getItem(_KEYS.USER_INFO);
      if (userRaw) {
        try {
          const user = JSON.parse(userRaw);
          this.selectedWorkspaceIdForChild = user.workspace_id || null;
        } catch (error) {
          console.error('Error parsing user from localStorage:', error);
          this.selectedWorkspaceIdForChild = null;
        }
      }
    } else {
      this.selectedWorkspaceIdForChild = null;
    }

    this.form = this.fb.group({
      name: [
        {
          value: data?.name || '',
          disabled: this.isProtectedRole(data?.name),
        },
        [Validators.required, Validators.pattern(/[a-zA-Z]/)],
      ],
      guard_name: ['api'],
      workspace_id: [
        {
          value: data?.workspace_id ? data.workspace_id : null,
          disabled: this.isEditMode,
        },
        workspaceValidators,
      ],
      permissions: [
        initialPermissionNames,
        [Validators.required, Validators.minLength(1)],
      ],
    });

    this.selectedPermissionNamesForSelect = initialPermissionNames;
  }

  ngOnInit(): void {
    console.log(this.isEditMode);
    console.log(this.data);

    if (this.form.get('workspace_id')) {
      this.workspaceControlSubscription = this.form
        .get('workspace_id')
        ?.valueChanges.subscribe((workspaceId) => {
          this.selectedWorkspaceIdForChild = workspaceId;

          const permissionsControl = this.form.get('permissions');
          if (permissionsControl) {
            permissionsControl.markAsUntouched();
            permissionsControl.markAsPristine();
            permissionsControl.updateValueAndValidity();
          }
        });
    }
  }

  save() {
    if (this.form.valid) {
      console.log('Formulario válido. Enviando datos:', this.form.value);
      this.dialogRef.close(this.form.value);
    } else {
      this.form.markAllAsTouched();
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
        return this.translate.instant('VALIDATION.ROLE_NAME_REQUIRED');
      }
      if (control.errors?.['pattern']) {
        return this.translate.instant('VALIDATION.ROLE_LETTER_REQUIRED');
      }
    }
    return '';
  }

  get showNameErrors(): boolean {
    const control = this.nameControl;
    return !!(control && control.touched && control.invalid);
  }

  get permissionsControl(): AbstractControl | null {
    return this.form.get('permissions');
  }

  get permissionsErrorMessage(): string {
    const control = this.permissionsControl;
    if (control && control.touched && control.invalid) {
      if (control.errors?.['required'] || control.errors?.['minlength']) {
        return this.translate.instant('VALIDATION.PERMISSION_ONE_REQUIRED');
      }
    }
    return '';
  }

  get showPermissionsErrors(): boolean {
    const control = this.permissionsControl;
    return !!(control && control.invalid && (control.touched || control.dirty));
  }

  cancel() {
    this.dialogRef.close();
  }

  isProtectedRole(name: string | undefined): boolean {
    return ['administrator'].includes(name?.toLowerCase() || '');
  }
}
