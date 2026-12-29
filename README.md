# Módulo de envíos HOP para Magento 2

Este plugin oficial de **Envíos Hop** permite integrar fácilmente el servicio en tu sitio **Magento 2**. Está desarrollado sobre la base del SDK oficial de HOP, asegurando compatibilidad y facilidad de uso.

## Documentación

- [Instalación y configuración inicial](docs/instalacion.md)
- [Guía de uso](docs/guia-usuario.md)
- [Envíos multibulto](docs/multibulto-guia-admin.md)
- [Configuración para Perú (Ubigeo)](docs/peru-ubigeo.md)

## Requisitos

- PHP 8.1, 8.2, 8.3, 8.4 o 8.5.
- Magento 2.4.4 o superior.

La versión de PHP también tiene que ser una de las que admite tu versión de Magento.

> **Versiones 1.24.0 a 1.28.0:** también necesitan PHP 8.1 o superior, aunque no lo declaren.
> Composer permite instalarlas en una tienda con PHP 7.4, pero ahí no funcionan.

## Instalación

   ```bash
   composer require hopenvios/magento2
   ```

### Modo de Desarrollador

Para habilitar el módulo en modo de desarrollador, sigue estos pasos:

1. Configura el modo de desarrollador:
   ```bash
   php bin/magento deploy:mode:set developer
   ```

2. Habilita el módulo:
   ```bash
   php bin/magento module:enable Hop_Envios
   ```

3. Actualiza la configuración del módulo:
   ```bash
   php bin/magento setup:upgrade
   ```

4. Despliega el contenido estático:
   ```bash
   php bin/magento setup:static-content:deploy es_AR en_US
   ```

5. Compila el código de dependencias:
   ```bash
   php bin/magento setup:di:compile
   ```

### Modo de Producción

Para habilitar el módulo en modo de producción, sigue estos pasos:

1. Habilita el módulo:
   ```bash
   php bin/magento module:enable Hop_Envios
   ```

2. Actualiza la configuración del módulo:
   ```bash
   php bin/magento setup:upgrade
   ```

3. Configura el modo de producción:
   ```bash
   php bin/magento deploy:mode:set production
   ```

## Credenciales
Las credenciales para el entorno de testing y el entorno productivo deben ser solicitadas a [HOP Envíos](https://www.hopenvios.com.ar/).

---

### Autor

[HOP Envíos](https://www.hopenvios.com.ar/)