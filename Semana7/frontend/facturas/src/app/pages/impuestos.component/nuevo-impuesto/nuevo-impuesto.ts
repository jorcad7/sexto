import { Component, inject } from '@angular/core';
import { FormBuilder, FormGroup, Validators, ɵInternalFormsSharedModule, ReactiveFormsModule } from '@angular/forms';
import { ImpuestosServices } from '../../../services/impuestos.services';
import { Router } from '@angular/router';

@Component({
  imports: [ReactiveFormsModule],
  selector: 'app-nuevo-impuesto',
  styleUrl: './nuevo-impuesto.css',
  templateUrl: './nuevo-impuesto.html',
})
export class NuevoImpuesto {
  frmImpuesto: FormGroup

  private fb = inject(FormBuilder)
  private impuestoServicio = inject(ImpuestosServices)
  private rutas = inject(Router)
  constructor(){
    this.frmImpuesto = this.fb.group({
        codigo_sri:['',[Validators.required, Validators.pattern('^[0-9]+$')]],
        codigo_porcentaje:['', [Validators.required, Validators.pattern('^[0-9]+$')]],
        descripcion:['', Validators.required],
        porcentaje: [null, [Validators.required, Validators.min(0)]]
    })
  }

  grabar(){
    if(this.frmImpuesto.invalid){
      this.frmImpuesto.markAllAsTouched()
      alert('Complete las cajas de texto')
      return
    }
    this.impuestoServicio.insertar(this.frmImpuesto.value).subscribe(
      {
        next:respuesta =>{
          console.log(respuesta)
          this.frmImpuesto.reset()
          this.rutas.navigate(['/impuestos'])
        }
      }
    )
  }

}
