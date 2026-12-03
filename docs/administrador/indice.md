# Guía del administrador de Hop Envíos

Esta guía es para quien opera la tienda desde el panel de administración de Magento:
configura el método de envío Hop, despacha los pedidos, descarga las etiquetas y resuelve los
problemas del día a día. No hace falta conocimiento técnico para seguirla.

La instalación del módulo está en la [guía de instalación](../instalacion.md). Lo que ve el
comprador en la tienda está en la [guía del comprador](../comprador.md).

---

## Qué hace el módulo

| Área | Qué hace |
|---|---|
| **Precios** | Envío gratis a partir de un importe, ajuste de la tarifa por porcentaje, suma o resta de un monto fijo y peso máximo por pedido. |
| **Medidas** | Usa los atributos de alto, ancho y largo del módulo o los de la tienda, y un tamaño de respaldo cuando faltan medidas. |
| **Checkout** | Cotiza el envío en el momento, muestra los puntos de retiro en un mapa y en un listado, y sugiere el punto que el comprador usó en su compra anterior. |
| **Pedidos** | Guarda el punto Hop en el pedido, permite cambiarlo antes de despachar (desde el panel o, si el comprador tiene cuenta, desde «Mis pedidos»), despacha a mano o en automático y muestra el seguimiento en la web de Hop. |
| **Envíos en varios bultos** | Despacha un pedido en varias cajas, cada una con su número de seguimiento y su etiqueta. |
| **Etiquetas** | En formato JPEG (se descarga como PDF) o ZPL, en tres tamaños, con descarga individual o de muchos pedidos a la vez. |
| **Estados** | Hop avisa a Magento las novedades del envío y el pedido cambia de estado solo. |
| **Verificador** | Avisa en el panel qué falla en la configuración o en la conexión con Hop, y cómo resolverlo. |

---

## Temas de esta guía

| Tema | Qué encuentras |
|---|---|
| [Configuración](configuracion.md) | El método de envío y sus precios, el documento del comprador, el despacho automático, las medidas, las etiquetas, los avisos de estado de Hop y los permisos de los usuarios del panel. |
| [Pedidos y despacho](pedidos-y-despacho.md) | Qué se ve en un pedido, cómo cambiar el punto de retiro, las cuatro formas de despachar, los envíos en varios bultos, las etiquetas, el seguimiento, el trabajo con muchos pedidos desde la grilla y qué hacer cuando un despacho falla. |
| [Verificador de configuración y conexión](verificador.md) | El aviso del panel que dice qué falla en la configuración de Hop y cómo resolverlo. |
| [Tiendas que venden a Perú](peru.md) | La configuración del Ubigeo. Solo hace falta si la tienda envía a Perú. |
| [Problemas frecuentes](problemas-frecuentes.md) | Síntomas habituales y qué revisar en cada caso. |

---

## A quién pedir ayuda

- **El equipo técnico de la tienda** (quien instaló y mantiene Magento): problemas del
  servidor, las tareas programadas de Magento (cron), la instalación o la actualización del
  módulo, los registros del módulo y los ajustes que requieren conocimientos técnicos.
- **Soporte de Hop**: las credenciales, la activación del vendedor, la cobertura de puntos
  de retiro y todo lo que tenga que ver con un envío que ya existe en Hop (cancelaciones,
  bultos rechazados o envíos duplicados).

Cuando reportes un problema con un pedido, junta estos datos:

- El número de pedido y el número de los envíos involucrados.
- Por qué camino se despachó: el botón **Enviar**, el botón **Enviar a HOP**, la acción
  **Despachar a Hop** de la grilla o el despacho automático.
- Cuántos bultos esperabas y cuántos aparecieron.
- Los números de seguimiento que ves, si hay.
- La hora aproximada del despacho.
- El mensaje de error completo, si apareció alguno en pantalla o en el bloque
  **Información Hop Envíos** del pedido.
