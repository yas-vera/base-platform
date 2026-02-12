import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { MatDialogModule, MatDialogRef } from '@angular/material/dialog';
import { MatButtonModule } from '@angular/material/button';
import { TranslateModule } from '@ngx-translate/core';
import { MatCheckboxModule } from '@angular/material/checkbox';
import {
  FormBuilder,
  FormGroup,
  ReactiveFormsModule,
  Validators,
  AbstractControl,
} from '@angular/forms';

@Component({
  selector: 'app-terms-dialog',
  templateUrl: './terms-dialog.component.html',
  styleUrls: ['./terms-dialog.component.scss'],
  standalone: true,
  imports: [
    MatDialogModule,
    MatButtonModule,
    TranslateModule,
    ReactiveFormsModule,
    MatCheckboxModule,
    CommonModule
  ],
})
export class TermsDialogComponent implements OnInit {
  termsForm: FormGroup;

  constructor(
    public dialogRef: MatDialogRef<TermsDialogComponent>,
    private fb: FormBuilder
  ) {
    this.dialogRef.disableClose = true;

    this.termsForm = this.fb.group({
      consent: [false, Validators.requiredTrue],
    });
  }

  ngOnInit(): void {}

  get consentControl(): AbstractControl | null {
    return this.termsForm.get('consent');
  }

  onAcceptTerms(): void {
    this.termsForm.markAllAsTouched();

    if (this.termsForm.valid) {
      this.dialogRef.close({ accepted: true });
    }
  }

  onNoClick(): void {
    console.log('Modal de términos cancelado.');
    this.dialogRef.close({ accepted: false });
  }
}
