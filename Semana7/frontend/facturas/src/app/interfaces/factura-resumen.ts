export interface FacturaResumen {
  id_factura: number;
  numero_factura: string;
  fecha_emision: string;
  identificacion: string;
  cliente: string;
  subtotal: string;
  descuento: string;
  iva: string;
  total: string;
  estado: string;
}