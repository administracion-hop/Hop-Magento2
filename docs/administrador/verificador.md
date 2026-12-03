# Verificador de configuración y conexión con Hop

Parte de la [Guía del administrador](indice.md).

El módulo revisa por su cuenta su configuración y la conexión con Hop, y avisa en el panel de
administración qué falla, en qué vista de tienda y cómo resolverlo. Así un problema se ve antes
de que dejen de entrar ventas por Hop o de que los pedidos queden sin despachar.

---

## 1. Cómo se ve el aviso

Si hay al menos un problema, arriba de todas las pantallas del panel aparece una franja con la
cantidad de errores y de advertencias, y el link **Ver qué falla y cómo resolverlo**.

| Color | Qué significa |
|---|---|
| **Rojo** | Hay al menos un **error**: algo que hoy hace que Hop no aparezca en el checkout, que los pedidos no se despachen o que se despachen con datos equivocados. |
| **Amarillo** | Solo hay **advertencias**: algo para revisar, que puede estar bien según el caso. |

Ninguna de las dos bloquea nada: el panel, el checkout y los despachos siguen funcionando. Si no
hay problemas, no aparece ninguna franja.

La franja la ven solo los usuarios con permiso para la configuración de envíos de Magento
(*Tiendas → Configuración → Ventas → Métodos de envío*), que son quienes pueden corregir los
problemas.

El link lleva al detalle, que también está en **Envíos Hop → Verificador**. Es una tabla que
indica, para cada problema:

- si es un error o una advertencia,
- qué falla,
- en qué vista de tienda (si son varias, van juntas),
- desde cuándo,
- cómo resolverlo.

---

## 2. Qué se revisa

| # | Revisión | Cuándo es un problema | Tipo |
|---|---|---|---|
| 1a | Credenciales | Hop rechaza el inicio de sesión. | Error |
| 1b | Vendedor | Hop informa que el vendedor no está activo, o no lo encuentra. | Error |
| 1c | Conexión | Hop no responde. | Advertencia: *«No se pudo verificar la conexión con Hop»* |
| 2 | Datos para despachar | Falta el código de vendedor, el código de almacenamiento, el tipo de envío o los días de preparación (0 es válido). | Error |
| 3 | Documento del comprador | Si se usa el *taxvat*: el campo no se muestra en la tienda. Si se usa un atributo propio: está vacío o no existe en los pedidos. | Error |
| 4 | Modo de Hop y tienda de demostración | La tienda no está marcada como demostración y Hop está en modo de prueba, o está marcada como demostración y Hop está en modo productivo. | Advertencia |
| 5 | Cotización de prueba | Hop no cotiza desde el código postal de origen hasta un punto cercano. | Error. Si no hay puntos cerca del origen: advertencia *«No se pudo probar la cotización»* |
| 6 | Tarea programada | La tarea de despacho de Hop no termina bien hace más de una hora, o nunca terminó. | Error |
| 7 | Avisos de estado | Están activados y no hay ninguna integración activa con el permiso de Hop. | Error |
| 8 | Unidad de peso | La tienda usa libras. | Error |
| 9 | Medidas | No hay tamaño de categoría y hay productos simples habilitados sin alto, ancho o largo. | Advertencia, con la cantidad de productos |

Solo se revisan las vistas de tienda con Hop **habilitado**. Cuando se vuelve a habilitar Hop en
una vista, sus problemas aparecen enseguida, porque guardar la configuración dispara la
revisión.

En las vistas de tienda que venden a Perú no se hace la cotización de prueba (revisión 5).

---

## 3. Cuándo se actualiza

Un problema corregido desaparece solo, sin que nadie tenga que marcarlo.

| Revisiones | Cuándo se actualizan |
|---|---|
| 2, 3, 4 y 8 (solo leen la configuración) | Al recargar la pantalla. |
| 6 y 7 | Al recargar la pantalla, con hasta 5 minutos de demora. |
| 1, 5 y 9 (consultan a Hop o al catálogo) | Al guardar *Configuración de webservices HOP* (aunque no cambie nada), al guardar *Métodos de envío* si cambió algo de Hop, y cada 6 horas. |

Las credenciales (1a) también se actualizan con el uso normal de Hop: si Hop rechaza las
credenciales en el checkout, en un despacho o en la actualización de puntos, el aviso aparece en
la siguiente pantalla del panel; y si después una llamada a Hop funciona, desaparece solo.

---

## 4. Cómo resolver cada problema

| Problema | Qué hacer |
|---|---|
| **Credenciales** | Revisa Client ID, Secret key, Email y Password en *Tiendas → Configuración → Ventas → Configuración de envío → Configuración de webservices HOP*, y que **Modo Productivo** corresponda a esas credenciales: las de prueba solo funcionan con **Modo Productivo** en **No**. |
| **Vendedor** | Pídele a soporte de Hop que active el vendedor, o revisa que el **Seller Code** sea el que te dio Hop. Mientras el vendedor no esté activo, Hop no aparece en el checkout. |
| **Conexión** | Puede ser una caída momentánea de Hop o un problema de red del servidor. Si sigue en la revisión siguiente, pídele al equipo técnico de la tienda que revise que el servidor pueda conectarse a `api.hopenvios.com.ar`. |
| **Datos para despachar** | Completa **Seller Code**, **Storage Code**, **Tipo de Envío** y **Días de preparación** en *Configuración de webservices HOP*. |
| **Documento del comprador** | Ver [Número de documento del comprador](configuracion.md#21-número-de-documento-del-comprador). Con *taxvat*, activa *Tiendas → Configuración → Clientes → Configuración de clientes → Opciones de creación de cuenta → Mostrar número de IVA en el frente de tienda*. |
| **Modo de Hop y tienda de demostración** | Si la tienda vende de verdad, pasa Hop a modo productivo con las credenciales productivas. Si es de prueba, márcala como tienda de demostración (*Contenido → Diseño → Configuración → HTML Head → Mostrar aviso de demo*) o pasa Hop a modo de prueba. |
| **Cotización de prueba** | Revisa el código postal de origen, el Seller Code, el tamaño de categoría y el país predeterminado de la tienda (*Tiendas → Configuración → General → Opciones de país*; un Magento recién instalado trae Estados Unidos). Si todo está bien, consulta a soporte de Hop con el mensaje del detalle. |
| **Tarea programada** | Pídele al equipo técnico de la tienda que revise que las tareas programadas de Magento (cron) corran cada minuto. Sin ellas, los pedidos no se despachan solos. |
| **Avisos de estado** | Crea o activa una integración con el permiso *Hop Envios → Webhook Notifications* (ver [Avisos de estado de Hop](configuracion.md#3-avisos-de-estado-de-hop)), o desactiva los avisos si no los usas. |
| **Unidad de peso** | Cambia la unidad de peso a kilogramos (*Tiendas → Configuración → General → Opciones de configuración regional*) y revisa el peso de los productos: Hop toma el peso como kilogramos, sin convertir. |
| **Medidas** | Elige un **Tamaño de categoría** o completa el alto, el ancho y el largo de los productos (ver [Atributos de medidas](configuracion.md#24-atributos-de-medidas-alto-ancho-y-largo)). |

---

## 5. Pedidos que fallaron por credenciales

Cuando Hop rechaza las credenciales al despachar, el bloque **Información Hop Envíos** del
pedido muestra *«Error al despachar: Hop rechazó las credenciales»* y qué revisar.

Esos pedidos **se reintentan solos** cuando las credenciales vuelven a funcionar (con la
primera llamada a Hop que funcione, o con la revisión al guardar la configuración), en el minuto
siguiente. Cada pedido reintentado queda con un comentario en su historial, *«Reintentado
automáticamente al recuperarse las credenciales de Hop»*, con el resultado.

No se reintentan:

- los pedidos cancelados, cerrados o retenidos,
- los de hace más de 30 días,
- los que ya se despacharon mientras tanto (por ejemplo, con **Enviar a HOP**),
- los que fallaron por otro motivo.

Los pedidos en estado completo sí se reintentan, porque Magento pasa a completo un pedido
facturado en cuanto se crea su envío, justo antes del despacho a Hop.

La excepción son los pedidos que fallaron por credenciales **antes de actualizar el módulo**:
de esos no se reintentan los que están en estado completo, porque un pedido de hace semanas
pudo haberse resuelto por fuera de Hop (con otro transportista o con retiro en el local) sin
cancelarse en Magento, y reintentarlo crearía un envío real en Hop. Si alguno igual tiene que
salir por Hop, usa **Enviar a HOP**.

Si el envío ya se había creado a mano en el panel de Hop, Hop avisa que la referencia del
pedido ya está en uso y no se crea otro. En un pedido de un solo bulto, el módulo intenta
reconocer ese envío y asociarlo al pedido. Si no puede, o si el pedido tiene varios bultos, el
pedido queda con el motivo *«Ya existe un envío en Hop con esta referencia»* y sin el botón
**Enviar a HOP**: búscalo en el panel de Hop. Si Hop no responde al buscar ese envío, se vuelve
a intentar más tarde.

Mientras las credenciales estén rechazadas, Hop no aparece en el checkout. Apenas vuelven a
funcionar, aparece en la primera cotización, sin tener que guardar nada en Magento.
