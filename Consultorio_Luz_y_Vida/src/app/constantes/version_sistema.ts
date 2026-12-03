/**
 * Configuración Centralizada de Versión del Sistema
 * Consultorio Médico Luz y Vida
 *
 * Cada vez que se implemente una mejora, cambio o corrección,
 * incrementa la versión en este archivo.
 *
 * Se refleja automáticamente en:
 * 1. El badge flotante global de todas las pantallas de la aplicación.
 * 2. La ventana de información de versión y control de caché.
 * 3. La detección automática de actualizaciones del navegador.
 */

export interface VersionSistema {
  version: string;             // Número de versión semántica (ej. '2.5.1')
  etiqueta: string;            // Etiqueta visual para la UI (ej. 'v2.5.1')
  fechaCompilacion: string;    // Fecha y hora del despliegue (ej. '02/10/2026 - 10:20')
  compilacion: string;         // Identificador único de build (ej. '20261002.1')
  descripcion: string;         // Resumen de las últimas mejoras implementadas
  entorno: string;             // 'Producción' | 'Desarrollo'
}

export const VERSION_SISTEMA_ACTUAL: VersionSistema = {
  version: '2.5.2',
  etiqueta: 'v2.5.2',
  fechaCompilacion: '03/12/2026 - 10:55',
  compilacion: '20261203.1',
  descripcion: 'Seguridad: credenciales de base de datos migradas a .env y scripts de sincronización GitHub',
  entorno: 'Producción'
};
