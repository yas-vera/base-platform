import { Injectable } from '@angular/core';
import { BehaviorSubject } from 'rxjs';

@Injectable({ providedIn: 'root' })
export class LoaderService {
  private loading = new BehaviorSubject<boolean>(false);
  loading$ = this.loading.asObservable();

  /**
   * Muestra el loader.
   * Usa setTimeout(0) para retrasar la actualización del estado
   * y evitar ExpressionChangedAfterItHasBeenCheckedError.
   */
  show() {
    setTimeout(() => {
      this.loading.next(true);
    }, 0);
  }

  /**
   * Oculta el loader.
   * Usa setTimeout(0) para retrasar la actualización del estado
   * y evitar ExpressionChangedAfterItHasBeenCheckedError.
   */
  hide() {
    setTimeout(() => {
      this.loading.next(false);
    }, 0);
  }
}
