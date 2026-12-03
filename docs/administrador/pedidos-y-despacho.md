# Pedidos y despacho con Hop

Parte de la [Guía del administrador](indice.md). Explica qué se ve en un pedido con envío Hop,
cómo cambiar el punto de retiro, todas las formas de despachar un pedido a Hop (también en
varios bultos), cómo se manejan las etiquetas y el seguimiento, cómo trabajar muchos pedidos a
la vez y qué hacer cuando un despacho falla.

---

## 1. Qué ves en el pedido

En la ficha del pedido (**Ventas → Pedidos**, abrir un pedido), el bloque **Información Hop
Envíos** muestra el punto de retiro actual, el que eligió el comprador en el checkout, la
descripción original del envío y, si un despacho falló, el motivo y qué hacer.

En la barra superior aparecen botones distintos según el momento:

| Momento | Botones |
|---|---|
| Antes de despachar | **Cambiar punto Hop**, y **Enviar a HOP** si el pedido tiene punto de retiro. |
| Despachado en un solo bulto | **Descargar etiqueta HOP** y **Estado HOP**. |
| Despachado en dos o más bultos | **Etiquetas HOP**, que abre un listado con la etiqueta y el estado de cada bulto. |

**Estado HOP** abre el seguimiento del envío en la web de Hop.

![Pedido despachado con el botón Estado HOP](../img/guia-usuario/pedido-estado-hop.png)

---

## 2. Cambiar el punto de retiro

Mientras el pedido **no fue despachado**, el punto de retiro se puede cambiar de dos maneras.

### 2.1 Desde el panel

Usa el botón **Cambiar punto Hop** del pedido: se abre una ventana con los puntos disponibles
para elegir otro. Sirve para corregir un error o atender un pedido del comprador.

![Cambiar punto Hop](../img/guia-usuario/cambiar-punto-hop.png)

### 2.2 Desde «Mis pedidos», por el comprador

Un comprador con cuenta en la tienda puede cambiar el punto por su cuenta desde **Mi cuenta →
Mis pedidos**, con el mismo mapa del checkout. El cambio se acepta solo si el nuevo punto tiene
el mismo costo de envío que pagó (antes de descuentos), o cualquier punto si el envío le salió
gratis. El total del pedido no cambia.

Cada cambio del comprador deja un comentario en el historial del pedido, que el comprador no
ve: *«Punto Hop cambiado por el comprador desde Mis pedidos. Anterior: … Nuevo: …»*. El cambio
no envía ningún correo.

Lo que ve el comprador y los mensajes que puede recibir están en la
[guía del comprador](../comprador.md#4-cambiar-el-punto-de-retiro-después-de-comprar).

### 2.3 Cuándo deja de poder cambiarse

- Una vez que el pedido se despachó, por cualquiera de las formas de la sección 3, el punto ya
  no se puede cambiar desde Magento, ni desde el panel ni desde «Mis pedidos».
- El comprador tampoco puede cambiarlo si el pedido está cancelado o cerrado, si ya tiene un
  envío creado en Magento o si el despacho automático ya empezó.
- El cambio se aplica a lo que se le manda a Hop al despachar.

> **Recomendación:** si un comprador pide cambiar el punto, hazlo antes de que el pedido pase
> a un estado de despacho automático.

---

## 3. Despachar un pedido a Hop

### 3.1 La regla de los bultos

> **Cada envío que creas en Magento se convierte en un bulto del pedido en Hop.**

Un pedido con un solo envío viaja como **un bulto**. Un pedido que divides en tres envíos
viaja como **tres bultos**, cada uno con su propio número de seguimiento y su propia
etiqueta, todos hacia el mismo punto de retiro.

Hop recibe la lista de bultos **una sola vez**, en el momento en que el pedido se despacha. No
se puede agregar un bulto a un pedido que ya fue despachado. De ahí salen dos consecuencias:

1. **El aviso a Hop sale con el último envío.** Mientras queden artículos sin enviar, los
   envíos parciales que ya creaste **no tienen número de seguimiento**. Es lo esperado: Hop
   todavía no recibió el pedido.
2. **Si vas a dividir el pedido, decide la división antes de despachar.** Un envío que crees
   después queda sin seguimiento y sin etiqueta de Hop, y no se puede recuperar desde el panel.

### 3.2 Las cuatro formas de despachar

Las cuatro conviven en la misma tienda. La diferencia está en **quién dispara el despacho** y en
**cuántos bultos** termina teniendo el pedido.

| # | Forma | Quién la dispara | Bultos | ¿Crea un envío en Magento? |
|---|---|---|---|---|
| 1 | Botón **Enviar** con todos los artículos | Tú, a mano | 1 | Sí, uno. |
| 2 | Botón **Enviar** varias veces, con artículos parciales | Tú, a mano | **Varios** | Sí, uno por bulto. |
| 3 | Botón **Enviar a HOP** (o la acción **Despachar a Hop** de la grilla) | Tú, a mano | 1 | **No.** |
| 4 | Despacho automático al cambiar el estado del pedido | El módulo | 1 | Sí, uno. |

**Solo la forma 2 genera varios bultos.** Las otras tres siempre producen un único bulto.

#### Forma 1: un envío con todo

Es la más común.

1. En **Ventas → Pedidos**, abre el pedido.
2. Haz clic en **Enviar** (*Ship*), arriba a la derecha.
3. Deja todos los artículos con su cantidad completa y confirma con **Enviar**.

Al guardarse el envío, el módulo despacha el pedido a Hop, guarda el número de seguimiento en
el envío y empieza a generar la etiqueta.

#### Forma 2: varios envíos parciales (varios bultos)

Sirve cuando el pedido sale en varias cajas o en varias tandas.

1. Abre el pedido y haz clic en **Enviar**.
2. **Baja las cantidades** para enviar solo una parte (por ejemplo, un artículo en 1 y el otro
   en 0). Confirma.
3. Repite el paso anterior tantas veces como bultos necesites.
4. En el **último** envío, deja los artículos restantes con su cantidad completa.

Qué vas viendo en el camino:

- Mientras queden artículos pendientes, el botón **Enviar** sigue visible y los envíos creados
  **no muestran número de seguimiento**.
- Al confirmar el último envío, el botón **Enviar** desaparece y, en ese mismo momento,
  **todos** los envíos del pedido reciben su número de seguimiento, uno distinto por bulto.
- Alrededor de un minuto después, cada envío tiene su etiqueta lista.

#### Forma 3: botón «Enviar a HOP»

Aparece en la barra superior del pedido cuando el pedido usa el método Hop, tiene un **punto
de retiro** y todavía no fue despachado. Despacha el pedido a Hop **sin crear ningún envío en
Magento**: la pestaña *Envíos* del pedido queda vacía.

Sirve para generar la etiqueta de Hop sin tocar el inventario ni enviarle al comprador el
correo de envío de Magento. Es también la forma de reintentar un despacho que falló.

Después de usarlo:

- El mensaje en pantalla dice cómo terminó: *«Orden enviada a Hop correctamente»* o *«Error al
  enviar la orden a Hop: …»* con el motivo, que también queda en el bloque **Información Hop
  Envíos** del pedido. Si el intento falla sin un motivo nuevo, el mensaje es *«Error al enviar
  la orden a Hop»*, junto con el aviso que haya dado Hop.
- Si salió bien, el botón **Enviar a HOP** desaparece y en su lugar aparecen **Descargar
  etiqueta HOP** y **Estado HOP**.

Un pedido que en la columna **Despacho Hop** figura como **Parcial** o **Ya existe en Hop** no
se vuelve a mandar, porque el envío ya existe en Hop. En ese caso el botón no aparece; si se
usa desde una página del pedido que estaba abierta desde antes, el módulo no llama a Hop y el
mensaje muestra el motivo guardado en el pedido.

> **Importante:** esta forma produce siempre **un solo bulto**. Si el pedido ya se despachó
> así, ya no se puede dividir en varios bultos.

#### Forma 4: automático al cambiar el estado del pedido

Si en la configuración hay estados elegidos en **Estados para generación etiqueta** (ver
[Despacho automático por estado](configuracion.md#22-despacho-automático-por-estado)), cada
vez que un pedido Hop entra en uno de esos estados queda pendiente de despacho. A partir de
ahí:

1. En el minuto siguiente, el módulo le crea el envío de Magento con **todos** los artículos
   en un único envío.
2. Al guardarse ese envío, el módulo despacha el pedido a Hop. El resultado es el mismo que la
   forma 1, sin que tengas que hacer nada: un pedido, un envío, **un bulto**.

Si el pedido **ya tiene al menos un envío creado**, el despacho automático no interviene. En
cuanto confirmas tu primer envío parcial, el despacho automático se aparta y te deja terminar
la división a mano.

> **Atención si despachas en varios bultos.** Ese resguardo protege el pedido *después* de
> que creaste el primer envío, no antes. Si un pedido llega a un estado de despacho automático
> y lo dejas sin tocar, en el minuto siguiente se le arma un envío único y queda con un solo
> bulto, sin vuelta atrás. **Si vas a dividirlo, crea el primer envío parcial apenas el pedido
> llega a ese estado.**

---

## 4. Los datos de cada bulto

### 4.1 En el envío

En el pedido, abre la pestaña **Envíos** y luego un envío:

- **Información de seguimiento**: el número de seguimiento de ese bulto. Debe haber **una sola
  fila**.
- Botón de etiqueta:
  - **Crear etiqueta de envío**: la etiqueta todavía no está lista (ver
    [El minuto de espera](#52-el-minuto-de-espera)).
  - **Imprimir etiqueta de envío**: la etiqueta ya está guardada y se descarga en PDF.

### 4.2 En la barra superior del pedido

Con dos o más bultos, el botón **Etiquetas HOP** abre una ventana con **una fila por bulto**.
Cada fila tiene:

- el número del envío de Magento,
- el número de seguimiento del bulto,
- el link **Descargar etiqueta**, con el PDF de ese bulto,
- el link **Estado**, con la página de seguimiento de Hop para ese número.

Solo aparecen los bultos que tienen etiqueta en Hop. Si esperabas tres filas y ves dos, uno de
los bultos falló: ver [Cuando algo sale mal](#8-cuando-algo-sale-mal).

### 4.3 Configuración que se aplica a cada bulto

| Opción | Cómo se aplica a los bultos |
|---|---|
| **Tipo de Etiqueta** y **Tamaño de Etiqueta** | Iguales para todas las etiquetas del pedido. |
| **Tamaño de categoría** | Se usa en cada bulto al que le falte alguna medida. |
| **Atributo para Alto / Largo / Ancho** | En cada bulto, el alto se suma entre sus artículos, el ancho y el largo toman el mayor, y el peso se suma. |
| **Tipo de Envío** y **Días de preparación** | Iguales para todos los bultos. |
| **Estados para generación etiqueta** | Disparan el despacho automático de un solo bulto (ver la forma 4). |

---

## 5. Etiquetas

### 5.1 Descarga de un pedido

- Desde el pedido, con **Descargar etiqueta HOP**, o con **Etiquetas HOP** si son varios
  bultos.
- Desde el envío: **Envíos → Ver → Información de envío y seguimiento → Imprimir etiqueta de
  envío**.

El formato y el tamaño se definen en la configuración (ver
[Etiquetas: formato y tamaño](configuracion.md#25-etiquetas-formato-y-tamaño)). Las etiquetas
ZPL se descargan tal cual, para la impresora de etiquetas.

### 5.2 El minuto de espera

Hop puede tardar **hasta un minuto** en publicar la etiqueta después del despacho. El módulo la
intenta descargar al instante y, si todavía no está, la vuelve a pedir sola cada minuto durante
la primera hora. **No hace falta hacer nada.**

Qué significa en la práctica:

1. Despachas el pedido.
2. Si entras enseguida al envío, es normal que el botón diga **Crear etiqueta de envío** y
   que, al usarlo, aparezca un error de descarga: la etiqueta todavía no está publicada.
3. Espera uno o dos minutos y recarga la página. El botón pasa a **Imprimir etiqueta de
   envío**.
4. Con varios bultos, cada uno recorre este ciclo por separado.

Si pasada una hora la etiqueta sigue sin aparecer, el módulo deja de pedirla: avisa al equipo
técnico de la tienda.

### 5.3 Descarga de muchos pedidos

Se hace desde la grilla de pedidos con la acción **Descargar etiquetas Hop** (ver
[Acción «Descargar etiquetas Hop»](#73-acción-descargar-etiquetas-hop)).

Magento también trae su propia acción **Imprimir etiquetas de envío** (*Print Shipping
Labels*). Esa acción solo incluye las etiquetas guardadas en envíos de Magento, así que deja
afuera los pedidos despachados con **Enviar a HOP**.

![Acción de Magento para imprimir etiquetas de envío](../img/guia-usuario/etiquetas-masivas.png)

---

## 6. Seguimiento y estados del pedido

- **El comprador** recibe el correo de envío de Magento con el número de seguimiento, salvo
  en los pedidos despachados con **Enviar a HOP**, que no crean envío en Magento. Con varios
  bultos recibe un correo por cada envío. En **Mi cuenta → Mis pedidos**, el detalle del
  pedido despachado tiene el link *«Estado Envio Hop»* al seguimiento en la web de Hop. Hop,
  además, le avisa por su cuenta las novedades del envío.
- **Tú** puedes consultar el estado con **Estado HOP** (pedidos de un solo bulto) o con el link
  **Estado** de cada bulto en **Etiquetas HOP**.
- **Hop avisa a Magento** los cambios de estado del envío y el pedido cambia de estado según la
  tabla de *Manejo de estado de las ventas* (ver
  [Avisos de estado de Hop](configuracion.md#3-avisos-de-estado-de-hop)). Cada novedad queda
  como comentario en el historial del pedido, con el número de seguimiento del bulto al que
  corresponde.

> **Con varios bultos, el estado es del pedido, no del bulto.** Todos los bultos comparten la
> misma referencia de pedido en Hop, así que la novedad de cualquiera de ellos cambia el estado
> del pedido completo. Qué bulto la generó figura en el comentario del historial. Para saber en
> qué anda cada caja, usa el link **Estado** de cada bulto.

---

## 7. Trabajar muchos pedidos desde la grilla

En **Ventas → Pedidos** hay una columna y dos acciones de Hop para trabajar muchos pedidos a la
vez. Cada acción aparece solo si tu rol tiene el permiso correspondiente (ver
[Permisos de los usuarios del panel](configuracion.md#4-permisos-de-los-usuarios-del-panel)).

### 7.1 La columna «Despacho Hop»

Muestra en qué quedó cada pedido con Hop y se puede usar como filtro. Para encontrar los
pedidos que necesitan atención, filtra por **Ya existe en Hop** o por **Error al despachar**.

| Valor | Qué significa |
|---|---|
| **Despachado** | Hop aceptó el envío. Las etiquetas ya están disponibles o lo van a estar en un minuto. |
| **Parcial** | Pedido en varios bultos en el que Hop rechazó uno o más. Los aceptados ya existen en Hop con su etiqueta; los rechazados no se pueden reintentar desde Magento (ver [Cuando algo sale mal](#8-cuando-algo-sale-mal)). |
| **Ya existe en Hop** | Hop ya tiene un envío con la referencia del pedido, pero Magento no lo tiene registrado. Búscalo en el panel de Hop. |
| **Error al despachar** | El despacho falló por cualquier otro motivo: credenciales rechazadas, datos del pedido o un error del servidor de Hop. También aparece mientras el pedido espera un reintento automático. El motivo está en el bloque **Información Hop Envíos** del pedido. |
| **No despachado** | Hop todavía no tiene el envío y no hay un fallo registrado: el pedido está pendiente o se está despachando. |
| **No aplica** | El pedido no usa el método de envío Hop. |

Si un pedido cumple más de una condición, se muestra el primer valor de la tabla que se cumple.
La excepción es **No aplica**, que tiene prioridad sobre todos los demás.

Un pedido cancelado o cerrado cuyo despacho había fallado sigue mostrando **Error al
despachar** o **Ya existe en Hop**, aunque ya no se reintenta. Para ver solo los que necesitan
atención, combina el filtro de **Despacho Hop** con el de **Estado** del pedido.

La columna se actualiza sola cada vez que cambia el despacho, sea por el botón, por la acción
de la grilla, por el despacho automático o por un reintento.

### 7.2 Acción «Despachar a Hop»

Selecciona los pedidos, elige **Despachar a Hop** en el menú *Acciones* y confirma. Cada pedido
se despacha igual que con el botón **Enviar a HOP**.

- **Máximo 100 pedidos por vez.** Si seleccionas más, no se despacha ninguno y el aviso te pide
  filtrar la grilla y despachar en tandas.
- Un pedido que falla no frena al resto. Al terminar aparece un resumen con tres avisos:
  - **despachados**: los números de pedido que Hop aceptó;
  - **omitidos**: los que no se intentaron, con el motivo de cada uno;
  - **con error**: los que Hop rechazó, con el motivo que devolvió Hop. Si el intento falla sin
    un motivo nuevo, aparece *«error al enviar a Hop»*. Un rechazo de credenciales siempre
    aparece con su motivo.

Motivos por los que un pedido se omite:

| Motivo en el aviso | Qué hacer |
|---|---|
| *no es un envío Hop* | Nada: el pedido usa otro método de envío. |
| *pedido canceled* o *pedido closed* | Nada: el pedido está cancelado o cerrado. |
| *ya despachado* | Nada: el pedido ya está en Hop. |
| *ya creado en Hop con bultos rechazados* | Es un pedido **Parcial**. Resuelve los bultos rechazados con soporte de Hop. |
| *tiene productos sin enviar en Magento* | Termina de crear los envíos del pedido: al confirmar el último se despacha solo (ver la [forma 2](#forma-2-varios-envíos-parciales-varios-bultos)). |

### 7.3 Acción «Descargar etiquetas Hop»

Selecciona los pedidos y elige **Descargar etiquetas Hop** en el menú *Acciones*. Recibes **un
solo PDF** con las etiquetas de todos, **en el mismo orden en que los muestra la grilla**. Un
pedido con varios bultos aporta todas sus etiquetas, una detrás de otra.

- **Máximo 100 pedidos por vez.**
- Cada pedido entra completo o no entra: el PDF nunca tiene solo una parte de los bultos de un
  pedido.
- Si entraron todos los pedidos, el PDF se descarga directamente.
- Si alguno quedó afuera, el PDF no se descarga solo: aparece el aviso *«Las etiquetas de N
  pedido(s) están listas: Descargar etiquetas»* junto con otro aviso que dice cuáles quedaron
  afuera y por qué. Así te enteras antes de imprimir.

| Motivo por el que un pedido queda afuera | Qué hacer |
|---|---|
| *sin etiqueta Hop* | Todavía no se despachó, o Hop no terminó de generar la etiqueta. Espera un minuto y vuelve a intentarlo. |
| *con etiqueta ZPL (impresora de etiquetas)* | No es un error: ese formato no se puede unir a un PDF. Descarga la etiqueta desde el pedido. |
| *con etiqueta ilegible* | Hop no entregó un archivo válido. Prueba descargarla desde el pedido; si sigue fallando, avisa al equipo técnico de la tienda. |

El link **Descargar etiquetas** sirve una sola vez, y deja de servir si generas otro lote. Si lo
usas de nuevo, aparece *«El PDF de etiquetas ya no está disponible»*: vuelve a generarlo desde
la grilla.

---

## 8. Cuando algo sale mal

### Un envío parcial no tiene número de seguimiento

**Es lo esperado** mientras queden artículos sin enviar: el despacho a Hop sale con el último
envío del pedido y en ese momento se completan todos los bultos.

Si ya creaste el último envío (el botón **Enviar** desapareció) y algún envío sigue sin
número, recarga la página. Si después de unos minutos sigue vacío, avisa al equipo técnico de
la tienda.

### Dos bultos con el mismo número de seguimiento, o un envío con dos filas de seguimiento

No debería pasar: cada bulto tiene su propio número y cada envío tiene una sola fila de
seguimiento. Avisa al equipo técnico de la tienda.

### Apareció el mensaje «Error en bulto N de Hop: …»

Hop rechazó **ese** bulto, por ejemplo por medidas o peso inválidos. Los demás bultos del
pedido sí se crearon y el pedido queda como **Parcial**.

El bulto rechazado queda **sin número de seguimiento y sin etiqueta**, y no aparece en
**Etiquetas HOP**. No se puede reintentar desde el panel, porque el pedido ya está despachado
en Hop y no admite bultos nuevos. Resuélvelo con soporte de Hop.

### Apareció el mensaje «Error en respuesta multibulto de Hop»

Hop rechazó **toda** la solicitud: credenciales, datos del comprador o datos del envío
inválidos. No se creó ningún bulto y el pedido queda en **Error al despachar**. Revisa el motivo
en el bloque **Información Hop Envíos** del pedido, corrige el problema y usa **Enviar a HOP**
para reintentar. Si el motivo no está claro, consulta a soporte de Hop con ese mensaje.

Tres casos tienen un tratamiento propio:

- **Hop respondió con una página de error.** El mensaje dice *«Hop respondió con una página de
  error (HTTP N) en lugar de su respuesta habitual»*. Suele pasar cuando Hop está caído o con
  problemas. No es un rechazo del pedido: el módulo lo reintenta solo a los 1, 10 y 30 minutos.
  Si después del tercer intento sigue fallando, el pedido queda en **Error al despachar** y se
  puede reintentar con **Enviar a HOP**. Si se repite, avisa al equipo técnico de la tienda,
  porque también puede ser un problema de configuración (por ejemplo, el modo productivo o de
  prueba equivocado).
- **Hop rechazó las credenciales.** El pedido se reintenta solo cuando las credenciales vuelven
  a funcionar (ver [Pedidos que fallaron por credenciales](verificador.md#5-pedidos-que-fallaron-por-credenciales)).
- **La referencia del pedido ya está en uso en Hop.** El envío ya existe en Hop y no se puede
  crear otro. El pedido no ofrece **Enviar a HOP**: busca el envío en el panel de Hop.

### Creé un envío después de despachar y quedó sin etiqueta

Es el límite descrito en [La regla de los bultos](#31-la-regla-de-los-bultos): ese envío no se
puede agregar al pedido en Hop y no tiene solución desde el panel. Si la caja tiene que viajar
por Hop, coordínalo con soporte de Hop.

### El botón «Enviar a HOP» no aparece

Solo aparece si se cumplen tres condiciones: el pedido usa el método de envío Hop, tiene un
**punto de retiro** y **todavía no fue despachado**. Si el pedido ya está despachado, en su
lugar están los botones de etiqueta y estado. Si figura como **Parcial** o **Ya existe en Hop**,
tampoco aparece, porque el envío ya existe en Hop.

### El pedido está despachado en Hop, pero no veo los botones de etiqueta

Puede ser un pedido antiguo, despachado con una versión anterior del módulo. La actualización
del módulo recupera esos casos; si igual faltan los botones, avisa al equipo técnico de la
tienda.

### Descargué una etiqueta en PDF que no se abre

Si el PDF pesa menos de 1 KB y no se abre en ningún lector, avisa al equipo técnico de la
tienda.

---

## 9. Pedidos despachados con versiones anteriores del módulo

Al actualizar el módulo, la columna **Despacho Hop** se completa también para los pedidos
anteriores. Dos casos pueden llamarte la atención:

- **Pedidos en varios bultos que figuraban No despachado aunque Hop ya tenía sus bultos.**
  Pasan a **Parcial**.
- **Pedidos que figuraban Despachado sin número de seguimiento ni etiquetas**, porque Hop los
  había rechazado. Pasan a **Error al despachar**, con el motivo *«Marcado como despachado sin
  envío en Hop por una versión anterior del módulo»*. Los cancelados o cerrados quedan como
  estaban.

Los pedidos del segundo caso no se despachan solos: ni el despacho automático ni el reintento
automático los toman. Para despacharlos, usa **Enviar a HOP** o la acción **Despachar a Hop**.
Antes de crear el envío, el módulo busca en Hop si ya existe uno con la referencia del pedido,
para no duplicarlo:

| Lo que encuentra en Hop | Qué pasa |
|---|---|
| El envío de ese pedido, con un bulto por cada envío de Magento | No se crea otro. Cada envío de Magento recibe su número de seguimiento y su etiqueta, y el pedido pasa a **Despachado**. |
| Un envío con la referencia que no corresponde al pedido, o con una cantidad de bultos distinta | No se crea otro. El pedido pasa a **Ya existe en Hop**: revísalo en el panel de Hop. |
| Ningún envío con esa referencia | Se despacha normalmente. |
| Hop no responde la búsqueda | No se crea nada y el pedido sigue en **Error al despachar** con el motivo *«No se pudo comprobar si el envío ya existía en Hop»* (o *«Hop rechazó las credenciales al buscar si el envío ya existía»*). Reintenta más tarde. |

---

## 10. Límites

| Límite | Detalle |
|---|---|
| **No se agregan bultos después del despacho** | Una vez que el pedido se despachó, la lista de bultos queda cerrada. |
| **Un solo punto de retiro por pedido** | Todos los bultos van al mismo punto. |
| **El contenido de cada bulto es el de su envío** | No se puede repartir el contenido de otra manera que creando los envíos de Magento. |
| **No se recotiza al dividir** | El costo de envío es el que se cotizó en el checkout: dividir el pedido en bultos no lo recalcula ni le cobra más al comprador. |
| **Cancelar un envío en Magento no lo cancela en Hop** | La cancelación se gestiona con soporte de Hop. |
| **Un bulto rechazado no se reintenta** | Si Hop rechazó un bulto y aceptó los demás, ese bulto no se puede reintentar desde el panel. Un despacho rechazado entero sí se reintenta con **Enviar a HOP**. |
| **Las medidas se calculan, no se cargan a mano** | Salen de los atributos de los productos (ver [Tamaño de categoría](configuracion.md#23-tamaño-de-categoría)). |

---

## 11. Recomendaciones de operación

1. **Decide la división antes de empezar.** Cuenta las cajas y crea un envío por caja. Una vez
   que confirmas el último, no hay vuelta atrás.
2. **Si despachas en varios bultos, no dejes el pedido esperando.** Confirma qué estados están
   en *Estados para generación etiqueta*. Si el estado habitual de tus pedidos está ahí, tienes
   alrededor de un minuto desde que el pedido llega a ese estado hasta que el despacho
   automático le arma un envío único. Crea el primer envío parcial enseguida: con eso el
   despacho automático se aparta.
3. **No apures la etiqueta.** Despacha y sigue con otra cosa; en un par de minutos la etiqueta
   va a estar. Hacer clic varias veces no la acelera.
4. **Carga bien el alto, el ancho, el largo y el peso de los productos.** Con esos datos se arma
   cada bulto. Un producto sin medidas hace que el bulto viaje con el tamaño de categoría, que
   puede no corresponder.
5. **Antes de reportar una falla, recarga y espera.** Muchos síntomas (seguimiento vacío,
   etiqueta no lista) se resuelven solos en el minuto siguiente.
