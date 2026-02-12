import { Injectable } from '@angular/core';
import {
  MatSnackBar,
  MatSnackBarConfig,
  MatSnackBarHorizontalPosition,
  MatSnackBarVerticalPosition,
} from '@angular/material/snack-bar';
import { TranslateService } from '@ngx-translate/core';

@Injectable({
  providedIn: 'root',
})
export class NotificationService {
  private defaultDuration = 4000;
  private defaultHorizontalPosition: MatSnackBarHorizontalPosition = 'right';
  private defaultVerticalPosition: MatSnackBarVerticalPosition = 'top';

  constructor(
    private snackBar: MatSnackBar,
    private translateService: TranslateService
  ) {}

  showError(
    message: string,
    duration?: number,
    horizontalPos?: MatSnackBarHorizontalPosition,
    verticalPos?: MatSnackBarVerticalPosition
  ) {
    this.showNotification(
      message,
      'error-snackbar',
      duration ?? this.defaultDuration,
      horizontalPos ?? this.defaultHorizontalPosition,
      verticalPos ?? this.defaultVerticalPosition
    );
  }

  showSuccess(
    message: string,
    duration?: number,
    horizontalPos?: MatSnackBarHorizontalPosition,
    verticalPos?: MatSnackBarVerticalPosition
  ) {
    this.showNotification(
      message,
      'success-snackbar',
      duration ?? this.defaultDuration,
      horizontalPos ?? this.defaultHorizontalPosition,
      verticalPos ?? this.defaultVerticalPosition
    );
  }
  showInfo(
      message: string,
      duration?: number,
      horizontalPos?: MatSnackBarHorizontalPosition,
      verticalPos?: MatSnackBarVerticalPosition
    ) {
      this.showNotification(
        message,
        'info-snackbar',
        duration ?? this.defaultDuration,
        horizontalPos ?? this.defaultHorizontalPosition,
        verticalPos ?? this.defaultVerticalPosition
      );
    }
  showCustom(
    message: string,
    panelClass: string,
    duration: number = this.defaultDuration,
    horizontalPos: MatSnackBarHorizontalPosition = this
      .defaultHorizontalPosition,
    verticalPos: MatSnackBarVerticalPosition = this.defaultVerticalPosition,
    actionText: string = 'Cerrar'
  ) {
    this.showNotification(
      message,
      panelClass,
      duration,
      horizontalPos,
      verticalPos,
      actionText
    );
  }

  private showNotification(
    message: string,
    panelClass: string,
    duration: number,
    horizontalPos: MatSnackBarHorizontalPosition,
    verticalPos: MatSnackBarVerticalPosition,
    actionText: string = 'MESSAGES.CLOSE'
  ) {
    const config: MatSnackBarConfig = {
      duration: duration,
      panelClass: [panelClass],
      horizontalPosition: horizontalPos,
      verticalPosition: verticalPos,
    };
    const translatedActionText = this.translateService.instant(actionText);

    this.snackBar.open(message, translatedActionText, config);
  }
}
