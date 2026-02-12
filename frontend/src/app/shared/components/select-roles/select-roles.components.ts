import {
  Component,
  OnInit,
  Input,
  Output,
  EventEmitter,
  OnChanges,
  SimpleChanges,
  ChangeDetectionStrategy,
  ChangeDetectorRef,
  forwardRef,
} from '@angular/core';

import { RoleService } from '../../../services/role.service';
import { CommonModule } from '@angular/common';

import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { MatOptionModule } from '@angular/material/core';
import { MatInputModule } from '@angular/material/input';

import { ControlValueAccessor, NG_VALUE_ACCESSOR } from '@angular/forms';
import { Observable } from 'rxjs';

@Component({
  selector: 'app-select-roles',
  templateUrl: './select-roles.components.html',
  styleUrls: ['./select-roles.components.scss'],
  standalone: true,
  imports: [
    CommonModule,
    MatFormFieldModule,
    MatSelectModule,
    MatOptionModule,
    MatInputModule,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,
  providers: [
    {
      provide: NG_VALUE_ACCESSOR,
      useExisting: forwardRef(() => SelectRoleComponent),
      multi: true,
    },
    RoleService,
  ],
})
export class SelectRoleComponent implements OnInit, ControlValueAccessor {
  @Input() label: string = '';
  @Input() selectedRoleName: string | null = null;
  @Input() isSuperAdminContext: boolean = false;
  @Input() selectedWorkspaceId: number | null = null;
  @Input() isEditMode: boolean = false;
  @Input() useStaticOptions: boolean = false;
  @Input() staticOptions: string[] = [];

  @Output() selectionChange = new EventEmitter<string | null>();

  @Input() showError: boolean = false;
  @Input() errorMessage: string = '';

  roles: IRole[] = [];
  private onChange: (value: string | null) => void = () => {};
  private onTouched: () => void = () => {};
  public disabled: boolean = false;

  constructor(
    private roleService: RoleService,
    private cdRef: ChangeDetectorRef
  ) {}

  ngOnInit(): void {
    if (this.useStaticOptions) {
      this.buildStaticRoles();
      return;
    }

    if (!this.isSuperAdminContext) {
      this.loadRoles();
    }
  }

  ngOnChanges(changes: SimpleChanges): void {
    if (this.useStaticOptions) {
      // En modo estático no dependemos de workspace ni de contexto superadmin
      this.buildStaticRoles();
      return;
    }

    const isSuperAdminContextChange = changes['isSuperAdminContext'];
    const selectedWorkspaceIdChange = changes['selectedWorkspaceId'];
    const isEditModeChange = changes['isEditMode'];

    if (isSuperAdminContextChange || isEditModeChange) {
      if (this.isSuperAdminContext) {
        if (this.isEditMode && this.selectedWorkspaceId !== null) {
          this.setDisabledState(false);
          this.loadRolesByWorkspaceId(this.selectedWorkspaceId);
        } else {
          this.roles = [];
          this.selectedRoleName = null;
          this.onChange(null);
          this.setDisabledState(true);
        }
      } else {
        this.setDisabledState(false);
        this.loadRoles();
      }
      this.cdRef.detectChanges();
    }

    if (selectedWorkspaceIdChange && this.isSuperAdminContext) {
      if (this.selectedWorkspaceId !== null) {
        this.loadRolesByWorkspaceId(this.selectedWorkspaceId);
        this.setDisabledState(false);
      } else {
        this.roles = [];
        this.selectedRoleName = null;
        this.onChange(null);
        this.setDisabledState(true);
      }
      this.cdRef.detectChanges();
    }
  }

  writeValue(value: string | null): void {
    this.selectedRoleName = value === undefined ? null : value;
    this.cdRef.detectChanges();
  }

  registerOnChange(fn: (value: string | null) => void): void {
    this.onChange = fn;
  }

  registerOnTouched(fn: () => void): void {
    this.onTouched = fn;
  }

  setDisabledState(isDisabled: boolean): void {
    this.disabled = isDisabled;
    this.cdRef.detectChanges();
  }

  private buildStaticRoles(): void {
    this.roles = (this.staticOptions || []).map((name, index) => ({
      id: index,
      name,
      guard_name: 'api',
      workspace_id: 0,
      created_at: new Date(),
      updated_at: new Date(),
      permissions: [],
      is_in_use: false,
    }));
    this.cdRef.detectChanges();
  }

  loadRoles(): void {
    this.roleService.getAll().subscribe(
      (response: IRoleResponse) => {
        this.roles = response.data;
        this.cdRef.detectChanges();
      },
      (error) => {
        this.cdRef.detectChanges();
      }
    );
  }

  loadRolesByWorkspaceId(id: number) {
    this.roleService.getByWorkspaceId(id).subscribe(
      (response: IRoleWorkspacesResponse) => {
        this.roles = response.data?.roles;
        this.cdRef.detectChanges();
      },
      (error) => {
        this.cdRef.detectChanges();
      }
    );
  }

  onMatSelectionChange(event: any): void {
    const selectedValue: string | null = event.value;
    this.selectedRoleName = selectedValue;
    this.onChange(selectedValue);
    this.onTouched();
  }

  onBlur(): void {
    this.onTouched();
  }
}
