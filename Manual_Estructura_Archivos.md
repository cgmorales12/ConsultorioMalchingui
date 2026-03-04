# Manual de Estructura de Archivos y Procesos - Consultorio Luz y Vida

Este documento detalla la función y los procesos que ejecuta cada uno de los archivos y directorios principales del sistema para facilitar su comprensión, mantenimiento y despliegue.

---

## 1. Archivos de Configuración Raíz (Directorio Principal)

Estos archivos determinan cómo se construye la aplicación, qué librerías necesita y cómo interactúa con dispositivos móviles.

- `package.json` / `package-lock.json`: Administran y listan las dependencias del proyecto. Aquí se especifican versiones exactas de las librerías instaladas mediante NPM (Angular, Ionic, Capacitor, Gemini).
- `angular.json`: Contiene la configuración global del compilador de Angular, sirviendo como mapa donde se declaran los estilos (CSS/SCSS) globales, librerías estáticas y opciones de construcción del entorno (desarrollo/producción).
- `capacitor.config.ts`: Define la configuración vital para transformar y empaquetar la aplicación web a plataformas móviles nativas (Android/iOS). Incluye el ID único del paquete de la app, el nombre de la app y la carpeta de construcción (como `www/`).
- `ionic.config.json`: Es el archivo de enlace entre la herramienta de consola de comandos (CLI) de Ionic y el tipo de framework utilizado.
- `tsconfig.json` / `tsconfig.app.json`: Definen las reglas estáticas y el grado de severidad del compilador de TypeScript sobre todo el proyecto.

---

## 2. Código Fuente Principal (Frontend): Directorio `src/app/`

Esta carpeta contiene el código fuente modularizado que visualiza y maneja el comportamiento en el dispositivo del cliente.

### 2.1 Archivos Globales
- `app.component.ts` / `html` / `scss`: Es el componente raíz contenedor de toda la interfaz gráfica.
- `app.module.ts`: Archivo orquestador. Registra y conecta globalmente todos los componentes, módulos principales y servicios API para que Angular arranque correctamente.
- `app-routing.module.ts`: Gestiona las rutas y la navegación. Vincula URLs ingresadas (ej. `/login`) con el componente visual a cargar en pantalla. Funciona mayormente diferiendo módulos bajo demanda (Lazy Loading) para mejorar el rendimiento.

### 2.2 Módulos de Acceso e Identidad (Autenticación)
- `login/`: Lógica general de autenticación donde los médicos y administradores ingresan usuario y contraseña. El proceso consulta al backend la validez de las credenciales.
- `login-paciente/`: Flujo específico y vista separada para la autenticación de usuarios de tipo paciente, con estilos amigables.
- `registro-paciente/`: Recopila en un formulario datos (nombre, cédula, correo, password), los empaqueta, y los envía como proceso al registro de la base de datos por primera vez.
- `gestion-login-usuarios/`: Proceso de seguridad para el administrador, permitiendo restablecimiento manual de contraseñas de cualquier persona, inhabilitación temporal de cuentas o modificación de accesos.
- `perfil-paciente/`: Proceso de actualización individual de información personal y de contacto, previniendo incoherencias con notificaciones.

### 2.3 Módulos de Operación de Pacientes
- `agendar-cita/`: Motor de reservas del lado del cliente. Cruza fechas libres recibidas de horarios de médicos habilitados contra las solicitudes y especialidades, mandando a grabar el espacio.
- `historial-citas-paciente/`: Proceso de petición GET al backend para renderizar la colección cronológica de las citas previas de dicho paciente incluyendo el doctor y el estado.
- `mis-consultas-paciente/`: Recaba detalles finales redactados y diagnosticados por el profesional de salud y los brinda al paciente como consulta (ej: Recetas, notas).

### 2.4 Módulos de Operación Médica
- `consultas-medico/`: Inicia cargando la agenda del día. Proporciona la interfaz requerida por el especialista para escribir el reporte médico tras la atención.
- `crear-cita-medico/`: Proceso para que el médico force de forma manual en su calendario una cita emergente, evadiendo restricciones visuales generales y enviando la reserva directa.
- `gestion-disponibilidad-medico/`: Envía un arreglo iterado de los días y los bloques de horarios (ej. Lunes a Jueves de 08:00 - 13:00) en el que el médico activará su calendario de atención a reservas.

### 2.5 Módulos Administrativos Centrales
- `gestion-medicos/`: Procesos CRUD (Crear, Leer, Modificar, Eliminar) interactuando con la tabla de `Médicos`. Permite dar de alta nuevo personal junto con sus especializaciones clínicas.
- `gestion-citas-admin/`: Componente centralizado donde un rol de administrador lista el flujo de caja/operativo de atenciones y posee el proceso de anular masivamente o modificar citas erróneas.
- `gestion-disponibilidad-admin/`: Proceso general sobre las agendas de terceros. Fuerza de manera imperativa bloqueos de horarios en días festivos o pausas masivas.

### 2.6 Módulos de Experiencia (IA)
- `chatbot/`: Envía flujos de texto de los usuarios (`prompts`) en tiempo real hacia la API de Google Gemini implementada y devuelve un hilo de conversación asistida en formato amigable.
- `reportes-bot/`: Tabula métricas que cuantifican qué tantas veces interactuaron los pacientes con la Inteligencia artificial y posibles fallos detectados.

### 2.7 Servicios Lógicos (`src/app/services/`)
- Múltiples clases inyectables `.ts` de tipo *Provider*. Estos archivos carecen de vistas (HTML), son el motor de peticiones HTTP (haciendo uso del `HttpClientModule` de Angular). Son los encargados de transformar objetos de la pantalla y postearlos por JSON a los archivos PHP del servidor para que sean procesados. Retornan observables.

---

## 3. Servidor y Persistencia (Backend): Directorio `backend/`

El cerebro del procesamiento de datos en el servidor, utilizando **PHP**.

- **Archivos `.php` por tabla o modelo**: Actúan como endpoints (Puertos de acceso a funciones). Escuchan las peticiones que llegan desde los Servicios del frontend (`services/`). Abren una conexión a la Base de Datos, previenen inyecciones, ejecutan procesos lógicos en SQL (Validar, Insertar o Consultar Citas) y encriptan un mensaje de vuelta (Status + JSON de los datos pedidos).
- `copy_php.bat`: Proceso temporal en forma de script por lotes (.bat) programado en Windows. Copia instantáneamente todos los cambios realizados en los archivos `backend/*.php` directamente a la ruta local donde habita el gestor del servidor local de desarrollo (por lo regular un Apache bajo `htdocs` en XAMPP o WWW en WAMP), facilitando la actualización inmediata en desarrollo.
