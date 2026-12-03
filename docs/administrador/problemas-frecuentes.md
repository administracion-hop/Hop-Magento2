# Problemas frecuentes

Parte de la [Guía del administrador](indice.md).

**Antes que nada, mira el aviso del verificador.** Si la configuración de Hop o la conexión
tienen un problema, arriba de todas las pantallas del panel aparece una franja roja (errores) o
amarilla (advertencias) con el link al detalle, que dice qué falla, en qué vista de tienda y
cómo resolverlo. También está en **Envíos Hop → Verificador**. Ver la
[guía del verificador](verificador.md).

---

## En el checkout

| Qué pasa | Qué revisar |
|---|---|
| Hop no aparece en el checkout | Que el método esté **Habilitado**, que las credenciales correspondan al modo elegido (productivo o de prueba) y que haya puntos de retiro para ese código postal. Pon *Mostrar mensaje de método no disponible en el checkout* en **Sí** para ver el motivo (ver [Qué pasa cuando Hop no puede cotizar](configuracion.md#14-qué-pasa-cuando-hop-no-puede-cotizar)). |
| El comprador ve *«Su pedido supera el peso máximo permitido por Hop…»* | El **Peso máximo habilitado** (en kilogramos) y el peso cargado en los productos (ver [Peso máximo](configuracion.md#13-peso-máximo)). |
| Hop cotiza un precio inesperado | Las medidas de los productos y el **Tamaño de categoría**. El alto se suma entre los productos y todo se multiplica por la cantidad (ver [Tamaño de categoría](configuracion.md#23-tamaño-de-categoría)). También el porcentaje y el monto fijo del método (ver [Precio del envío](configuracion.md#12-precio-del-envío)). |
| El mapa del checkout no carga | La **Api Key Google Maps** en *Configuración de webservices HOP*. |
| Hop no tiene el documento del comprador | La opción de número de documento (ver [Número de documento del comprador](configuracion.md#21-número-de-documento-del-comprador)). |
| Hop no cotiza para Perú | La configuración del Ubigeo (ver [Tiendas que venden a Perú](peru.md#8-resumen-y-diagnóstico)). |

## En los pedidos

| Qué pasa | Qué revisar |
|---|---|
| No aparece **Enviar a HOP** | El pedido no usa Hop, no tiene punto de retiro o ya fue despachado (ver [El botón «Enviar a HOP» no aparece](pedidos-y-despacho.md#el-botón-enviar-a-hop-no-aparece)). |
| El pedido no se despachó solo | Que su estado esté en **Estados para generación etiqueta** y que las tareas programadas de Magento estén corriendo (el verificador avisa si no corren). |
| Un envío parcial no tiene número de seguimiento | Es lo esperado hasta que se crea el último envío del pedido (ver [La regla de los bultos](pedidos-y-despacho.md#31-la-regla-de-los-bultos)). |
| La etiqueta no se descarga apenas despachado | Hop tarda hasta un minuto en publicarla. Espera y recarga (ver [El minuto de espera](pedidos-y-despacho.md#52-el-minuto-de-espera)). |
| El pedido dice *«Error al despachar: Hop rechazó las credenciales»* | Las credenciales de Hop. Cuando vuelvan a funcionar, el pedido se reintenta solo (ver [Pedidos que fallaron por credenciales](verificador.md#5-pedidos-que-fallaron-por-credenciales)). |
| El pedido dice *«Ya existe un envío en Hop con esta referencia»* | El envío ya está creado en Hop: búscalo en el panel de Hop. No se puede reintentar desde Magento. |
| El pedido figura **Parcial** | Hop rechazó uno o más bultos. Resuélvelos con soporte de Hop (ver [Cuando algo sale mal](pedidos-y-despacho.md#8-cuando-algo-sale-mal)). |
| Un pedido antiguo pasó a **Error al despachar** después de actualizar el módulo | Ver [Pedidos despachados con versiones anteriores del módulo](pedidos-y-despacho.md#9-pedidos-despachados-con-versiones-anteriores-del-módulo). |
| El pedido no cambia de estado con los avisos de Hop | Que esté activado el **Manejo de estado de las ventas** y que Hop tenga las claves de la integración (ver [Avisos de estado de Hop](configuracion.md#3-avisos-de-estado-de-hop)). |
| Un usuario no ve las acciones de Hop en la grilla, o recibe *«No está autorizado a acceder a este recurso»* | Los permisos de su rol (ver [Permisos de los usuarios del panel](configuracion.md#4-permisos-de-los-usuarios-del-panel)). |
| Un comprador no puede cambiar el punto desde «Mis pedidos» | El pedido ya se despachó, está cancelado o cerrado, o se compró sin cuenta. Puedes cambiarlo desde el panel si todavía no se despachó (ver [Cambiar el punto de retiro](pedidos-y-despacho.md#2-cambiar-el-punto-de-retiro)). |
