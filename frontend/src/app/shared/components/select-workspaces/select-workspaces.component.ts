import {
  Component,
  OnInit,
  Input,
  Output,
  EventEmitter,
  OnChanges, // Usado para ver si cambia el Input, aunque no es estrictamente necesario aquí
  SimpleChanges,
  ChangeDetectionStrategy,
  ChangeDetectorRef,
  forwardRef,
} from '@angular/core';

import { WorkspaceService } from '../../../services/workspace.service'; // Asegúrate de la ruta correcta a tu servicio

import { CommonModule } from '@angular/common'; // Necesario para directivas como *ngFor, *ngIf

// Angular Material Modules
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatSelectModule } from '@angular/material/select';
import { MatOptionModule } from '@angular/material/core';
import { MatInputModule } from '@angular/material/input'; // Incluido por si acaso, no siempre es necesario directamente para un select

import {
  ControlValueAccessor,
  NG_VALUE_ACCESSOR,
  FormsModule,
} from '@angular/forms'; // Importa FormsModule para [(ngModel)]
import { Observable } from 'rxjs'; // Usado por el servicio, pero no directamente en el componente si ya está en el subscribe

// --- Interfaces para Workspace (deben coincidir con las que me pasaste) ---
export interface IWorkspace {
  id: number;
  name: string;
  slug: string;
  description: string | null;
  created_at: Date;
  updated_at: Date;
}

export interface IWorkspaceResponse {
  data: IWorkspace[];
  message: string;
}
// -------------------------------------------------------------------------

@Component({
  selector: 'app-select-workspaces',
  templateUrl: './select-workspaces.component.html',
  styleUrls: ['./select-workspaces.component.scss'],
  standalone: true, // Indica que este es un componente standalone
  imports: [
    CommonModule,
    FormsModule, // Necesario para [(ngModel)] en el mat-select
    MatFormFieldModule,
    MatSelectModule,
    MatOptionModule,
    MatInputModule,
  ],
  changeDetection: ChangeDetectionStrategy.OnPush, // Estrategia de detección de cambios
  providers: [
    {
      provide: NG_VALUE_ACCESSOR,
      useExisting: forwardRef(() => SelectWorkspacesComponent),
      multi: true,
    },
    // Asegúrate de que WorkspaceService esté provisto en el módulo raíz,
    // o aquí si es solo para este componente (pero generalmente es a nivel de root).
    // Si ya está provisto en root, puedes eliminarlo de aquí.
    WorkspaceService,
  ],
})
export class SelectWorkspacesComponent implements OnInit, ControlValueAccessor {
  @Input() label: string = ''; // Etiqueta del campo
  // Input para el valor seleccionado (ID del workspace), puede ser null
  @Input() selectedWorkspaceId: number | null = null;
  // Output para emitir cambios si se usa sin formControlName directamente
  @Output() selectionChange = new EventEmitter<number | null>();

  // Inputs para mostrar errores desde el componente padre
  @Input() showError: boolean = false;
  @Input() errorMessage: string = '';

  workspaces: IWorkspace[] = []; // Array para almacenar los workspaces cargados

  // Funciones de ControlValueAccessor
  private onChange: (value: number | null) => void = () => {};
  private onTouched: () => void = () => {};
  disabled: boolean = false; // Estado deshabilitado del control

  constructor(
    private workspacesService: WorkspaceService,
    private cdRef: ChangeDetectorRef // Inyecta ChangeDetectorRef para detección de cambios manual
  ) {}

  ngOnInit(): void {
    this.loadWorkspaces(); // Carga los workspaces al inicializar el componente
  }

  // ngOnChanges no se usa en este caso particular, puedes eliminarlo si no lo necesitas.
  // Pero lo mantengo si tienes alguna lógica futura que dependa de cambios en Inputs.
  ngOnChanges(changes: SimpleChanges): void {
    // Ejemplo de uso: si el ID de workspace cambia de forma externa
    if (
      changes['selectedWorkspaceId'] &&
      changes['selectedWorkspaceId'].currentValue !== undefined
    ) {
      this.writeValue(changes['selectedWorkspaceId'].currentValue);
    }
  }

  // Implementación de ControlValueAccessor
  // Establece el valor del control de formulario
  writeValue(value: number | null): void {
    this.selectedWorkspaceId = value === undefined ? null : value;
    // Forzar detección de cambios ya que la estrategia es OnPush
    this.cdRef.detectChanges();
  }

  // Registra la función que se llamará cuando el valor cambie
  registerOnChange(fn: (value: number | null) => void): void {
    this.onChange = fn;
  }

  // Registra la función que se llamará cuando el control sea "tocado" (blurred)
  registerOnTouched(fn: () => void): void {
    this.onTouched = fn;
  }

  // Establece el estado deshabilitado del control
  setDisabledState?(isDisabled: boolean): void {
    this.disabled = isDisabled;
    this.cdRef.detectChanges();
  }

  // Método para cargar los workspaces desde el servicio
  loadWorkspaces(): void {
    this.workspacesService.getAll().subscribe(
      (response: IWorkspaceResponse) => {
        this.workspaces = response.data;
        console.log(
          'Workspaces cargados en SelectWorkspacesComponent:',
          this.workspaces
        );
        this.cdRef.detectChanges(); // Forzar detección de cambios
      },
      (error) => {
        console.error(
          'Error loading workspaces in SelectWorkspacesComponent:',
          error
        );
        // Podrías manejar el error de forma más amigable aquí (ej. mostrar un mensaje al usuario)
        this.cdRef.detectChanges(); // Forzar detección de cambios incluso en error
      }
    );
  }

  // Manejador de eventos para el cambio de selección en el mat-select
  onMatSelectionChange(event: any): void {
    const selectedValue: number | null = event.value; // El valor de event.value es el ID
    this.selectedWorkspaceId = selectedValue; // Actualiza la propiedad interna
    this.onChange(selectedValue); // Notifica al Reactive Form que el valor ha cambiado
    this.onTouched(); // Marca el control como "tocado"
    this.selectionChange.emit(selectedValue); // Emite un evento (útil si no usas formControlName)
  }

  // Manejador de eventos para el blur del control
  onBlur(): void {
    this.onTouched(); // Marca el control como "tocado"
  }
}
