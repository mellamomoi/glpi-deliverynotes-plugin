# deliverynotes

Plugin para **GLPI** orientado a generar notas formales en PDF a partir de los activos asignados a un usuario, permitiendo distinguir operaciones como entrega, cambio de equipo y regreso o devolución.

## Objetivo

Ofrecer un flujo documental separado del exportador genérico de fichas de GLPI para emitir comprobantes operativos con:

- Selección del tipo de movimiento (entrega, cambio de equipo o regreso/devolución).
- Datos del usuario receptor o solicitante y del responsable del trámite.
- Tabla de activos asignados con información clave de control (tipo, nombre/modelo, serial, inventario y estado).
- Espacios de conformidad, observaciones y firmas.

## Estructura prevista

```text
deliverynotes/
├── front/          # Endpoints de formulario y generación de salida PDF
├── inc/            # Clases y lógica de consulta de activos y construcción del documento
├── locales/        # Archivos de traducción
├── templates/      # Plantillas de presentación HTML / PDF
├── hook.php        # Integración con hooks y acciones de GLPI
├── setup.php       # Metadatos, versión, compatibilidad e instalación del plugin
└── README.md
```
