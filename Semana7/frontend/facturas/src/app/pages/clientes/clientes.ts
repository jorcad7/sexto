import { Component, inject, OnInit } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';
import { ClientesServices } from '../../services/clientes.services';
import { ICliente } from '../../interfaces/clientes.interface';

@Component({
  imports: [ReactiveFormsModule],
  selector: 'app-clientes',
  styleUrl: './clientes.css',
  templateUrl: './clientes.html',
})
export class Clientes implements OnInit{
  private fb = inject(FormBuilder);
  private clienteService = inject(ClientesServices);

  clientes: ICliente[] = [];
  idEditando: number | null = null;
  mensaje = '';
  error = '';
  cargando = false;

  tipos = [
    { codigo: '04', nombre: 'RUC' },
    { codigo: '05', nombre: 'Cédula' },
    { codigo: '06', nombre: 'Pasaporte' },
    { codigo: '07', nombre: 'Consumidor final' },
    { codigo: '08', nombre: 'Identificación del exterior' },
  ];

  formulario = this.fb.nonNullable.group({
    tipo_identificacion: ['05', Validators.required],
    identificacion: ['', [Validators.required, Validators.pattern(/^\d{10}$/)]],
    razon_social: ['', [Validators.required, Validators.maxLength(150)]],
    direccion: ['', Validators.maxLength(200)],
    telefono: ['', Validators.pattern(/^\d{7,10}$/)],
    correo: ['', Validators.email],
  });

  async ngOnInit() {
    // Cambia la validacion de la identificacion segun el tipo elegido
    this.formulario.controls.tipo_identificacion.valueChanges.subscribe((tipo) =>
      this.ajustarValidacionIdentificacion(tipo)
    );
    await this.cargar();
  }

  get f() {
    return this.formulario.controls;
  }

  async cargar() {
    try {
      this.clientes = await this.clienteService.todos();
    } catch (e: any) {
      this.error = e.message;
    }
  }

  async guardar() {
    if (this.formulario.invalid) {
      this.formulario.markAllAsTouched();
      return;
    }

    this.cargando = true;
    this.limpiarMensajes();

    try {
      const datos = this.formulario.getRawValue();

      if (this.idEditando === null) {
        //await this.clienteService.crear(datos);
        this.mensaje = 'Cliente creado correctamente';
      } else {
        //await this.clienteService.actualizar(this.idEditando, datos);
        this.mensaje = 'Cliente actualizado correctamente';
      }

      this.cancelar();
      await this.cargar();
    } catch (e: any) {
      this.error = e.message;
    } finally {
      this.cargando = false;
    }
  }

  editar(cliente: ICliente) {
    this.limpiarMensajes();
    //this.idEditando = cliente.id_cliente;
    this.formulario.setValue({
      tipo_identificacion: cliente.tipo_identificacion,
      identificacion: cliente.identificacion,
      razon_social: cliente.razon_social,
      direccion: cliente.direccion ?? '',
      telefono: cliente.telefono ?? '',
      correo: cliente.correo ?? '',
    });
  }

  async eliminar(cliente: ICliente) {
    if (!confirm(`¿Eliminar a ${cliente.razon_social}?`)) return;

    this.limpiarMensajes();
    try {
     // await this.clienteService.eliminar(cliente.id_cliente);
      this.mensaje = 'Cliente eliminado correctamente';
      await this.cargar();
    } catch (e: any) {
      this.error = e.message;
    }
  }

  cancelar() {
    this.idEditando = null;
    this.formulario.reset(); // vuelve a los valores iniciales (tipo 05)
  }

  nombreTipo(codigo: string) {
    return this.tipos.find((t) => t.codigo === codigo)?.nombre ?? codigo;
  }

  private ajustarValidacionIdentificacion(tipo: string) {
    const control = this.f.identificacion;
    const patrones: Record<string, RegExp> = {
      '04': /^\d{13}$/,
      '05': /^\d{10}$/,
      '06': /^[A-Za-z0-9]{3,20}$/,
      '07': /^9{13}$/,
      '08': /^[A-Za-z0-9]{3,20}$/,
    };

    control.setValidators([Validators.required, Validators.pattern(patrones[tipo])]);

    if (tipo === '07') {
      control.setValue('9999999999999');
      this.f.razon_social.setValue('CONSUMIDOR FINAL');
    }

    control.updateValueAndValidity();
  }

  private limpiarMensajes() {
    this.mensaje = '';
    this.error = '';
  }
}
