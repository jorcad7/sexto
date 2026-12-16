import { Routes } from '@angular/router';
import { Inicio } from './pages/inicio/inicio';
import { Clientes } from './pages/clientes/clientes';
import { Productos } from './pages/productos/productos';
import { Facturas } from './pages/facturas/facturas';
import { ImpuestosComponent } from './pages/impuestos.component/impuestos.component';
import { NuevoImpuesto } from './pages/impuestos.component/nuevo-impuesto/nuevo-impuesto';

export const routes: Routes = [
    {
        path:'',
        component:Inicio,
        pathMatch:'full'
    },
    {
        path:'inicio',
        component:Inicio
    },
    {
        path:'clientes',
        component:Clientes
    },
    {
        path:'productos',
        component:Productos
    },
    {
        path:'facturas',
        component:Facturas
    },
    {
        path: 'impuestos',
        component:ImpuestosComponent,
        children:[
            {
                path:'nuevo-impuestos',
                component:NuevoImpuesto
            }
        ]
    }
];
