# Evaluación de Seguridad - Proyecto Consultorio Luz y Vida

Basado en el código fuente actual del frontend (Ionic/Angular) y la arquitectura planteada (Backend en PHP), a continuación, presento un análisis de **cómo el proyecto aborda los temas clave de seguridad** y **qué hace falta implementar o documentar** para cumplir a cabalidad con los requerimientos.

---

## 1. Principios de la Seguridad Informática (CIA: Confidencialidad, Integridad, Disponibilidad)

*   **¿Se cumple actualmente?** Parcialmente.
    *   **Confidencialidad:** Se manejan roles de usuario (Paciente, Médico, Administrador) y existen módulos aislados (`login`, `perfil-paciente`, `gestion-roles`).
    *   **Integridad:** Depende de las validaciones en Angular y de que el de PHP rechace datos malformados.
    *   **Disponibilidad:** Depende totalmente del servidor de despliegue donde se instale el backend PHP y la base de datos MySQL/MariaDB.
*   **¿Qué falta?** Documentar qué medidas de disponibilidad se están usando (Balanceadores de carga, servicios en la Nube, etc.) y asegurar que PHP valide absolutamente todos los campos, sin confiar únicamente en el *frontend*, para no romper la Integridad de la BD.

## 2. Seguridad en Redes (Segmentación, Protocolos Seguros, Firewalls)

*   **¿Se cumple actualmente?** No se evidencia en el repositorio del código. La herramienta actual es software.
*   **¿Qué falta?** Para cumplir totalmente, se debe configurar y documentar el entorno de producción (Servidor):
    *   **Protocolos Seguros:** Forzar estrictamente **HTTPS (TLS 1.2 o 1.3)** en el servidor PHP para que las credenciales de Ionic viajen encriptadas.
    *   **Firewalls y Segmentación:** En el servidor VPS o Cloud, bloquear puertos (solo dejar abierto 443 para HTTPS y 22 para SSH) utilizando `ufw` o `iptables`. Aislar la base de datos para que solo el backend pueda conectarse a ella (bloquear conexiones remotas TCP 3306).

## 3. Seguridad en Sistemas Operativos

*   **¿Se cumple actualmente?** Es un enfoque agnóstico al código actual.
*   **¿Qué falta?** Documentar cómo mantener seguro el sistema operativo del servidor PHP:
    *   Uso de Autenticación por llaves SSH para el servidor Linux, en vez de contraseñas de "root".
    *   Actualizaciones automáticas de parches de seguridad (ej. `unattended-upgrades` en Ubuntu).
    *   Aplicación de políticas de mínimo privilegio (el usuario que ejecuta Apache/Nginx o PHP-FPM no debe ser el usuario *root*).

## 4. Criptografía Básica (Cifrado Simétrico/Asimétrico, Hashing)

*   **¿Se cumple actualmente?** Asumiendo las buenas prácticas modernas, se cumple parcialmente en la lógica (Módulos de login).
*   **¿Qué falta?**
    *   **Hashing de contraseñas:** Garantizar que en los archivos `backend/*.php` las contraseñas se almacenen utilizando la función nativa `password_hash()` (algoritmo **Bcrypt** o **Argon2**) y nunca en texto plano o MD5.
    *   **Cifrado Asimétrico:** Asegurar la instalación de un **Certificado SSL/TLS** (como *Let's Encrypt*) para la interacción Cliente-Servidor.
    *   Mantener segura en `.env` la API KEY de Google Gemini (`@google/generative-ai`) para que no se filtre en texto plano en el repositorio (esto suele requerir intermediarios backend).

## 5. Seguridad Física y Lógica

*   **¿Se cumple actualmente?** Parcialmente.
    *   **Lógica:** Sí, el proyecto en código implementa roles en Ionic (Módulos de `gestion-login-usuarios`, `perfil-paciente`, `gestion-medicos` y permisos).
    *   **Física:** Si el servidor está en la Nube (AWS, Azure, DigitalOcean), se hereda la seguridad física del proveedor. Si es local, debe documentarse en dónde estará la computadora (servidor en sala bajo llave, control de acceso, cámaras).
*   **¿Qué falta?** Políticas de cierre de sesión por inactividad (borrado de Tokens JWT del lado de Ionic) y protección contra fuerza bruta en el PHP de Login (ej. bloquear IP tras 5 intentos fallidos).

## 6. Identificación y Mitigación de Vulnerabilidades

*   **¿Se cumple actualmente?** En el frontend Angular mitiga por defecto ataques _Cross-Site Scripting (XSS)_ porque neutraliza el HTML dinámico, pero el lado de PHP suele ser vulnerable.
*   **¿Qué falta?** 
    *   Implementar inyecciones preparadas **(Prepared Statements de PDO/MySQLi)** en el Backend para todas las variables y anular **Inyecciones SQL (SQLi)**.
    *   Auditar librerías: `npm run audit` detectará si las versiones de Angular, Capacitor y librerías secundarias en su archivo `package.json` tienen vulnerabilidades CVE publicadas.
    *   Añadir en el servidor **Encabezados CORS y CSP (Content Security Policy)** adecuados para mitigar ataques.

## 7. Copias de Seguridad y Recuperación Ante Desastres

*   **¿Se cumple actualmente?** El repositorio incluye el código y el esquema, pero no existen scripts ni mecanismos automáticos de respaldos.
*   **¿Qué falta?** Planear estrategias de respaldo para la base de datos de producción:
    *   Utilizar un script bash tipo `mysqldump` con `cron jobs` en el servidor para copias diarias a repositorios de almacenamiento de objetos como AWS S3 o un servidor secundario seguro.
    *   Un documento (Plan de Recuperación, o DRP) sobre qué hacer y en cuánto tiempo se restablecería el servicio ante un ataque tipo _Ransomware_.

## 8. Seguridad en Redes No Confiables e Inalámbricas

*   **¿Se cumple actualmente?** La App al ser en Ionic / Capacitor viaja con la persona. Una red de Café local o Inalámbrica pública es hostil.
*   **¿Qué falta?**
    *   Forzar por defecto HTTPS para las peticiones de las API REST.
    *   Configurar Capacidades del servidor Capacitor para utilizar **Certificate Pinning** (comprobación de que el certificado de la red es el del sistema y no un hombre-en-el-medio o **Man In The Middle MITM** falsificando el hotspot del café).

## 9. Herramientas de Monitoreo y Análisis

*   **¿Se cumple actualmente?** El proyecto tiene `reportes-bot/` pero eso solo monitorea las analíticas de usabilidad del chatbot Gemini, NO audita la seguridad.
*   **¿Qué falta?** Implementar un sistema de registro y monitoreo (Logging y SIEM):
    *   Llevar logs detallados con PHP de quién inicia sesión desde qué dirección IP (`access.log`, tablas de auditoría de BD).
    *   Detectar comportamientos anómalos: Herramientas como Fail2Ban en el sistema para escanear ingresos web caídos y banear atacantes automáticos. 

---

### Conclusión general
El proyecto está dotado de la lógica correcta (Módulos de login, roles) pero carece de varias políticas o configuraciones que **deben ejecutarse externamente al código fuente del proyecto**: certificados en el servidor, copias de seguridad de la BD, prepared statements y políticas TLS. 

**Deberás implementar estas medidas en tu Backend PHP o tu Servidor/VPS** (y documentarlo) para que sea robusto en cualquier evaluación técnica de grado informático.
