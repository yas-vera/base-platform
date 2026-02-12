import {
  Component,
  OnInit,
  Input,
  OnChanges,
  SimpleChanges,
  ChangeDetectionStrategy,
  ChangeDetectorRef,
  forwardRef,
  OnDestroy,
  ElementRef,
  HostListener,
} from '@angular/core';
import {
  ControlValueAccessor,
  NG_VALUE_ACCESSOR,
  ReactiveFormsModule,
  FormsModule,
} from '@angular/forms';
import { CommonModule } from '@angular/common';
import { PermissionsService } from '../../../services/permission.services';
import { TranslateModule, TranslateService } from '@ngx-translate/core';

import { PickListModule } from 'primeng/picklist';

import { takeUntil } from 'rxjs/operators';
import { Subject, Observable } from 'rxjs';
import { finalize } from 'rxjs/operators';

export interface IPermissions {
  id: number;
  name: string;
  guard_name: string;
  created_at: string;
  updated_at: string;
  workspace_id?: number | null;
}

@Component({
  selector: 'app-select-permission',
  templateUrl: './select-permissioon.components.html',
  styleUrls: ['./select-permissioon.components.scss'],
  standalone: true,
  imports: [
    CommonModule,
    ReactiveFormsModule,
    FormsModule,
    PickListModule,
    TranslateModule,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush,

  providers: [
    {
      provide: NG_VALUE_ACCESSOR,
      useExisting: forwardRef(() => SelectPermissionComponent),
      multi: true,
    },
  ],
})
export class SelectPermissionComponent
  implements OnInit, OnChanges, OnDestroy, ControlValueAccessor
{
  @Input() label: string = 'Permisos';
  @Input() disabled: boolean = false;
  @Input() showError: boolean = false;
  @Input() errorMessage: string = '';
  @Input() isSuperAdminContext: boolean = false;
  @Input() selectedWorkspaceId: number | null = null;

  allPermissionsFromService: IPermissions[] = [];
  availablePermissions: IPermissions[] = [];
  selectedPermissions: IPermissions[] = [];
  isLoadingPermissions: boolean = false;

  private _valueFromParent: string[] = [];

  private onChange: (value: string[] | null) => void = () => {};
  private onTouched: () => void = () => {};
  private ngUnsubscribe = new Subject<void>();

  constructor(
    private permissionService: PermissionsService,
    private cdRef: ChangeDetectorRef,
    private elementRef: ElementRef
  ) {}

  ngOnInit(): void {
    this.loadPermissions();
  }

  ngOnDestroy(): void {
    this.ngUnsubscribe.next();
    this.ngUnsubscribe.complete();
  }

  ngOnChanges(changes: SimpleChanges): void {
    if (changes['disabled']) {
      this.cdRef.detectChanges();
    }

    const isSuperAdminContextChanged = changes['isSuperAdminContext'];
    const selectedWorkspaceIdChanged = changes['selectedWorkspaceId'];

    if (selectedWorkspaceIdChanged && !selectedWorkspaceIdChanged.firstChange) {
      this.selectedPermissions = [];
      this.availablePermissions = [];
      this.onChange([]);
      this._valueFromParent = [];

      this.loadPermissions();

      Promise.resolve().then(() => {
        this.cdRef.detectChanges();
      });
    } else if (
      isSuperAdminContextChanged ||
      (selectedWorkspaceIdChanged && selectedWorkspaceIdChanged.firstChange)
    ) {
      this.loadPermissions();
    }

    this.cdRef.detectChanges();
  }

  writeValue(value: string[] | null): void {
    console.log(value);
    this._valueFromParent = value || [];
    if (this.allPermissionsFromService.length > 0) {
      this.initializePickListLists(new Set(this._valueFromParent));
    } else {
      this.loadPermissions();
    }
    this.cdRef.detectChanges();
  }

  registerOnChange(fn: (value: string[] | null) => void): void {
    this.onChange = fn;
  }

  registerOnTouched(fn: () => void): void {
    this.onTouched = fn;
  }

  setDisabledState(isDisabled: boolean): void {
    this.disabled = isDisabled;
    this.cdRef.detectChanges();
  }

  loadPermissions(): void {
    if (this.isLoadingPermissions) {
      return;
    }
    let permissionsObservable: Observable<any> | undefined;

    if (this.isSuperAdminContext && this.selectedWorkspaceId !== null) {
      permissionsObservable = this.permissionService.getPermissionsByWorkspace(
        this.selectedWorkspaceId
      );
    } else if (this.isSuperAdminContext && this.selectedWorkspaceId === null) {
      this.allPermissionsFromService = [];
      this.initializePickListLists(new Set(this._valueFromParent));
      this.cdRef.detectChanges();
      return;
    } else {
      permissionsObservable = this.permissionService.getAll('',1,10000);
    }

    if (permissionsObservable) {
      this.isLoadingPermissions = true;
      permissionsObservable
        .pipe(
          takeUntil(this.ngUnsubscribe),
          finalize(() => {
            this.isLoadingPermissions = false;
            this.cdRef.detectChanges();
          })
        )
        .subscribe(
          (response: any) => {
            this.allPermissionsFromService = response.data;
            this.initializePickListLists(new Set(this._valueFromParent));
            this.cdRef.detectChanges();
          },
          (error) => {
            console.error('Error al cargar permisos:', error);
            this.allPermissionsFromService = [];
            this.initializePickListLists(new Set());
            this.cdRef.detectChanges();
          }
        );
    }
  }

  private initializePickListLists(initialSelectedNames: Set<string>): void {
    if (
      this.allPermissionsFromService &&
      this.allPermissionsFromService.length > 0
    ) {
      this.availablePermissions = this.allPermissionsFromService.filter(
        (p) => !initialSelectedNames.has(p.name)
      );
      this.selectedPermissions = this.allPermissionsFromService.filter((p) =>
        initialSelectedNames.has(p.name)
      );
    } else {
      this.availablePermissions = [];
      this.selectedPermissions = [];
    }
    this.cdRef.detectChanges();
  }

  handleMoveToTarget(event: any): void {
    event.items.forEach((movedItem: IPermissions) => {
      const indexInAvailable = this.availablePermissions.findIndex(
        (p) => p.id === movedItem.id
      );
      if (indexInAvailable > -1) {
        this.availablePermissions.splice(indexInAvailable, 1);
      }

      const indexInSelected = this.selectedPermissions.findIndex(
        (p) => p.id === movedItem.id
      );
      if (indexInSelected === -1) {
        this.selectedPermissions.push(movedItem);
      }
    });
    this.updatePickListAndCVA();
  }

  handleMoveToSource(event: any): void {
    event.items.forEach((movedItem: IPermissions) => {
      const indexInSelected = this.selectedPermissions.findIndex(
        (p) => p.id === movedItem.id
      );
      if (indexInSelected > -1) {
        this.selectedPermissions.splice(indexInSelected, 1);
      }

      const indexInAvailable = this.availablePermissions.findIndex(
        (p) => p.id === movedItem.id
      );
      if (indexInAvailable === -1) {
        this.availablePermissions.push(movedItem);
      }
    });
    this.updatePickListAndCVA();
  }

  private updatePickListAndCVA(): void {
    this.availablePermissions = [...this.availablePermissions];
    this.selectedPermissions = [...this.selectedPermissions];

    const selectedNames = this.selectedPermissions.map(
      (permission) => permission.name
    );
    this.onChange(selectedNames);
    this.onTouched();
    this.cdRef.detectChanges();
  }

  moveItemToTarget(permission: IPermissions): void {
    if (this.disabled) return;

    const index = this.availablePermissions.findIndex(
      (p) => p.id === permission.id
    );
    if (index > -1) {
      const [movedItem] = this.availablePermissions.splice(index, 1);
      this.selectedPermissions.push(movedItem);

      this.updatePickListAndCVA();
    }
  }

  moveItemToSource(permission: IPermissions): void {
    if (this.disabled) return;

    const index = this.selectedPermissions.findIndex(
      (p) => p.id === permission.id
    );
    if (index > -1) {
      const [movedItem] = this.selectedPermissions.splice(index, 1);
      this.availablePermissions.push(movedItem);

      this.updatePickListAndCVA();
    }
  }

  @HostListener('document:click', ['$event'])
  onClickOutside(event: Event): void {
    if (
      !this.elementRef.nativeElement.contains(event.target) &&
      !this.isPrimeNgOverlay(event.target as HTMLElement)
    ) {
      this.onTouched();
      this.cdRef.detectChanges();
    }
  }

  private isPrimeNgOverlay(element: HTMLElement): boolean {
    return (
      element.closest('.p-picklist-list') !== null ||
      element.closest('.p-picklist-buttons') !== null ||
      element.closest('.p-component-overlay') !== null ||
      element.closest('.p-dialog') !== null
    );
  }
}
