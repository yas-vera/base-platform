import { Injectable } from '@angular/core';
import { fromEvent, map, startWith, shareReplay } from 'rxjs';

@Injectable({
  providedIn: 'root',
})
export class DeviceService {
  private readonly breakpoint = 600;

  public readonly isMobile$ = fromEvent(window, 'resize').pipe(
    map(() => window.innerWidth <= this.breakpoint),
    startWith(window.innerWidth <= this.breakpoint),
    shareReplay(1) 
  );
}
