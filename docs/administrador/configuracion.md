# Configuración de Hop Envíos

Parte de la [Guía del administrador](indice.md). Explica las opciones del módulo que
afectan la operación de la tienda. Los datos de conexión con Hop (credenciales, código de
vendedor, código postal de origen) están en la [guía de instalación](../instalacion.md#configurar-la-conexión-con-hop).

El módulo tiene dos pantallas de configuración, las dos en el menú **Envíos Hop** del panel:

- **Métodos de envío**: lleva a *Tiendas → Configuración → Ventas → Métodos de envío →
  Envios HOP*. Tiene lo que ve el comprador en el checkout y los avisos de estado.
- **Configuración**: lleva a *Tiendas → Configuración → Ventas → Configuración de envío →
  Configuración de webservices HOP*. Tiene la conexión con Hop, el despacho y las etiquetas.

---

## 1. Método de envío

**Envíos Hop → Métodos de envío.**

### 1.1 Textos del checkout

- **Habilitado**: activa o desactiva Hop en el checkout.
- **Título**: el nombre del método que ve el comprador.
- **Descripción**: el texto que acompaña al método antes de que el comprador elija un punto
  de retiro.

![Título y descripción del método](../img/guia-usuario/metodo-envio-textos.png)

### 1.2 Precio del envío

El precio parte de la cotización que devuelve Hop y se puede ajustar:

| Campo | Qué hace | Ejemplo |
|---|---|---|
| **Ofrecer los puntos Hop sin cargo a partir de** | Si el total del carrito llega a ese importe, el envío por Hop es gratis. Si queda vacío, solo dan envío gratis las reglas de promoción de Magento. | `10000`: gratis desde $10.000. |
| **Ajustar porcentaje de tarifa** | Multiplica la cotización de Hop. | `0.5`: 50 % del valor. `1.2`: 20 % más. `1`: sin cambios. |
| **Sumar / restar monto fijo** | Suma un importe fijo, o lo resta si es negativo. | `2000`: suma $2.000. `-1000`: resta $1.000. |

Cuando hay porcentaje y monto fijo a la vez, **primero se aplica el porcentaje y después se
suma el monto**. Con una cotización de $10.000, `1.2` y `-1000`: 10.000 × 1,2 − 1.000 =
**$11.000**.

Las reglas de promoción de Magento que dan envío gratis también dejan Hop en $0.

![Opciones de precio del método](../img/guia-usuario/metodo-envio-tarifa.png)

### 1.3 Peso máximo

**Peso máximo habilitado**, en **kilogramos** (por defecto, 100). Si el pedido pesa más, Hop
no se ofrece y el comprador ve el mensaje *«Su pedido supera el peso máximo permitido por
Hop. Por favor divida su orden en más pedidos o consulte al administrador de la tienda.»*

### 1.4 Qué pasa cuando Hop no puede cotizar

**Mostrar mensaje de método no disponible en el checkout**:

- **Sí**: el método aparece con el motivo, por ejemplo *«No existen puntos de retiro para la
  dirección ingresada»* o *«No existen cotizaciones para la dirección ingresada»*.
- **No**: el método no aparece.

**Sí** sirve mientras configuras la tienda, porque muestra qué falla. **No** es más claro para
el comprador en producción.

---

## 2. Datos del comprador, despacho, medidas y etiquetas

**Envíos Hop → Configuración.**

### 2.1 Número de documento del comprador

Hop necesita el número de documento del destinatario. **Utilizar "taxvat" como número de
documento** define de dónde sale:

- **Sí** (por defecto): se toma el campo *VAT Number* de la dirección de facturación. Para
  que el comprador lo pueda cargar en el checkout, pon también en **Sí** la opción *Tiendas →
  Configuración → Clientes → Configuración de clientes → Opciones de creación de cuenta →
  Mostrar número de IVA en el frente de tienda* (en inglés, *Show VAT Number on Storefront*).

  ![Utilizar taxvat](../img/guia-usuario/taxvat-config.png)
  ![Show VAT Number on Storefront](../img/guia-usuario/taxvat-storefront.png)

- **No**: aparece el campo **Código del atributo para utilizar como dni**, donde va el nombre
  del dato del pedido que tiene el documento. **Requiere conocimientos técnicos**: si no
  sabes cuál es, pídeselo al equipo técnico de la tienda.

  ![Atributo de documento](../img/guia-usuario/dni-atributo.png)

### 2.2 Despacho automático por estado

**Estados para generación etiqueta**: los estados del pedido que disparan el despacho a Hop.
Cuando un pedido pasa a uno de esos estados, el módulo lo despacha solo en el minuto
siguiente y la etiqueta queda lista para descargar.

Ejemplo: si eliges **Processing**, el pedido se despacha apenas se factura.

![Estados para generación de etiqueta](../img/guia-usuario/estados-generacion-etiqueta.png)

Si no eliges ningún estado, no hay despacho automático: cada pedido se despacha a mano, por
ejemplo con el botón **Enviar a HOP** del pedido.

![Botón Enviar a HOP](../img/guia-usuario/boton-enviar-a-hop.png)

> **Atención si despachas pedidos en varios bultos.** El despacho automático siempre arma un
> solo bulto. Antes de elegir estados, lee
> [Las cuatro formas de despachar](pedidos-y-despacho.md#32-las-cuatro-formas-de-despachar).

### 2.3 Tamaño de categoría

Es el tamaño de **respaldo** para cotizar y despachar cuando los productos no tienen medidas
cargadas. Va del 1 al 13; la tabla de cada tamaño aparece debajo del campo:

| Tamaño | Alto × Profundidad × Ancho (cm) | Peso (kg) |
|---|---|---|
| 1 | 13 × 7 × 19,5 | Hasta 0,5 |
| 2 | 20 × 11 × 30 | 0,5 a 1 |
| 3 | 25 × 16 × 35 | 1 a 2 |
| 4 | 80 × 80 × 80 | 2 a 5 |
| 5 | 90 × 90 × 90 | 5 a 10 |
| 6 | 100 × 100 × 100 | 10 a 15 |
| 7 | 110 × 110 × 110 | 15 a 20 |
| 8 | 120 × 120 × 120 | 20 a 25 |
| 9 | 130 × 130 × 130 | 25 a 30 |
| 10 | 140 × 140 × 140 | 30 a 35 |
| 11 | 150 × 150 × 150 | 35 a 40 |
| 12 | 160 × 160 × 160 | 40 a 45 |
| 13 | 170 × 170 × 170 | 45 a 165 |

Cómo arma el módulo el paquete:

- **Alto**: suma el alto de todos los productos, como si los apilara.
- **Ancho y largo**: toma el mayor de todos los productos.
- Todas las medidas se multiplican por la cantidad de cada producto.
- El peso es la suma del peso de los productos.
- Si el resultado no tiene las tres medidas (porque ningún producto las tiene cargadas), se
  usa el **tamaño de categoría**.

Ejemplo: un producto A de 10 × 10 × 10 y un producto B sin medidas forman un paquete de
10 × 10 × 10. Dos productos C y D sin medidas usan el tamaño de categoría.

En un pedido despachado en varios bultos, el cálculo se hace por separado para cada bulto.

> Si dejas el tamaño de categoría vacío y los productos no tienen medidas, Hop puede no
> cotizar. Conviene configurarlo siempre.

![Tamaño de categoría](../img/guia-usuario/tamano-categoria.png)

### 2.4 Atributos de medidas (alto, ancho y largo)

Al instalarse, el módulo crea tres atributos de producto: **Alto (cm)**, **Largo (cm)** y
**Ancho (cm)**. Son los que usa por defecto.

Si tu catálogo ya tiene sus propios atributos de medidas, no hace falta duplicarlos: en
**Atributo para Alto**, **Atributo para Largo** y **Atributo para Ancho** elige los atributos
de la tienda y guarda. Las medidas tienen que estar en **centímetros** y el peso de los
productos en **kilogramos**.

![Atributos de medidas](../img/guia-usuario/atributos-medidas.png)

### 2.5 Etiquetas: formato y tamaño

Se definen para toda la tienda, no por pedido:

- **Tipo de Etiqueta**:
  - **JPEG Default**: el módulo la convierte a **PDF** para descargarla.
  - **ZPL2**: un archivo para impresoras de etiquetas térmicas. Se descarga tal cual, sin
    convertir a PDF.
- **Tamaño de Etiqueta**: Pequeña (5,25 × 10 cm), Mediana (10 × 15 cm) o Grande
  (15 × 22,5 cm). Solo se aplica a JPEG.

Cómo se descargan las etiquetas está en
[Pedidos y despacho](pedidos-y-despacho.md#5-etiquetas).

---

## 3. Avisos de estado de Hop

Hop puede avisarle a Magento cada novedad del envío (recibido, en distribución, listo para
retirar, entregado, devuelto, entre otras) para que el pedido cambie de estado solo. Cada aviso
queda además como comentario en el historial del pedido.

Hacen falta dos pasos: generar las claves para que Hop pueda conectarse con la tienda y elegir
a qué estado pasa el pedido con cada novedad.

### 3.1 Generar las claves de integración

1. Ve a **Sistema → Integraciones → Agregar nueva integración**.
2. En **Información de la integración** completa:
   - **Nombre**: `HOP Integration`.
   - **Email**: un correo de contacto técnico.
   - **Callback URL** e **Identity link URL**: vacíos.
   - **Tu contraseña**: la del usuario del panel con el que iniciaste sesión.

   ![Nueva integración](../img/guia-usuario/integracion-nueva.png)

3. En la pestaña **API**, en **Acceso a recursos** elige **Personalizado** y marca:
   - **Hop Envios → Webhook Notifications** (es el permiso que usa el módulo para recibir los
     avisos).
   - **Ventas → Operaciones → Pedidos**.
   - **Tiendas → Configuración**.

   ![Permisos de la integración](../img/guia-usuario/integracion-api-1.png)
   ![Permiso Hop Envios](../img/guia-usuario/integracion-api-2.png)

4. **Guarda** y después haz clic en **Activar**. Magento vuelve a pedir la contraseña.
5. Se muestran cuatro claves: **Consumer Key**, **Consumer Secret**, **Access Token** y
   **Access Token Secret**. Cópialas y envíalas a soporte de Hop por un canal seguro.

### 3.2 Activar los cambios de estado

En **Envíos Hop → Métodos de envío → Manejo de estado de las ventas**:

1. Pon **Permitir que Hop notifique a Magento novedades y cambie el estado de las órdenes**
   en **Sí**.
2. Aparecen dos tablas, una para **Ventas en proceso** y otra para **Ventas completadas**. En
   cada una, elige a qué estado de Magento pasa el pedido con cada novedad de Hop.
3. Guarda.

![Manejo de estado de las ventas](../img/guia-usuario/estados-notificaciones.png)

Cómo se aplica:

- La tabla que se usa depende de la etapa en que está el pedido: **en proceso** o
  **completado**. Cada tabla solo ofrece estados de esa etapa: el aviso cambia el estado, no
  la etapa.
- Ejemplo: si Hop avisa **Listo para retirar** sobre un pedido en proceso, el pedido pasa al
  estado que elegiste para *Listo para retirar* en *Ventas en proceso*.

> **Importante:** sin este paso, los avisos de Hop se rechazan aunque Hop ya tenga las
> claves.

---

## 4. Permisos de los usuarios del panel

Los permisos de Hop están en **Sistema → Permisos → Roles de usuario**, dentro de **Hop
Envios**:

| Permiso | Qué habilita |
|---|---|
| **Descargar etiquetas Hop** | Los botones de etiqueta del pedido y la acción *Descargar etiquetas Hop* de la grilla de pedidos. |
| **Despachar pedidos a Hop** | La acción *Despachar a Hop* de la grilla de pedidos. El botón **Enviar a HOP** del pedido no depende de este permiso. |

Si un usuario ve un botón de Hop pero recibe *«No está autorizado a acceder a este recurso»*,
o no ve las acciones de Hop en la grilla, hay que habilitarle el permiso en su rol.

El aviso del verificador lo ven los usuarios con permiso para la configuración de envíos de
Magento (ver la [guía del verificador](verificador.md)).
