# Notas para compilar en PC de la casa (y restaurar en laptop de oficina)

1. Al abrir el proyecto en la **PC de la casa**, ejecuta `1_ACTUALIZAR.bat` (o `git pull origin develop`) para descargar los últimos cambios (`v2.5.2`, `.env`, etc.).
2. Ejecuta `npm install` (si hace falta) y luego `npm run build` para compilar el frontend (`www/`) con la nueva versión `v2.5.2`.
3. Genera `www.zip` y `backend.zip` para subir a InfinityFree.
4. *(Opcional para la laptop de oficina)*: Si deseas compilar también desde la laptop de oficina sin instalar Node.js globalmente, copia la carpeta `node_modules` desde la PC de la casa hacia la laptop de oficina y usa `Start-Process` con `Antigravity IDE.exe` y `compilar_ng.js`.
