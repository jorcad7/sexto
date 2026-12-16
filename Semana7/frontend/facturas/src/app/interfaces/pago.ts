export interface Pago {
  id_pago: number;
  id_factura: number;
  codigo_forma_pago: string;
  valor: string;
  plazo: number;
  unidad_tiempo: string;
  forma_pago: string;
}