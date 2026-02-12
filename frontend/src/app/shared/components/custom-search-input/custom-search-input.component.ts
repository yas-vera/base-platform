import { Component, Input, Output, EventEmitter } from '@angular/core';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'app-custom-search-input',
  standalone: true, 
  imports: [CommonModule], 
  templateUrl: './custom-search-input.component.html',
  styleUrls: ['./custom-search-input.component.scss'],
})
export class CustomSearchInputComponent {
  @Input() placeholder: string = 'Search...'; 
  @Input() label: string = ''; 
  @Input() type: string = 'text'; 

  @Output() searchChange = new EventEmitter<string>();

  inputValue: string = '';

  onInputChange(event: Event): void {
    const value = (event.target as HTMLInputElement).value;
    this.inputValue = value; 
    this.searchChange.emit(value);
  }
}
