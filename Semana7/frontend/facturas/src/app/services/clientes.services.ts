import { HttpClient, HttpErrorResponse, HttpResponse } from '@angular/common/http';
import { inject, Service } from '@angular/core';
import { firstValueFrom, Observable } from 'rxjs';
import { ICliente } from '../interfaces/clientes.interface';

@Service()
export class ClientesServices {

    private ruta = 'http://localhost/sexto/semana7/backend/apiclientes.php'

    private _http = inject(HttpClient)


    async todos():Promise<ICliente[]>{
        try{
            return await firstValueFrom(this._http.get<ICliente[]>(this.ruta))
        }catch (error){
            throw this.procesarError(error)
        }
    }


    private procesarError(error: unknown): Error {
        if (error instanceof HttpErrorResponse) {
        if (error.status === 0) {
            return new Error('No se pudo conectar con el servidor');
        }
        const mensaje = error.error?.error ?? `Error ${error.status}`;
        const detalles: string[] = error.error?.detalles ?? [];
        return new Error(detalles.length ? `${mensaje}: ${detalles.join(', ')}` : mensaje);
    }
    return new Error('Error inesperado');
  }
}
