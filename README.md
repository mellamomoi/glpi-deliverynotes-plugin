# Delivery Notes

Plugin para GLPI que genera actas imprimibles de entrega, salida y devolución de equipos asignados a un usuario.

**Versión:** 1.0.3
**Compatibilidad declarada:** GLPI 11.0 o posterior y anterior a GLPI 13.0
**Licencia:** GPL-2.0-or-later

## Funcionalidades

- Agrega la pestaña **Notas de entrega** a la ficha de cada usuario.
- Muestra los equipos asignados directamente al usuario y permite elegir cuáles incluir.
- Incluye únicamente activos marcados como auditables (`is_auditable = 1`) en el plugin Auditable Assets; los no revisados y no auditables quedan fuera.
- Genera documentos para tres tipos de operación:
  - **Nota de entrega:** constancia de entrega de equipos.
  - **Orden de salida:** autorización de salida de equipos de las instalaciones.
  - **Regreso / devolución:** constancia de devolución de equipos.
- Incluye tipo, nombre, marca, modelo, serial y ubicación del equipo, cuando esos datos están disponibles.
- Añade el nombre, usuario e identificador GLPI del usuario, la fecha y espacios para firmas.
- Permite imprimir el documento o guardarlo como PDF desde el navegador. El diseño usa papel tamaño carta.
- Usa el logo `logo.png` de GLPI si está disponible.

El plugin no crea tablas ni guarda una copia del documento: el PDF se genera en el navegador mediante la función de impresión.

## Requisitos

- GLPI 11.0 o posterior y anterior a GLPI 13.0.
- El plugin **Auditable Assets** debe estar instalado y su tabla de clasificaciones disponible.
- Una sesión autenticada en GLPI y acceso a la ficha del usuario cuyos equipos se incluirán.
- Un navegador con opción de imprimir o guardar como PDF.

No se requiere instalar una librería PDF adicional.

## Instalación

1. Descarga `deliverynotes-1.0.3.zip` desde la sección **Releases**.
2. Extrae la carpeta `deliverynotes` en el directorio `plugins` de GLPI. La ruta final debe ser similar a:

   ```text
   glpi/
   └── plugins/
       └── deliverynotes/
           ├── setup.php
           ├── hook.php
           ├── front/
           └── inc/
   ```

3. Inicia sesión en GLPI con una cuenta que pueda administrar plugins.
4. Abre **Configuración > Complementos** (el nombre puede variar según la traducción de GLPI).
5. Instala y activa **Auditable Assets**, clasifica como auditables los activos de la empresa y luego instala y activa **Delivery Notes**.

Para actualizar, reemplaza la carpeta del plugin por la versión nueva y verifica su estado desde la página de complementos de GLPI.

## Uso

1. Abre **Administración > Usuarios** y entra en la ficha del usuario correspondiente.
2. Selecciona la pestaña **Notas de entrega**.
3. Pulsa **Generar nota de entrega / salida / regreso**.
4. Selecciona el tipo de documento y marca los equipos que quieres incluir.
5. Pulsa **Generar vista / PDF**. Se abrirá el documento en otra pestaña.
6. Pulsa **Imprimir / Guardar como PDF** y elige una impresora o **Guardar como PDF** en el diálogo del navegador.

La lista incluye equipos asociados directamente al usuario que no estén eliminados y que estén clasificados explícitamente como auditables. Según los tipos de equipo instalados en GLPI, puede incluir computadoras, monitores, impresoras, equipos de red, teléfonos y periféricos.

## Personalización

- **Logo:** el plugin busca `logo.png` en `public/pics/logos/`. Si no existe, el documento se genera sin logo.
- **Identificación de la empresa:** el RIF y los textos legales se encuentran actualmente definidos en `front/note.php` y pueden ajustarse allí.
- **Diseño:** el formato de impresión, márgenes y estilos también se definen en `front/note.php`.

Después de personalizar, comprueba el documento desde la ficha de un usuario y revisa la vista previa de impresión.

## Alcance y limitaciones de esta versión

- El documento se basa en los datos actuales de los equipos asignados al usuario.
- El plugin no almacena actas ni historial de documentos generados.
- Los campos de firma son espacios para firma manuscrita; no se aplica firma electrónica.
- La salida puede ocupar más de una página si los equipos o sus datos no caben en una hoja.
- El logo y el RIF no se configuran desde la interfaz de GLPI.

## Historial de versiones

### 1.0.3

- Se eliminaron las columnas de inventario y estado de las tablas de selección y del PDF.
- Se compactó el diseño de impresión y se mantienen juntos el cierre y los espacios de firma.

### 1.0.2

- Se eliminaron las declaraciones duplicadas de las funciones de instalación y desinstalación para evitar un error fatal al cargar los hooks.

### 1.0.1

- Validación de permisos de lectura y envío del token CSRF.
- Compatibilidad de la URL del plugin cuando GLPI está instalado bajo un prefijo.
- Maquetación de impresión adaptable al contenido y compacta desde tres equipos.
- Enlace al repositorio GitHub en los metadatos del plugin.

### 1.0.0

- Primera versión publicable.
- Pestaña de generación de actas en fichas de usuario.
- Selección de equipos y generación de documentos de entrega, salida y devolución.
- Impresión y guardado como PDF desde el navegador.
