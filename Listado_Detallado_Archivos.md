# Descripción Detallada de Archivos (Proyecto Consultorio Luz y Vida)

Este documento enumera cada carpeta del sistema Ionic (`src/app`) y explica de manera básica el propósito de cada uno de sus archivos html, scss, ts, y componentes de configuración.

---

## 📁 Carpeta Raíz: `app/` (Archivos Globales)
Contiene la inicialización de toda la aplicación:
- **`app-routing.module.ts`**: **Archivo de Rutas.** Define las URLs internas y hacia qué páginas o componentes (como `/login` o `/home`) navega el usuario.
- **`app.component.html`**: **Archivo de Vista Estructura.** Define el armazón principal de la app, donde se pone el menú lateral y el contenedor dinámico de las páginas.
- **`app.component.scss`**: **Archivo de Estilos.** Define estilos CSS globales que se aplican a toda la aplicación.
- **`app.component.spec.ts`**: **Archivo de Pruebas Unitarias.** Código base para realizar pruebas automáticas técnicas para asegurar que el componente raíz no tiene errores.
- **`app.component.ts`**: **Archivo Controlador (Lógica).** Clase principal que inicializa la aplicación global.
- **`app.module.ts`**: **Archivo de Empaquetado.** Registra y agrupa los módulos, librerías globales (como para comunicarse con PHP) necesarias para que la app arranque.

---

*(Nota: En Ionic, cada carpeta de pantalla repite el mismo patrón de 6 archivos. A continuación se desglosan los de tu proyecto de manera personalizada).*

## 📁 Carpeta `chatbot/`
Contiene la vista y comunicación con la inteligencia artificial:
- **`chatbot-routing.module.ts`**: **Archivo de Rutas.** Maneja la ruta de navegación para entrar al chat.
- **`chatbot.module.ts`**: **Archivo de Empaquetado.** Importa las dependencias necesarias para cargar la interfaz del chat.
- **`chatbot.page.html`**: **Archivo de Vista Estructura.** Contiene el diseño visual, es decir, las burbujas de texto, los rectángulos de mensajes y el teclado de envío de consulta.
- **`chatbot.page.scss`**: **Archivo de Estilos.** Estilos particulares, como el color azul de tus mensajes y el color gris de las respuestas de Gemini.
- **`chatbot.page.spec.ts`**: **Archivo de Pruebas Unitarias.** Asegura que la pantalla del chatbot compile sin errores internos en controles de calidad.
- **`chatbot.page.ts`**: **Archivo Controlador (Lógica).** Código pesado: Recibe el texto escrito, llama al API de `@google/generative-ai` y plasma la variable de respuesta de vuelta en la pantalla HTML.

## 📁 Carpeta `agendar-cita/`
- **`agendar-cita-routing.module.ts`**: **Archivo de Rutas.** Configura la ruta web/app hacia el agendamiento.
- **`agendar-cita.module.ts`**: **Archivo de Empaquetado.** Agrupa lógicamente los elementos HTML nativos para este módulo.
- **`agendar-cita.page.html`**: **Archivo de Vista.** Esqueleto visual de los formularios de fecha, listas de doctores, y botón de finalizar reserva.
- **`agendar-cita.page.scss`**: **Archivo de Estilos.** Embellece el calendario visual y el color del botón principal.
- **`agendar-cita.page.spec.ts`**: **Archivo de Pruebas Unitarias.** Para testeos automáticos de componentes Ionic.
- **`agendar-cita.page.ts`**: **Archivo Controlador.** Descarga los horarios disponibles vía JSON desde el backend. Toma la fecha escogida por el usuario y la empuja a la base de datos para guardar su cita.

## 📁 Carpeta `login/` y `login-paciente/`
- **`login-routing.module.ts` / `login-paciente-routing.module.ts`**: **Archivo de Rutas.** 
- **`login.module.ts` / `login-paciente.module.ts`**: **Archivo de Empaquetado.**
- **`login.page.html` / `login-paciente.page.html`**: **Archivo de Vista Estructura.** Contiene el formulario (Cajas de texto de Email y Contraseña) e imágenes (logotipo del consultorio Luz y Vida) de la pantalla de bienvenida.
- **`login.page.scss` / `login-paciente.page.scss`**: **Archivo de Estilos.** Detalles estéticos como bordes redondeados y fondos de pantalla del inicio de sesión.
- **`login.page.spec.ts` / `login-paciente.page.spec.ts`**: **Archivo de Pruebas Unitarias.**
- **`login.page.ts` / `login-paciente.page.ts`**: **Archivo Controlador.** Agarra las cajas de texto, las envía al Auth Service, y responde si las credenciales existen para cambiar de vista hacia el inicio.

## 📁 Carpeta `historial-citas-paciente/` y `mis-consultas-paciente/`
- **`*-routing.module.ts`**: **Archivo de Rutas.**
- **`*.module.ts`**: **Archivo de Empaquetado.**
- **`*.page.html`**: **Archivo de Vista Estructura.** Tablas HTML o listas en tarjetas (Cards) diseñadas para mostrar la lista secuencial de días, médicos asigandos y estatus de las citas.
- **`*.page.scss`**: **Archivo de Estilos.** Color rojo para citas canceladas, o verde para citas cumplidas, y separaciones de listas.
- **`*.page.spec.ts`**: **Archivo de Pruebas Unitarias.** 
- **`*.page.ts`**: **Archivo Controlador.** Consulta el servicio `CitasService` pasando el ID del paciente como filtro, recoge los datos devueltos del servidor PHP y llena un arreglo para imprimir la tabla en el HTML.

## 📁 Carpeta `consultas-medico/` y `crear-cita-medico/`
- **`*-routing.module.ts`**: **Archivo de Rutas.** 
- **`*.module.ts`**: **Archivo de Empaquetado.** 
- **`*.page.html`**: **Archivo de Vista Estructura.** Diseño donde se visualiza la "orden del día", o el formulario propio de emergencias del especialista.
- **`*.page.scss`**: **Archivo de Estilos.** Estilización del listado local y el calendario.
- **`*.page.spec.ts`**: **Archivo de Pruebas Unitarias.** 
- **`*.page.ts`**: **Archivo Controlador.** Descarga la agenda que corresponde a ese día para ese médico logueado. Si atiende, empuja la creación del diagnóstico escrito a la base de datos (PHP).

## 📁 Carpeta `gestion-disponibilidad-medico/` e `gestion-disponibilidad-admin/`
- **`*-routing.module.ts`**: **Rutas de Disponibilidad.**
- **`*.module.ts`**: **Empaquetado Angular.**
- **`*.page.html`**: **Vista:** Checkboxes (casillas) para elegir días de la semana y horas (08:00 AM, etc.).
- **`*.page.scss`**: **Estilos:** Diseño claro para evitar equivocaciones en asignación horaria.
- **`*.page.spec.ts`**: **Pruebas.**
- **`*.page.ts`**: **Lógica.** Recoge y graba en el backend las horas laborales donde un paciente podrá o NO podrá hacer una reserva, controlando vacaciones.

## 📁 Carpetas Administrativas (`gestion-citas-admin/`, `gestion-medicos/`, `gestion-login-usuarios/`)
- Mismo patrón repetitivo: Tienen sus **Routing Modules** (URL), **Modules** (Librerías), **HTML** (Tablas masivas de datos para listar usuarios o anular citas globalmente), **SCSS** (Estilos administrativos puros), **Spec** (Validación de errores), y sus componentes **Typescript (.ts)** que actúan como directores, haciendo uso de sentencias Crud (Selects, Inserts, Updates, Deletes en PHP) pero con privilegios altos.

## 📁 Carpeta `services/`
A diferencia de las demás, estas NO tienen pantallas (`no hay .html ni .scss`).
- **`*.service.ts`**: Son los conectores (Puentes). Agarran requerimientos desde otros `*.ts` (ej. login.ts) y son los que físicamente ejecutan el HttpClient de Angular mandando el POST/GET invisible directamente hacia el archivo `.php` de tu servidor en XAMPP o Hosting. Son el punto más vital de interconexión (Frontend -> Backend).
