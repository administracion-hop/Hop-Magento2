# Tiendas que venden a Perú: configuración del Ubigeo

Parte de la [Guía del administrador](indice.md). Solo hace falta si la tienda tiene
direcciones de envío en Perú: para el resto de los países, nada de esto cambia el
comportamiento del módulo.

---

## 1. Qué es el Ubigeo y por qué hace falta

Para cotizar, buscar puntos de retiro y generar la guía en Perú, Hop usa el **Ubigeo**: el
código de ubicación peruano, que cumple la función del código postal.

Muchas direcciones de Perú no tienen código postal o lo tienen mal cargado, así que el módulo
puede obtener el Ubigeo de dos formas. Esta guía explica cómo configurar cada una.

---

## 2. Dónde se configura

**Tiendas → Configuración → Ventas → Configuración de envío**, sección **Configuración Hop
específica de Perú**.

> **Atención con el alcance.** Esta sección se configura en **Default** o en **Website**,
> nunca en **Store View**. Si el selector de alcance (arriba a la izquierda) está en un Store
> View, los campos no aparecen: cambia al Website que vende a Perú. Si tienes varios Websites,
> cada uno que venda a Perú necesita su configuración.

---

## 3. Los dos modos

El campo **Origen del Ubigeo** define cuál se usa.

### Modo 1: Campo de Ubigeo

Es el más simple. Sirve cuando la dirección ya tiene un campo con el Ubigeo, o cuando alcanza
con seguir usando el código postal.

- **Campo de Ubigeo vacío** (por defecto): se sigue usando el código postal, como si la
  configuración de Perú no existiera. No cambia nada en las tiendas que todavía no la usan.
- **Con un atributo de dirección elegido** (por ejemplo, un campo propio que ya tenga el
  Ubigeo): ese valor reemplaza al código postal en la cotización, en la búsqueda de puntos de
  retiro y en la generación de la guía.

### Modo 2: Mapeo de Distrito y Provincia

Sirve cuando el comprador no carga el Ubigeo, sino que elige **Región** (el campo de Magento),
**Provincia** y **Distrito**. El módulo busca esa combinación exacta en la tabla oficial de
Ubigeo y de ahí obtiene el código.

En este modo:

- El **código postal deja de ser obligatorio** para las direcciones de Perú.
- El checkout muestra dos listas desplegables nuevas, **Provincia** y **Distrito**. La de
  Distrito se filtra según la Provincia elegida.
- Antes hay que importar la tabla de Ubigeo y crear (o elegir) los campos de Provincia y
  Distrito. Es el paso a paso de la sección 4.

---

## 4. Configurar el Modo 2 paso a paso (recomendado)

1. Ve a **Tiendas → Configuración → Ventas → Configuración de envío**, con el alcance en el
   Website de Perú.
2. En **Origen del Ubigeo**, elige **Mapeo de Distrito y Provincia**.
3. Haz clic en **Importar Ubigeo**. Carga, una sola vez, la lista completa de provincias y
   distritos de Perú con su Ubigeo. Si ya estaba importada, lo avisa y no duplica nada.
4. Haz clic en **Crear campos de Distrito y Provincia**. Crea dos campos de dirección,
   **Provincia (Perú)** y **Distrito (Perú)**, y los deja elegidos en **Atributo de
   Provincia** y **Atributo de Distrito**.
5. **Guarda** la configuración.

Con eso, el checkout de Perú muestra las listas de Provincia y Distrito.

> El paso 3 tiene que hacerse **antes** del paso 4: los campos se arman con las opciones de la
> tabla importada.

### Deshacer el paso 4: botón «Revertir»

Una vez creados los campos, al lado del botón aparece **Revertir**, que los borra. Si después
de crearlos alguien eligió a mano otros atributos en *Atributo de Provincia* o *Atributo de
Distrito*, **Revertir** no toca esa elección: solo limpia la configuración si todavía apunta a
los campos que creó el botón.

---

## 5. Usar atributos de dirección propios

No es obligatorio usar los campos que crea el paso 4. En **Atributo de Provincia** y
**Atributo de Distrito** se puede elegir cualquier atributo de dirección que la tienda ya
tenga. En ese caso:

- Esos atributos tienen que estar **visibles en el formulario del checkout**. Eso se configura
  en Magento, no en el módulo. Si no se ven, el comprador no los puede cargar y Hop no cotiza
  para Perú.
- El valor cargado tiene que coincidir **exactamente** con el nombre oficial de la provincia o
  del distrito de la tabla importada. Si no coincide, no se encuentra el Ubigeo.

Por eso se recomienda usar los campos del paso 4: sus opciones salen de la tabla oficial, así
que siempre coinciden.

---

## 6. «Mi cuenta → Direcciones»

Con el **Modo 2 y los campos creados por el botón**, el comprador con sesión iniciada también
puede cargar Provincia y Distrito desde **Mi cuenta → Direcciones**, al crear o editar una
dirección.

Con el Modo 1, o con el Modo 2 usando atributos propios, esos campos no aparecen en *Mi
cuenta*: el comprador los carga en el checkout.

---

## 7. Cambiar el punto de retiro de un pedido de Perú

El cambio de punto respeta el Ubigeo, tanto desde el panel (botón **Cambiar punto Hop**, ver
[Cambiar el punto de retiro](pedidos-y-despacho.md#2-cambiar-el-punto-de-retiro)) como desde
«Mis pedidos»: los puntos se buscan con el Ubigeo del pedido en vez del código postal, que en
el Modo 2 puede no existir. En el panel, la ventana muestra una línea **Ubigeo**, además de
**Código Postal**, para que se vea qué código se usa.

---

## 8. Resumen y diagnóstico

- Todo esto se aplica solo a las direcciones cuyo país es **Perú**.
- Se configura en **Default** o **Website**, no en Store View.
- En el Modo 2, primero **Importar Ubigeo** y después **Crear campos de Distrito y
  Provincia**.
- Los nombres de provincia y distrito tienen que coincidir exactamente con la tabla oficial:
  conviene usar los campos que crea el botón.

**Si Hop no cotiza en Perú**, revisa:

1. Qué **Origen del Ubigeo** tiene el Website.
2. Si es el Modo 2: que la tabla esté importada y que la dirección tenga Provincia y Distrito
   cargados y coincidentes con la tabla.
3. Si es el Modo 1: que el atributo elegido tenga el Ubigeo cargado en la dirección.
