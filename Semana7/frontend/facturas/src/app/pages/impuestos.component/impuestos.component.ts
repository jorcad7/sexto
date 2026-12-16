import { ChangeDetectorRef, Component, inject, OnInit } from '@angular/core';
import { IImpuestos } from '../../interfaces/impuestos.interface';
import { ImpuestosServices } from '../../services/impuestos.services';
import { RouterLink, RouterOutlet } from '@angular/router';

@Component({
  imports: [RouterLink, RouterOutlet],
  selector: 'app-impuestos.component',
  styleUrl: './impuestos.component.css',
  templateUrl: './impuestos.component.html',
})
export class ImpuestosComponent implements OnInit {
  ListaImpuestos:IImpuestos[] = []

  private _impuestosServicio = inject(ImpuestosServices)
  private cdr = inject(ChangeDetectorRef)

  ngOnInit(): void {
    this._impuestosServicio.todos().subscribe(
      {
        next: impuestos =>{
          this.ListaImpuestos = impuestos
          this.cdr.detectChanges()
        },
        error: error =>{
          alert('Ocurrio un error al cargar los impuestos')
        }
      }
    )
  }


}
