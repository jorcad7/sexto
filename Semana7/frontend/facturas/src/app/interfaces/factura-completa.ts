import { DetalleFactura } from "./detalle-factura";
import { Pago } from "./pago";

export interface FacturaCompleta {
  id_factura: number;
  id_empresa: number;
  id_cliente: number;
  establecimiento: string;
  punto_emision: string;
  secuencial: string;
  numero_factura: string;
  fecha_emision: string;
  codigo_documento: string;
  clave_acceso: string | null;
  numero_autorizacion: string | null;
  fecha_autorizacion: string | null;
  subtotal_0: string;
  subtotal_gravado: string;
  subtotal: string;
  descuento: string;
  iva: string;
  propina: string;
  total: string;
  moneda: string;
  estado: string;
  // Cliente
  cliente: string;
  identificacion: string;
  direccion_cliente: string;
  telefono_cliente: string;
  correo_cliente: string;
  // Empresa
  ruc: string;
  empresa: string;
  nombre_comercial: string;
  direccion_matriz: string;
  // Relaciones
  detalles: DetalleFactura[];
  pagos: Pago[];
}