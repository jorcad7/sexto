import { HttpClient } from '@angular/common/http';
import { inject, Service } from '@angular/core';
import { Observable } from 'rxjs';
import { Empresa } from '../interfaces/empresa';
import { FacturaResumen } from '../interfaces/factura-resumen';
import { FacturaCompleta } from '../interfaces/factura-completa';


@Service()
export class Facturas {
  ruta = 'http://localhost/sexto/semana7/backend/api.php';

  private readonly http = inject(HttpClient);

  listarEmpresas(): Observable<Empresa[]> {
    return this.http.get<Empresa[]>(this.ruta + '?accion=listarEmpresas');
  }

  listarFacturas(): Observable<FacturaResumen[]> {
    return this.http.get<FacturaResumen[]>(this.ruta + '?accion=listarFacturas');
  }

  obtenerFactura(id: number): Observable<FacturaCompleta> {
    return this.http.get<FacturaCompleta>(this.ruta + '?accion=obtenerFactura&id=' + id);
  }
}
