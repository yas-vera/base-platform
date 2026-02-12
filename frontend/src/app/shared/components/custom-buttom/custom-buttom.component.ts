import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { MatIconModule } from '@angular/material/icon';


@Component({
  selector: 'app-custom-buttom',
  standalone: true,
  imports: [CommonModule,MatIconModule],
  templateUrl: './custom-buttom.component.html',
  styleUrls: ['./custom-buttom.component.scss']
})

export class CustomButtomComponent {
 
}