import { Component, Inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { TranslateModule } from '@ngx-translate/core';
import {
  MAT_DIALOG_DATA,
  MatDialogModule,
  MatDialogRef,
} from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';

@Component({
  selector: 'app-default-user-info-dialog',
  standalone: true,
  imports: [CommonModule, MatDialogModule, MatButtonModule, TranslateModule],
  templateUrl: './default-user-info-dialog.component.html',
  styleUrls: ['./default-user-info-dialog.component.scss'],
})
export class DefaultUserInfoDialogComponent {
  constructor(
    private dialogRef: MatDialogRef<DefaultUserInfoDialogComponent>,
    @Inject(MAT_DIALOG_DATA)
    public data: { name: string; email: string; password: string; role: string }
  ) {
    this.dialogRef.disableClose = true;
  }

  close(): void {
    this.dialogRef.close();
  }
}

