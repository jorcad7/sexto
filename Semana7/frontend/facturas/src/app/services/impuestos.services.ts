import { HttpClient } from '@angular/common/http';
import { inject, Service } from '@angular/core';
import { Observable } from 'rxjs';
import { IImpuestos } from '../interfaces/impuestos.interface';

@Service()
export class ImpuestosServices {
    private ruta = 'http://localhost/sexto/semana7/backend/apiimpuestos.php';

    private http = inject(HttpClient)

    todos():Observable<IImpuestos[]>{
        return this.http.get<IImpuestos[]>(this.ruta)
    }

    insertar(imp:IImpuestos):Observable<any>{
        return this.http.post<any>(this.ruta, imp )
    }
    
}
