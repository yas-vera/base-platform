import { Component, Inject } from '@angular/core';
import { MAT_DIALOG_DATA, MatDialogRef } from '@angular/material/dialog';
import { CommonModule } from '@angular/common'; 
import { MatButtonModule } from '@angular/material/button'; 
import { MatDialogModule } from '@angular/material/dialog'; 
import { MatChipsModule } from '@angular/material/chips'; 
import { TranslateModule, TranslateService } from '@ngx-translate/core';

@Component({
  selector: 'app-permissions-dialog',
  templateUrl: './permissions-dialog.component.html',
  styleUrls: ['./permissions-dialog.component.scss'], 
  standalone: true,
  imports: [
    CommonModule,
    MatDialogModule,
    MatButtonModule,
    MatChipsModule,
    TranslateModule
  ]
})
export class PermissionsDialogComponent {
  constructor(
    public dialogRef: MatDialogRef<PermissionsDialogComponent>,
    
    @Inject(MAT_DIALOG_DATA) public data: { permissions: { name: string }[] }
  ) {
    this.dialogRef.disableClose = true;

    console.log("Datos recibidos en PermissionsDialogComponent:", data.permissions);
  }

  closeDialog(): void {
    this.dialogRef.close();
  }
}
