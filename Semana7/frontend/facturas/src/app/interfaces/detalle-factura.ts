export interface DetalleFactura {
  id_detalle: number;
  id_factura: number;
  id_producto: number;
  descripcion: string;
  cantidad: string;
  precio_unitario: string;
  descuento: string;
  porcentaje_iva: string;
  subtotal: string;
  valor_iva: string;
  total: string;
}