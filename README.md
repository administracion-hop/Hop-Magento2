# Módulo de envíos Hop para Magento 2

Módulo oficial de **Hop Envíos** para tiendas **Magento 2**. Ofrece en el checkout el envío a
puntos de retiro Hop con el precio ya cotizado, deja que el comprador elija el punto en un
mapa, despacha los pedidos a Hop y descarga las etiquetas desde el panel de administración.

## Guías

| Guía | Para quién |
|---|---|
| [Instalación y configuración inicial](docs/instalacion.md) | Quien instala el módulo en el servidor y lo conecta con Hop. |
| [Guía del administrador](docs/administrador/indice.md) | Quien opera la tienda desde el panel de administración de Magento. |
| [Guía del comprador](docs/comprador.md) | Quien compra en la tienda y retira el pedido en un punto Hop. |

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

## Siguiente paso

Con el módulo instalado, sigue con la conexión con Hop y la habilitación del método de envío
en la [guía de instalación](docs/instalacion.md#configurar-la-conexión-con-hop).

---

### Autor

[Hop Envíos](https://www.hopenvios.com.ar/)
