# Instalación y configuración inicial del módulo Hop Envíos

Esta guía es para quien instala el módulo **Hop Envíos** en una tienda Magento 2 y lo deja
listo para cotizar envíos. Cubre la instalación por consola, la conexión con Hop y la
habilitación del método de envío.

Para la operación diaria (precios del envío, pedidos, despachos, etiquetas y estados),
consulta la [Guía del administrador](administrador/indice.md).

---

<!-- Inicio del bloque compartido con README.md. Si cambias algo dentro de este bloque, copia el bloque entero en el otro archivo: los dos tienen que quedar iguales. -->

## Antes de empezar

Necesitas:

- **Magento 2.4 o superior**, con acceso a la consola del servidor (`bin/magento`).
- **Composer** y una cuenta en [Magento Marketplace](https://commercemarketplace.adobe.com/)
  para generar las claves de descarga.
- **Credenciales de Hop**: Client ID, Secret key, Email, Password y Seller Code. Hay
  credenciales distintas para pruebas (sandbox) y para producción. Solicítalas a
  [Hop Envíos](https://www.hopenvios.com.ar/).
- **Una clave de Google Maps** (API key), a cargo de la tienda. Se usa para mostrar el mapa
  de puntos de retiro en el checkout.
- **Las tareas programadas de Magento (cron) en funcionamiento.** El módulo las usa para
  actualizar los puntos de retiro, despachar pedidos automáticamente y descargar las
  etiquetas. El detalle está en la sección «Tareas programadas» de la guía de instalación.

## Instalación por consola

### Descargar el módulo

```bash
composer require hopenvios/magento2
```

Si Composer pide usuario y contraseña, usa las claves de acceso de tu cuenta de Magento
Marketplace: la **Public Key** es el usuario y la **Private Key** es la contraseña. Se
generan desde *My Profile → Access Keys → Create A New Access Key*.

### Habilitar el módulo en producción

```bash
php bin/magento deploy:mode:set production
php bin/magento module:enable Hop_Envios
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy es_AR en_US
```

Ajusta la lista de idiomas de `setup:static-content:deploy` a los que usa la tienda.

### Habilitar el módulo en un ambiente de desarrollo o de pruebas

En un ambiente de pruebas alcanza con el modo de desarrollo (developer), que no necesita
compilar:

```bash
php bin/magento deploy:mode:set developer
php bin/magento module:enable Hop_Envios
php bin/magento setup:upgrade
php bin/magento setup:static-content:deploy -f
```

### Permisos de archivos

Después de instalar, deja los permisos de `pub/`, `var/` y `generated/` como los usa el resto
de la instalación de Magento. No hace falta usar `777`.

### Qué crea la instalación

- El menú **Envíos Hop** en la barra lateral del panel de administración, con las entradas
  **Verificador**, **Configuración** y **Métodos de envío**.
- Tres atributos de producto para las medidas: **Alto (cm)**, **Largo (cm)** y **Ancho (cm)**.
  El módulo los usa para cotizar. Si la tienda ya tiene sus propios atributos de medidas, se
  pueden usar esos en su lugar desde la configuración del módulo.

<!-- Fin del bloque compartido con README.md. -->

Así se ve la pantalla de Magento Marketplace donde se generan las claves de acceso:

![Generar una clave de acceso en Magento Marketplace](img/instalacion/marketplace-access-key.png)

---

## Configurar la conexión con Hop

Entra a **Envíos Hop → Configuración**. Te lleva a *Tiendas → Configuración → Ventas →
Configuración de envío → Configuración de webservices HOP*.

![Menú Envíos Hop en el panel de administración](img/instalacion/menu-envios-hop.png)

Completa los campos:

| Campo | Qué poner |
|---|---|
| **Client ID** | El que te da Hop. |
| **Secret key** | La que te da Hop. |
| **Api Key Google Maps** | La clave de Google Maps de la tienda. Sin ella, el mapa del checkout no carga. |
| **Email** / **Password** | Los que te da Hop. |
| **Modo Productivo** | **Sí** para producción. **No** usa el ambiente de pruebas (sandbox) de Hop, con sus credenciales de prueba. |
| **Versión de API para Puntos Hop** | La que indique Hop. Por defecto, **V1**. |
| **Código postal de origen** | El código postal del depósito desde donde sale la mercadería. Se usa para cotizar. |
| **Seller Code** | El que te da Hop. |
| **Storage Code** | **DEPOSITO** u **OFICINA**, según lo que indique Hop. |
| **Tipo de Envío** | **Pickup**, **Drop-off** o **Pickup/Drop-off**, según el servicio contratado con Hop. |
| **Tipo de Etiqueta** | **JPEG Default** (se descarga como PDF) o **ZPL2** (para impresoras de etiquetas térmicas). |
| **Tamaño de Etiqueta** | Pequeña (5,25 × 10 cm), Mediana (10 × 15 cm) o Grande (15 × 22,5 cm). No se aplica a ZPL2. |
| **Días de preparación** | Los días que la tienda tarda en preparar el paquete. `0` si se despacha en el día. |
| **Tamaño de categoría** | El tamaño de respaldo para cotizar cuando los productos no tienen medidas. Ver [Tamaño de categoría](administrador/configuracion.md#23-tamaño-de-categoría). |
| **Atributo para Alto / Largo / Ancho** | Los atributos de producto con las medidas. Por defecto, los que crea el módulo. |
| **Validar cliente** | **Sí** si Hop debe validar la identidad del destinatario al entregar. |
| **Utilizar "taxvat" como número de documento** | De dónde sale el documento del comprador. Ver [Número de documento del comprador](administrador/configuracion.md#21-número-de-documento-del-comprador). |
| **Estados para generación etiqueta** | Los estados del pedido que disparan el despacho automático a Hop. Ver [Despacho automático por estado](administrador/configuracion.md#22-despacho-automático-por-estado). |

![Configuración de webservices HOP](img/instalacion/config-webservices.png)

Guarda la configuración.

> Si la tienda vende a **Perú**, hay una sección adicional para el Ubigeo. Está en
> [Tiendas que venden a Perú](administrador/peru.md).

---

## Habilitar el método de envío

Entra a **Envíos Hop → Métodos de envío**, pon **Habilitado** en **Sí** y guarda.

![Habilitar el método de envío Hop](img/instalacion/metodo-envio-habilitado.png)

Con eso, el método Hop ya aparece en el checkout para los códigos postales con puntos de
retiro disponibles. El resto de las opciones del método (título, precios, peso máximo) están
en la [Guía del administrador](administrador/configuracion.md#1-método-de-envío).

---

## Comprobar que quedó funcionando

1. Entra a **Envíos Hop → Verificador**. Si la configuración o la conexión con Hop tienen
   algún problema, ahí aparece qué falla y cómo resolverlo. El detalle está en la
   [guía del verificador](administrador/verificador.md).
2. En la tienda, agrega un producto al carrito y ve al checkout.
3. Carga un código postal con cobertura de Hop.
4. Tiene que aparecer el método **Hop** con precio, y el mapa o el listado de puntos de
   retiro.

Si no aparece:

- Revisa que el método esté **Habilitado** y que las credenciales correspondan al modo
  elegido (productivo o sandbox).
- Pon **Mostrar mensaje de método no disponible en el checkout** en **Sí** (en *Métodos de
  envío*). Así, en vez de ocultarse, el método muestra el motivo, por ejemplo *«No existen
  puntos de retiro para la dirección ingresada»*.
- Revisa los registros del módulo en el servidor: `var/log/hopMM_AAAA.log` y
  `var/log/error_hop_MM_AAAA.log`, donde `MM_AAAA` es el mes y el año.

---

## Tareas programadas

El módulo registra cuatro tareas en el cron de Magento. Si el cron no corre, ninguna de
estas cosas pasa:

| Tarea | Frecuencia | Qué hace |
|---|---|---|
| `hop_envios_load_points` | Cada hora | Actualiza la lista de puntos de retiro de Hop. |
| `hop_envios_genarate_shipment` | Cada minuto | Despacha a Hop los pedidos que pasaron a uno de los *Estados para generación etiqueta*. |
| `hop_envios_generate_shipping_labels` | Cada minuto | Descarga las etiquetas que Hop todavía no tenía listas al momento del despacho. |
| `hop_envios_health_check` | Cada 6 horas | Revisa la configuración y la conexión con Hop para el verificador del panel. |

El verificador del panel avisa si la tarea de despacho no está corriendo.
