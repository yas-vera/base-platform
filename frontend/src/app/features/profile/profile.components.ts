import {
  Component,
  inject,
  ViewChild,
  OnInit,
  ChangeDetectorRef,
} from '@angular/core';
import {
  FormBuilder,
  FormGroup,
  ReactiveFormsModule,
  Validators,
  AbstractControl,
  ValidationErrors,
  ValidatorFn,
} from '@angular/forms';
import { CommonModule } from '@angular/common';
import { MatButtonModule } from '@angular/material/button';
import { MatFormFieldModule } from '@angular/material/form-field';
import { MatIconModule } from '@angular/material/icon';
import { MatInputModule } from '@angular/material/input';
import { UsersService } from '../../services/users.service';

import { ConfirmDialog } from '../../shared/components/confirm-dialog/confirm-dialog';
import { CustomSearchInputComponent } from '../../shared/components/custom-search-input/custom-search-input.component';
import { NotificationService } from '../../core/services/notification/notification.service';
import { CustomInputComponent } from '../../shared/components/Custom-Input/custom-input.component';
import { TranslateModule, TranslateService } from '@ngx-translate/core';
import { AuthService } from '../../services/auth.service';
import { _KEYS } from '../../core/constants/keys.constant';
import { SessionService } from '../../services/session.service';
import { Router } from '@angular/router';

@Component({
  selector: 'app-profile',
  imports: [
    CommonModule,
    MatFormFieldModule,
    MatInputModule,
    MatButtonModule,
    MatIconModule,
    CustomInputComponent,
    ReactiveFormsModule,
    TranslateModule,
  ],
  templateUrl: './profile.components.html',
  styleUrl: './profile.components.scss',
})
export class Profile implements OnInit {
  form: FormGroup;
  formPass: FormGroup;
  userId: number | null = null;
  isLoading: boolean = false;
  isSaving: boolean = false;

  isPasswordSaving: boolean = false;
  isPasswordUpdate: boolean = false;

  userData: IUser | null = null;
  private notificationService = inject(NotificationService);
  private translate = inject(TranslateService);
  private authService = inject(AuthService)
  private sessionService = inject(SessionService);
  router = inject(Router);
  constructor(
    private fb: FormBuilder,
    private usersService: UsersService,
    private cdRef: ChangeDetectorRef,
    
  ) {
    this.form = this.fb.group({
      name: [
        this.userData?.name || '',
        [Validators.required, Validators.pattern(/[a-zA-Z]/)],
      ],
      email: [
        this.userData?.email || '',
        [Validators.required, Validators.email],
      ],
    });

    this.formPass = this.fb.group(
      {
        password: ['', [Validators.required, Validators.minLength(8)]],
        passwordNew: ['', [Validators.required, Validators.minLength(8)]],
        confirmPassword: ['', [Validators.required]],
      },
      { validators: this.passwordMatchValidator }
    );
  }

  ngOnInit(): void {
    this.userId = this.getUserIdFromLocalStorage();
    this.getUser();
    
  }

  getUser() {
    console.log(this.userId);
    if (this.userId === null) {
      console.warn('Cannot fetch user: userId is null.');
      return;
    }
    this.usersService.getById(this.userId).subscribe({
      next: (response: any) => {
        this.userData = response.data;
        console.log('1. UserData completa recibida en Profile:', this.userData);
        this.isPasswordUpdate = this.userData?.must_change_password || false;
        this.form.patchValue({
          name: this.userData?.name,
          email: this.userData?.email,
        });
        this.cdRef.detectChanges();
      },
      error: (err) => {
        console.error('Error al cargar la información del usuario:', err);
      },
    });
  }

  saveProfile(): void {
    this.form.markAllAsTouched();
    if (this.form.invalid) {
      return;
    }

    this.isSaving = true;
    this.cdRef.detectChanges();

    const formValue = {
      name: this.form.value.name,
      email: this.form.value.email,
    };

    this.usersService.updateProfile(formValue).subscribe({
      next: (response: any) => {
        const successMessage = this.translate.instant('MESSAGES.PROFILE_UPDATE_SUSCCES');
        this.notificationService.showSuccess(successMessage);
        this.isSaving = false;
        console.log(response.user);
        this.userData = response.user || this.userData;
        console.log(this.userData);
        this.form.markAsPristine();
        this.cdRef.detectChanges();
      },
      error: (err) => {
        console.log(err.error.message);
        const msgErr = err.error.message;
        this.notificationService.showError(msgErr);
        this.isSaving = false;
        this.cdRef.detectChanges();
      },
    });
  }

  getUserIdFromLocalStorage() {
    const userInfoRaw = localStorage.getItem('user_info');

    if (userInfoRaw) {
      try {
        const userInfo = JSON.parse(userInfoRaw);

        if (userInfo && typeof userInfo.id === 'number') {
          return userInfo.id;
        } else {
          console.warn(
            'User info found in localStorage, but "id" property is missing or not a number.'
          );
          return null;
        }
      } catch (error) {
        console.error('Error parsing user_info from localStorage:', error);
        return null;
      }
    } else {
      console.log('No user_info found in localStorage.');
      return null;
    }
  }

  get nameControl(): AbstractControl | null {
    return this.form.get('name');
  }
  get emailControl(): AbstractControl | null {
    return this.form.get('email');
  }

  get showNameErrors(): boolean {
    const control = this.nameControl;
    return !!(control && control.invalid && (control.touched || control.dirty));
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

  get showEmailErrors(): boolean {
    const control = this.emailControl;
    return !!(control && control.invalid && (control.touched || control.dirty));
  }
  get emailErrorMessage(): string {
    const control = this.emailControl;
    if (control?.hasError('required')) {
      return this.translate.instant('VALIDATION.EMAIL');
    }
    if (control?.hasError('email')) {
      return this.translate.instant('VALIDATION.EMAIL_FORMAT');
    }
    return '';
  }

  passwordMatchValidator: ValidatorFn = (
    control: AbstractControl
  ): ValidationErrors | null => {
    const password = control.get('passwordNew');
    const confirmPassword = control.get('confirmPassword');

    if (
      password &&
      confirmPassword &&
      password.value !== confirmPassword.value
    ) {
      return { passwordMismatch: true };
    }

    return null;
  };

  savePass(): void {
    this.formPass.markAllAsTouched();

    if (this.formPass.invalid) {
      return;
    }

    if (this.formPass.errors?.['passwordMismatch']) {
      const msgError = this.translate.instant('VALIDATION.PASSWORD_MATCH');
      this.notificationService.showError(msgError);
      return;
    }

    this.isPasswordSaving = true;
    this.cdRef.detectChanges();

    const currentPassword = this.formPass.value.password;
    const newPassword = this.formPass.value.passwordNew;

    console.log(currentPassword);
    console.log(newPassword);

    const passwordData = {
      current_password: currentPassword,
      new_password: newPassword,
      new_password_confirmation: newPassword,
    };

    this.usersService
      .changePassword(passwordData)
      .pipe()
      .subscribe({
        next: (response: any) => {

          this.notificationService.showSuccess(this.translate.instant('MESSAGES.PASSWORD_SUSCCES'));
          console.log(response);
          this.isPasswordSaving = false;
          this.formPass.reset();
          this.form.markAsPristine();
          this.cdRef.detectChanges();
          if(this.isPasswordUpdate){
              this.authService.logout().subscribe({
                next: () => {
                  localStorage.removeItem(_KEYS.ACCESS_TOKEN);
                  
                  this.sessionService.clearSessionId();
          
                  this.router.navigate(['/auth/login']);
                },
                error: (err) => {
                  console.error('Error en logout', err);
                  localStorage.removeItem(_KEYS.ACCESS_TOKEN);
                  this.router.navigate(['/auth/login']);
                },
              });
          }
             
        },
        error: (err) => {
          console.log(err);
          const errorMsg = err.error.message;
          this.notificationService.showError(errorMsg || 'Error');
          this.isPasswordSaving = false;
          this.cdRef.detectChanges();
        },
      });
  }

  get currentPasswordControl(): AbstractControl | null {
    return this.formPass.get('password');
  }
  get newPasswordControl(): AbstractControl | null {
    return this.formPass.get('passwordNew');
  }
  get confirmPasswordControl(): AbstractControl | null {
    return this.formPass.get('confirmPassword');
  }

  get showCurrentPasswordErrors(): boolean {
    const control = this.currentPasswordControl;
    return !!(control && control.invalid && (control.touched || control.dirty));
  }
  get currentPasswordErrorMessage(): string {
    const control = this.currentPasswordControl;
    if (control?.hasError('required')) {
      return this.translate.instant('VALIDATION.PASSWORD_CURRENT');
    }
    if (control?.hasError('minlength')) {
      const requiredLength = control.errors?.['minlength'].requiredLength;
      return this.translate.instant('VALIDATION.PASSWORD_MIN_LENGTH', { min: requiredLength });
    }
    return '';
  }

  get showNewPasswordErrors(): boolean {
    const control = this.newPasswordControl;
    return !!(control && control.invalid && (control.touched || control.dirty));
  }
  get newPasswordErrorMessage(): string {
    const control = this.newPasswordControl;
    if (control?.hasError('required')) {
      return this.translate.instant('VALIDATION.PASSWORD_NEW');
    }
    if (control?.hasError('minlength')) {
      const requiredLength = control.errors?.['minlength'].requiredLength;
      return this.translate.instant('VALIDATION.PASSWORD_MIN_LENGTH', { min: requiredLength });
    }
    return '';
  }

  get showConfirmPasswordErrors(): boolean {
    const control = this.confirmPasswordControl;
    return (
      !!(control && control.invalid && (control.touched || control.dirty)) ||
      !!(
        this.formPass.errors?.['passwordMismatch'] &&
        (this.newPasswordControl?.touched ||
          this.confirmPasswordControl?.touched)
      )
    );
  }
  get confirmPasswordErrorMessage(): string {
    const control = this.confirmPasswordControl;
    if (control?.hasError('required')) {
      return this.translate.instant('VALIDATION.PASSWORD_CONFIRM');
    }
    if (this.formPass.errors?.['passwordMismatch']) {
      return this.translate.instant('VALIDATION.PASSWORD_MATCH');
    }
    return '';
  }
}
