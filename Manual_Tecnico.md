# Manual Técnico - Consultorio Luz y Vida

## 1. Introducción
El presente documento tiene como objetivo describir la arquitectura, tecnologías y estructura del proyecto **Consultorio Luz y Vida**, un sistema de gestión de citas médicas desarrollado con Ionic y Angular. 

## 2. Arquitectura del Sistema
El sistema sigue una arquitectura cliente-servidor:
- **Frontend (Cliente):** Aplicación híbrida desarrollada con **Ionic Framework v8** y **Angular v20**. Esta aplicación está diseñada para funcionar tanto en dispositivos móviles como en navegadores web.
- **Backend (Servidor):** API REST desarrollada en **PHP** (ubicada en la carpeta `backend/`) que maneja la lógica de negocio y la persistencia de datos con la base de datos.
- **Base de Datos:** Se emplea un sistema gestor de base de datos relacional (típicamente MySQL/MariaDB en entornos PHP) que almacena usuarios, médicos, citas y configuraciones del chatbot.

## 3. Tecnologías y Librerías Utilizadas
Las principales dependencias del proyecto (`package.json`) son:
- **Core de la App:** `@ionic/angular` (^8.0.0), `@angular/core` (^20.0.0).
- **Compilador / Empaquetador:** Capacitor (`@capacitor/core` 7.4.4) para acceso a hardware nativo en dispositivos móviles.
- **Inteligencia Artificial:** `@google/generative-ai` (^0.24.1) usado para la funcionalidad del asistente virtual (ChatBot).
- **Otras utilidades:** `date-fns` para la manipulación y formateo de fechas, `ionicons` para la biblioteca de íconos.

## 4. Estructura del Proyecto (Frontend)
El código fuente principal se encuentra en el directorio `src/app/`, el cual está modularizado por roles y funcionalidades:

### 4.1 Módulos Compartidos
- `home/`: Página principal de aterrizaje (Landing Page) para los usuarios no autenticados.
- `login/`: Módulo general de acceso al sistema (probablemente para médicos y administradores).
- `login-paciente/`, `registro-paciente/`: Módulos específicos para autenticación y registro de los pacientes.
- `services/`: Carpeta que contiene los servicios Injectables de Angular, responsables de realizar las peticiones HTTP (API REST a PHP) y almacenar estados globales.
- `chatbot/`: Componente de inteligencia artificial conectado a la API de Google Gemini para interacción con los pacientes.

### 4.2 Módulos del Paciente
- `agendar-cita/`: Interfaz para buscar disponibilidad y reservar turnos médicos.
- `historial-citas-paciente/`: Vista para que el paciente revise las citas que ha tenido en el consultorio.
- `mis-consultas-paciente/`: Apartado posiblemente relacionado con atenciones previas, diagnósticos o recetas recibidas.
- `perfil-paciente/`: Gestión de datos personales del paciente.

### 4.3 Módulos del Médico
- `consultas-medico/`: Vista donde el médico lista a los pacientes del día y registra el resultado de la cita.
- `crear-cita-medico/`: Interfaz para que el médico pueda crear citas en su propio calendario o reprogramarlas.
- `gestion-disponibilidad-medico/`: Control de los horarios en los que el experto está disponible para recibir pacientes.

### 4.4 Módulos de Administración
- `gestion-citas-admin/`: Panel para supervisar, editar o cancelar todas las citas del centro médico de manera global.
- `gestion-disponibilidad-admin/`: Control maestro de los horarios de todos los doctores.
- `gestion-login-usuarios/`: Módulo de seguridad, creación, edición de contraseñas y permisos del personal.
- `gestion-medicos/`: Altas, bajas y modificaciones del staff médico.
- `reportes-bot/`: Tablero para consultar registros de uso o métricas arrojadas por las interacciones del bot de Gemini.

## 5. Compilación y Despliegue
Para correr el entorno de desarrollo:
1. Instalar dependencias: `npm install`
2. Levantar el frontend: `ionic serve` o `ng serve`
3. Backend: Se requiere un servidor web (XAMPP/WAMP/LAMP o Docker) apuntando al directorio `backend/`. El script `copy_php.bat` se utiliza para automatizar sincronizaciones locales hacia la carpeta servida de PHP.

Para empaquetar en dispositivos móviles se emplea Capacitor:
```bash
npx cap sync
npx cap open android # o ios
```

## 6. Seguridad
- La comunicación entre el Front y el Back se hace a través de tokens o sesiones manejadas desde `services/`.
- Las llaves de APIs (ej. Gemini) deben mantenerse en ambientes seguros y no exponerse a repositorios públicos.
