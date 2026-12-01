# Envíos multibulto con Hop — Guía para el administrador

Guía de uso del módulo **Hop Envíos** para quien opera la tienda desde el panel de
administración de Magento. Explica qué es un envío multibulto, todas las formas de
despachar un pedido a Hop, qué ves en cada caso y qué hacer cuando algo no sale como
esperabas.

No hace falta conocimiento técnico para seguirla. Al final hay un anexo con la
configuración y los puntos que conviene escalar al equipo técnico.

---

## 1. La idea en una frase

> **Cada "Envío" que creás en Magento se convierte en un bulto del pedido en Hop.**

Un pedido con un solo envío viaja como **un bulto**. Un pedido que dividís en tres
envíos viaja como **tres bultos**, cada uno con su propio número de seguimiento y su
propia etiqueta, todos hacia el mismo punto de retiro.

### La regla que hay que tener presente

Hop recibe la lista de bultos **una sola vez**, en el momento en que el pedido se
despacha. No existe forma de agregar un bulto a un pedido que ya fue despachado.

De ahí se derivan las dos consecuencias prácticas más importantes:

1. **El aviso a Hop sale con el último envío.** Mientras queden artículos sin enviar, los
   envíos parciales que ya creaste **no tienen número de seguimiento**. Esto es correcto,
   no es un error: Hop todavía no fue notificado.
2. **Si vas a dividir el pedido, decidí la división antes de despachar.** Un envío que
   crees después queda sin seguimiento y sin etiqueta de Hop, y no hay manera de
   recuperarlo desde el panel (ver [sección 8](#8-límites-y-cosas-que-no-se-pueden-hacer)).

---

## 2. Las cuatro formas de despachar un pedido a Hop

Todas conviven en la misma tienda. La diferencia está en **quién dispara el despacho** y
en **cuántos bultos** termina teniendo el pedido.

| # | Forma | ¿Quién la dispara? | Bultos | ¿Crea "Envío" en Magento? |
|---|-------|--------------------|--------|---------------------------|
| 1 | Botón **Enviar** con todos los artículos | Vos, a mano | 1 | Sí, uno |
| 2 | Botón **Enviar** varias veces, con artículos parciales | Vos, a mano | **N (multibulto)** | Sí, uno por bulto |
| 3 | Botón **Enviar a HOP** | Vos, a mano | 1 | **No** |
| 4 | Despacho automático al cambiar el estado del pedido | Automático | 1 | Sí, uno |

**Solo la forma 2 genera multibulto.** Las otras tres siempre producen un único bulto.

### Forma 1 — Un envío con todo (lo más común)

1. `Ventas → Pedidos`, abrí el pedido.
2. Botón **Enviar** (o *Ship*) arriba a la derecha.
3. Dejá todos los artículos con su cantidad completa y confirmá con **Enviar**.

Al guardarse el envío, el módulo avisa a Hop, guarda el número de seguimiento en el
envío y empieza a generar la etiqueta.

### Forma 2 — Varios envíos parciales (multibulto)

Es el caso que da nombre a esta guía. Sirve cuando el pedido se despacha en varias cajas
o en varias tandas.

1. Abrí el pedido y hacé clic en **Enviar**.
2. **Bajá las cantidades** para enviar solo una parte (por ejemplo, un artículo en 1 y el
   otro en 0). Confirmá.
3. Repetí el paso anterior tantas veces como bultos necesites.
4. En el **último** envío, dejá los artículos restantes con su cantidad completa.

Qué vas viendo en el camino:

- Mientras queden artículos pendientes, el botón **Enviar** sigue visible y los envíos
  creados **no muestran número de seguimiento**.
- Al confirmar el último envío, el botón **Enviar** desaparece y, en ese mismo momento,
  **todos** los envíos del pedido reciben su número de seguimiento — uno distinto por
  bulto.
- Un minuto después, aproximadamente, cada envío tiene su etiqueta lista.

### Forma 3 — Botón "Enviar a HOP"

Aparece en la barra superior del pedido cuando el pedido tiene un **punto de retiro Hop**
seleccionado y todavía no fue despachado. Despacha el pedido a Hop **sin crear ningún
envío en Magento**: la pestaña *Envíos* del pedido queda vacía.

Sirve cuando querés generar la etiqueta de Hop sin tocar el inventario ni notificar al
cliente con el email de envío de Magento.

Después de usarlo:

- El mensaje en pantalla dice cómo terminó: *"Orden enviada a Hop correctamente"* o
  *"Error al enviar la orden a Hop: …"* con el motivo, el mismo que queda en el bloque Hop del
  pedido (por ejemplo, *No se pudo comprobar si el envío ya existía en Hop*). Si el intento
  falla sin dejar un motivo nuevo, el mensaje es *"Error al enviar la orden a Hop"*, junto con
  el aviso que haya dado Hop.
- El botón **Enviar a HOP** desaparece y en su lugar aparecen **Descargar etiqueta HOP** y
  **Estado HOP**.

Un pedido en **Parcial** o **Ya existe en Hop** no se vuelve a mandar: el envío ya existe en
Hop. El botón no aparece en ese estado; si se usa desde una página del pedido abierta desde
antes, no se llama a Hop y el mensaje muestra el motivo guardado en el pedido.

> **Importante:** este camino produce siempre **un solo bulto**. Si el pedido ya se
> despachó por acá, ya no podés convertirlo en multibulto.

### Forma 4 — Automático al cambiar el estado del pedido

Si en la configuración del módulo hay estados cargados en **Estados para generación de
etiqueta**, cada vez que un pedido Hop entra en uno de esos estados queda marcado como
pendiente de despacho. A partir de ahí:

1. Una tarea programada corre **cada minuto** y le crea el envío de Magento, con **todos**
   los artículos en un único envío.
2. Al guardarse ese envío, el módulo avisa a Hop. El resultado es el mismo que la forma 1,
   pero sin que tengas que apretar nada: un pedido, un envío, **un bulto**.

Tiene un resguardo importante para no pisarte el trabajo: **si el pedido ya tiene al menos
un envío creado, la tarea automática no interviene**. En cuanto confirmás tu primer envío
parcial, el despacho automático se aparta y te deja terminar la división a mano.

> **Ojo con esto si trabajás con multibulto.** El resguardo protege el pedido *después* de
> que creaste el primer envío, pero no antes. Si un pedido llega a un estado disparador y lo
> dejás sin tocar, en el minuto siguiente la tarea le arma un envío único y el pedido queda
> con un solo bulto, sin vuelta atrás. **Si vas a dividirlo, empezá la división apenas el
> pedido llega a ese estado.**
>
> Consultá con el equipo técnico qué estados están configurados; ver
> [anexo](#anexo-a-configuración-que-afecta-al-multibulto).

---

## 3. Dónde ver los datos de cada bulto

### En el envío individual

`Pedido → pestaña Envíos → abrir un envío`:

- **Información de seguimiento**: el número de seguimiento de ese bulto.
  Debe haber **una sola fila**. Si ves dos filas con el mismo número, reportalo.
- Botón de etiqueta:
  - **Crear etiqueta de envío** → la etiqueta todavía no está lista.
  - **Imprimir etiqueta de envío** → la etiqueta ya está guardada; descarga el PDF.

### En la barra superior del pedido

Lo que ves depende de cuántos bultos tenga el pedido:

| Situación | Botones en el pedido |
|-----------|----------------------|
| Sin despachar | **Cambiar punto Hop**, y **Enviar a HOP** si hay punto de retiro |
| Despachado, 1 bulto | **Descargar etiqueta HOP**, **Estado HOP** |
| Despachado, 2 o más bultos | **Etiquetas HOP** |

**Etiquetas HOP** abre una ventana con **una fila por bulto**, y en cada fila:

- el número del envío de Magento,
- el número de seguimiento del bulto,
- un link **Descargar etiqueta** (el PDF de ese bulto),
- un link **Estado** (la página pública de seguimiento de Hop para ese número).

Solo aparecen en el listado los bultos que efectivamente tienen etiqueta en Hop. Si
esperabas tres filas y ves dos, uno de los bultos falló: mirá la
[sección 7](#7-cuando-algo-sale-mal).

### Datos del punto de retiro

En la ficha del pedido, bajo **Información Hop Envíos**, se ve el punto seleccionado
actualmente, el que había elegido el cliente en el checkout y la descripción original del
envío.

---

## 4. Las etiquetas y el minuto de espera

Hop devuelve la dirección de la etiqueta apenas confirma el despacho, pero el archivo
tarda en estar realmente disponible para descargar — **hasta un minuto**.

Cómo lo maneja el módulo:

- Intenta generar la etiqueta al instante. Si el archivo todavía no está, **no guarda
  nada** y vuelve a intentarlo en segundo plano.
- Hay una tarea que reintenta **cada minuto**, por su cuenta, hasta que la etiqueta queda
  guardada. **No hace falta clickear nada.**
- Los reintentos se hacen durante la **primera hora** desde el despacho. Si pasada esa
  hora la etiqueta nunca se generó, ya no se reintenta más y hay que escalarlo.

Qué significa para tu rutina:

1. Despachás el pedido.
2. Si entrás enseguida al envío, es normal que el botón diga **Crear etiqueta de envío** y
   que, al usarlo, te dé un error de descarga. No es una falla: la etiqueta todavía no
   está publicada.
3. Esperá uno o dos minutos y refrescá. El botón pasa a **Imprimir etiqueta de envío**.
4. En multibulto, cada bulto recorre este ciclo por separado, en paralelo.

> **Señal de alarma:** si descargás un PDF de menos de 1 KB que no abre en ningún lector,
> reportalo. Es un síntoma conocido y no deberías volver a verlo.

### Formatos de etiqueta

El formato lo define la configuración del módulo, no el pedido:

- **JPEG** (y otros formatos de imagen): el módulo lo convierte a **PDF** y te lo entrega
  como archivo descargable.
- **ZPL**: es un archivo para impresora de etiquetas. Se abre directo, sin pasar por la
  conversión a PDF. Por eso no entra en la descarga masiva de etiquetas: el pedido queda
  afuera con un aviso y su etiqueta se descarga desde el pedido (ver
  [sección 6](#acción-descargar-etiquetas-hop)).

### Permisos

Los permisos de Hop están en `Sistema → Permisos → Roles de usuario`, dentro de **Hop
Envios**:

| Permiso | Qué habilita |
|---------|--------------|
| **Descargar etiquetas Hop** | Los botones de etiqueta del pedido y la acción masiva *Descargar etiquetas Hop* de la grilla. |
| **Despachar pedidos a Hop** | La acción masiva *Despachar a Hop* de la grilla. El botón **Enviar a HOP** del pedido no depende de este permiso. |

Si un operador ve el botón pero recibe *"No está autorizado a acceder a este recurso"*, o
no ve las acciones de Hop en la grilla, hay que habilitarle el permiso en su rol.

---

## 5. Seguimiento y estados del pedido

- **El cliente** recibe el email de envío de Magento con el número de seguimiento, y puede
  consultarlo en su cuenta. En multibulto recibe un email por cada envío que confirmás.
- **Vos** podés consultar el estado de cualquier bulto con el link **Estado** (en el
  listado de *Etiquetas HOP*) o **Estado HOP** (pedidos de un solo bulto).
- **Hop avisa a Magento** los cambios de estado del envío, y el módulo mueve el estado del
  pedido según la tabla de equivalencias configurada (*Manejo de estado de las ventas*).
  Cada novedad queda como comentario en el historial del pedido, indicando el número de
  seguimiento del bulto al que corresponde.

> **En multibulto, el estado es del pedido, no del bulto.** Todos los bultos comparten la
> misma referencia de pedido en Hop, así que la novedad de cualquiera de ellos mueve el
> estado del pedido completo. El detalle de qué bulto la generó está en el comentario del
> historial. Si necesitás saber en qué anda cada caja por separado, usá el link **Estado**
> de cada bulto.

---

## 6. Acciones masivas desde la grilla de pedidos

En **Ventas → Pedidos** hay una columna y dos acciones de Hop que sirven para trabajar
muchos pedidos a la vez.

### La columna "Despacho Hop"

Muestra en qué quedó cada pedido con Hop y se puede usar como filtro. Para encontrar los
pedidos que necesitan atención, filtrá por **Ya existe en Hop** o por **Error al despachar**.

| Valor | Qué significa |
|-------|---------------|
| **Despachado** | Hop aceptó el envío. Las etiquetas ya están disponibles (o lo estarán en un minuto, ver [sección 4](#4-las-etiquetas-y-el-minuto-de-espera)). |
| **Parcial** | Multibulto en el que Hop rechazó uno o más bultos. Los aceptados ya existen en Hop con su etiqueta; los rechazados no se pueden reintentar desde Magento (ver [sección 7](#7-cuando-algo-sale-mal)). Incluye los multibultos despachados con versiones anteriores del módulo que habían quedado como **No despachado** aunque Hop ya tenía sus bultos. |
| **Ya existe en Hop** | El despacho falló porque Hop ya tiene un envío con la referencia del pedido. El envío existe en Hop, pero Magento no lo tiene registrado: buscalo en el panel de Hop (ver [sección 7](#apareció-un-error-general-error-en-respuesta-multibulto-de-hop)). |
| **Error al despachar** | El despacho falló por cualquier otro motivo: credenciales rechazadas, datos del pedido o un error del servidor de Hop (también cuando Hop responde una página de error en lugar de su respuesta habitual). Aparece también mientras el pedido espera un reintento automático, y en los pedidos que una versión anterior marcó como despachados sin envío en Hop (ver [sección 7](#un-pedido-figuraba-despachado-sin-número-de-seguimiento)). El motivo está en el bloque Hop del pedido. |
| **No despachado** | Hop todavía no tiene el envío y no hay un fallo registrado: el pedido está pendiente o en proceso de despacho (también mientras se reintenta, o si el despacho automático se cortó por un error interno de Magento y vuelve a intentarse solo). |
| **No aplica** | El pedido no usa el método de envío Hop. |

Si un pedido cumple más de una condición, se muestra el primer valor de la tabla que se
cumple; la excepción es **No aplica**, que tiene prioridad sobre todos los demás.

Un pedido cancelado o cerrado cuyo despacho había fallado sigue mostrando **Error al
despachar** o **Ya existe en Hop**, aunque ya no se reintenta. Para ver solo los que
necesitan atención, combiná el filtro de **Despacho Hop** con el de **Estado** del pedido.

La columna se actualiza sola cada vez que cambia el estado del despacho, sea por el botón,
por la acción masiva, por el despacho automático o por un reintento: un pedido con **Error al
despachar** pasa a **Despachado** cuando Hop lo acepta, o cambia de valor si vuelve a fallar
por otro motivo. Los pedidos anteriores a esta versión del módulo se completan al
actualizarlo, también los que ya tenían un despacho fallido y los multibultos que habían
quedado trabados en **No despachado** con bultos rechazados, que pasan a **Parcial**, y los
que figuraban **Despachado** sin envío en Hop, que pasan a **Error al despachar** (ver
[sección 7](#un-pedido-figuraba-despachado-sin-número-de-seguimiento)).

### Acción "Despachar a Hop"

Seleccioná los pedidos, elegí **Despachar a Hop** en el menú *Acciones* y confirmá. Cada
pedido se despacha igual que con el botón **Enviar a HOP** del pedido.

- **Máximo 100 pedidos por vez.** Si seleccionás más, no se despacha ninguno y el aviso te
  pide filtrar la grilla y despachar en tandas.
- Un pedido que falla no frena al resto. Al terminar ves un resumen con tres avisos:
  - **despachados**: los números de pedido que Hop aceptó;
  - **omitidos**: los que no se intentaron, con el motivo de cada uno;
  - **con error**: los que Hop rechazó, con el motivo que devolvió Hop. Un pedido cuyos
    envíos ya se habían mandado todos a Hop no se vuelve a mandar: aparece acá con el motivo
    *Ya creado en Hop con bultos rechazados* y pasa a **Parcial** (o, si Hop había aceptado
    todos los bultos, aparece entre los despachados y pasa a **Despachado**). Si el intento
    falla sin dejar un motivo nuevo en el pedido, aparece con *error al enviar a Hop*; un
    rechazo de credenciales siempre aparece con su motivo, aunque sea el mismo del intento
    anterior.
- Motivos por los que un pedido se omite:

| Motivo en el aviso | Qué hacer |
|--------------------|-----------|
| *no es un envío Hop* | Nada: el pedido usa otro método de envío. |
| *pedido canceled* / *pedido closed* | Nada: el pedido está cancelado o cerrado. |
| *ya despachado* | Nada: ya está en Hop. |
| *ya creado en Hop con bultos rechazados* | Es un pedido **Parcial**. Resolvé los bultos rechazados con Hop por fuera de Magento. |
| *tiene productos sin enviar en Magento* | Terminá de crear los envíos del pedido: al confirmar el último se despacha solo (ver [sección 2](#2-las-cuatro-formas-de-despachar-un-pedido-a-hop)). |

### Acción "Descargar etiquetas Hop"

Seleccioná los pedidos y elegí **Descargar etiquetas Hop** en el menú *Acciones*. Recibís
**un solo PDF** con las etiquetas de todos, **en el mismo orden en que los muestra la grilla**.
Un pedido multibulto aporta todas sus etiquetas, una detrás de otra.

- **Máximo 100 pedidos por vez**, igual que el despacho.
- Cada pedido entra completo o no entra: nunca vas a tener la mitad de los bultos de un
  pedido en el PDF.
- Si todos los pedidos entraron, el PDF se descarga directo.
- Si alguno quedó afuera, el PDF no se descarga solo: aparece el aviso *"Las etiquetas de N
  pedido(s) están listas: **Descargar etiquetas**"* junto a otro aviso que dice cuáles
  quedaron afuera y por qué. Así te enterás antes de imprimir.

| Motivo por el que un pedido queda afuera | Qué hacer |
|------------------------------------------|-----------|
| *sin etiqueta Hop* | Todavía no se despachó, o Hop no terminó de generar la etiqueta. Esperá un minuto y volvé a intentar. |
| *con etiqueta ZPL (impresora de etiquetas)* | No es un error: ese formato no se puede unir a un PDF. Descargá la etiqueta desde el pedido. |
| *con etiqueta ilegible* | Hop no entregó un archivo válido. Probá descargarla desde el pedido; si sigue fallando, escalalo. |

El link **Descargar etiquetas** sirve una sola vez. También deja de servir si generás otro
lote, porque se guarda solo el último. Si lo usás de nuevo, aparece *"El PDF de etiquetas ya no
está disponible"*: volvé a generarlo desde la grilla.

### Quién ve estas acciones

Cada acción aparece solo si el rol del usuario tiene su permiso (ver
[Permisos](#permisos)). Sin el permiso, la acción no figura en el menú.

---

## 7. Cuando algo sale mal

### Un envío parcial no tiene número de seguimiento

**Es lo esperado** mientras queden artículos sin enviar. El aviso a Hop sale con el último
envío del pedido y en ese momento se completan todos los bultos a la vez.

Si ya creaste el último envío (el botón **Enviar** desapareció) y algún envío sigue sin
número: refrescá la página. Si después de un rato sigue vacío, es una falla real —
escalalo.

### Dos bultos con el mismo número de seguimiento

No debería pasar: cada bulto tiene su propio número. Si ves el mismo número repetido en
dos envíos, reportalo al equipo técnico.

### Un envío tiene dos filas de seguimiento

También es una falla. Debe haber exactamente una fila por envío.

### Apareció un mensaje "Error en bulto N de Hop: ..."

Hop rechazó **ese** bulto en particular (por ejemplo, por medidas o peso inválidos). Los
demás bultos del pedido sí se crearon.

Ese bulto queda **sin número de seguimiento y sin etiqueta**, y no aparece en el listado de
*Etiquetas HOP*. No se puede reintentar desde el panel: el pedido ya está despachado en Hop
y no admite bultos nuevos. Hay que resolverlo con Hop por fuera de Magento, o cargar ese
bulto como un envío aparte.

### Apareció un error general "Error en respuesta multibulto de Hop"

Hop rechazó **toda** la solicitud (credenciales, datos del cliente o del envío inválidos).
Ningún bulto se creó. El pedido queda sin despachar y podés volver a intentarlo: creá el
último envío otra vez una vez corregido el problema, o pedile al equipo técnico que revise
el log del módulo para ver el motivo exacto.

Tres casos tienen un tratamiento propio:

- **Hop respondió con una página de error**: el mensaje dice *Hop respondió con una página de
  error (HTTP N) en lugar de su respuesta habitual*. Suele pasar cuando Hop está caído o con
  problemas y responde una página de error (por ejemplo, *502 Bad Gateway*), aunque venga con
  un código 4xx. No es un rechazo del pedido: se reintenta solo a los 1, 10 y 30 minutos,
  igual que ante cualquier error del servidor de Hop. Si después del tercer intento sigue
  fallando, queda en **Error al despachar** y se puede reintentar con **Enviar a HOP**; si se
  repite, avisale al equipo técnico, porque también puede ser un problema de configuración
  (por ejemplo, el ambiente de Hop equivocado).
- **Hop rechazó las credenciales**: el pedido se reintenta solo cuando las credenciales
  vuelven a funcionar (ver la [guía del verificador](verificador-guia.md#5-pedidos-que-fallaron-por-credenciales)).
- **La referencia del pedido ya está en uso en Hop**: el envío ya existe en Hop y no se
  puede crear otro. El pedido no ofrece **Enviar a HOP**; buscá el envío en el panel de Hop.

### Creé un envío después de despachar y quedó sin etiqueta

Es el límite de Hop descrito en la [sección 1](#la-regla-que-hay-que-tener-presente). Ese
envío no se puede representar en Hop y queda marcado internamente como no soportado. No hay
solución desde el panel.

### El botón "Enviar a HOP" no aparece

Solo aparece si se cumplen las tres condiciones: el pedido usa el método de envío Hop, hay
un **punto de retiro** asociado al pedido, y el pedido **todavía no fue despachado**. Si el
pedido ya está despachado, en su lugar verás los botones de etiqueta y estado.

### Un pedido figuraba "Despachado" sin número de seguimiento

Las versiones del módulo anteriores a septiembre de 2026 marcaban como **Despachado** un
pedido multibulto que Hop había rechazado entero (por ejemplo, por un dato inválido), aunque
Hop no había creado el envío: el pedido quedaba sin bultos, sin número de seguimiento y sin
etiquetas.

Al actualizar el módulo, esos pedidos pasan a **Error al despachar** con el motivo *Marcado
como despachado sin envío en Hop por una versión anterior del módulo*. Los pedidos cancelados
o cerrados quedan como estaban. La actualización no se comunica con Hop y no los reintenta
sola: el despacho automático por estado, el reintento automático y cualquier otro cambio en el
envío (un comentario, una etiqueta) tampoco los despachan.

Para despacharlos, usá **Enviar a HOP** o **Despachar a Hop**. Antes de crear el envío, el
módulo busca en Hop si ya existe uno con la referencia del pedido, porque Hop acepta un
segundo envío multibulto con la misma referencia y se podría duplicar:

| Lo que encuentra en Hop | Qué pasa |
|-------------------------|----------|
| El envío del pedido (mismo correo del cliente y mismo punto de retiro, un bulto por cada envío de Magento; el precio no se compara, porque Hop guarda su propio precio estimado) | No se crea otro. Cada envío de Magento recibe su número de seguimiento y su etiqueta, y el pedido pasa a **Despachado**. |
| Un envío con la referencia que no corresponde al pedido, o más o menos bultos que envíos de Magento (por ejemplo, un envío duplicado) | No se crea otro. El pedido pasa a **Ya existe en Hop**: revisalo en el panel de Hop. |
| Ningún envío con la referencia | Se despacha como siempre. |
| Hop no responde la búsqueda | No se crea nada y el pedido sigue en **Error al despachar** con el motivo *No se pudo comprobar si el envío ya existía en Hop* (o, si Hop rechazó las credenciales, *Hop rechazó las credenciales al buscar si el envío ya existía*). Reintentá más tarde. |

Los envíos anulados en Hop no cuentan. Si el despacho falla sin una respuesta clara de Hop (sin
respuesta o con una página de error), el pedido no se reintenta solo: el próximo **Enviar a
HOP** vuelve a buscar en Hop antes de crear el envío, por si Hop llegó a crearlo.

### El pedido ya está despachado en Hop pero no veo los botones de etiqueta

Puede tratarse de un pedido antiguo, despachado antes de que el módulo llevara este
registro. La actualización del módulo incluye un ajuste que recupera esos casos; si aun así
falta, escalalo.

---

## 8. Límites y cosas que no se pueden hacer

| Límite | Detalle |
|--------|---------|
| **No se agregan bultos después del despacho** | Una vez que el pedido se despachó a Hop, la lista de bultos queda cerrada. |
| **Un solo punto de retiro por pedido** | Todos los bultos van al mismo punto. No se puede repartir un pedido entre dos puntos. |
| **No se elige qué va en cada bulto más allá del envío** | El contenido de cada bulto es exactamente el de su envío de Magento. |
| **No se recotiza al dividir** | El costo de envío es el que se cotizó en el checkout; partir el pedido en bultos no lo recalcula ni le cobra más al cliente. |
| **Cancelar un envío en Magento no cancela el bulto en Hop** | Hay que gestionar la cancelación directamente con Hop. |
| **No hay reintento manual del despacho** | Si Hop rechaza un bulto, el panel no ofrece un botón para reintentarlo. |
| **Las medidas se calculan, no se cargan a mano** | No hay una pantalla para escribir alto/ancho/largo de cada bulto; salen de los atributos de los productos (ver anexo). |

---

## 9. Recomendaciones de operación

1. **Decidí la división antes de empezar.** Contá las cajas primero y creá un envío por
   caja. Una vez que confirmás el último, no hay vuelta atrás.
2. **Si operás multibulto, no dejes el pedido esperando.** Pedile al equipo técnico que
   confirme qué estados están en *Estados para generación de etiqueta*. Si el estado
   habitual de tus pedidos está ahí, tenés aproximadamente un minuto desde que el pedido
   llega a ese estado hasta que el despacho automático le arma un envío único. Creá el
   primer envío parcial enseguida: con eso el automático se aparta y podés terminar la
   división con calma.
3. **No pelees con el minuto de espera.** Despachá y seguí con otra cosa; volvé en un par
   de minutos y la etiqueta va a estar. Clickear repetidamente no la apura.
4. **Cargá bien alto, ancho, largo y peso de los productos.** Son los datos con los que se
   arma cada bulto. Un producto sin medidas hace que el bulto viaje con el tamaño genérico
   configurado por defecto, que puede no corresponder.
5. **Antes de reportar una falla, refrescá y esperá.** Muchos síntomas (seguimiento vacío,
   etiqueta no lista) se resuelven solos en el minuto siguiente.

---

## Anexo A — Configuración que afecta al multibulto

`Tiendas → Configuración → Ventas → Métodos de envío → Configuración de webservices HOP`

| Opción | Qué hace en multibulto |
|--------|------------------------|
| **Tipo de Etiqueta** | Formato de todas las etiquetas del pedido (JPEG se convierte a PDF; ZPL se descarga tal cual). |
| **Tamaño de Etiqueta** | Tamaño de la etiqueta cuando el formato no es ZPL. |
| **Tamaño de categoría** | Tamaño genérico que se usa **en cada bulto** al que le falte alguna medida (alto, ancho o largo). |
| **Atributo para Alto / Largo / Ancho** | Atributos de producto de donde salen las medidas. Por bulto: el **alto se suma** entre sus artículos, y **ancho y largo toman el mayor** de ellos. El peso se suma. |
| **Tipo de Envío** | Modalidad (retiro en punto, entrega, o ambas). Igual para todos los bultos. |
| **Días de preparación** | Días de demora informados a Hop. Igual para todos los bultos. |
| **Estados para generación de etiqueta** | Estados de pedido que disparan el despacho automático de un bulto. **Clave para multibulto:** ver recomendación 2. |
| **Validar cliente** / **documento del cliente** | Datos del destinatario enviados a Hop. |
| **Manejo de estado de las ventas** | Equivalencia entre los estados de Hop y los de Magento para los avisos automáticos. |

---

## Anexo B — Qué pedirle al equipo técnico

Cuando reportes un problema, estos datos aceleran el diagnóstico:

- Número de pedido y número de los envíos involucrados.
- Por qué camino se despachó (¿botón **Enviar**? ¿**Enviar a HOP**? ¿automático?).
- Cuántos bultos esperabas y cuántos aparecieron.
- Los números de seguimiento que ves, si hay.
- Hora aproximada del despacho.
- El mensaje de error completo, si hubo alguno en pantalla.

Y estas son cosas que solo el equipo técnico puede verificar:

- El **log del módulo**, donde queda el detalle de cada llamada a Hop y su respuesta.
- Que las **tareas programadas de Magento estén corriendo** — sin eso, las etiquetas no se
  generan solas ni funciona el despacho automático.
- Que el módulo esté **actualizado** en el entorno (`setup:upgrade` ejecutado).
