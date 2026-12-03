@echo off
title 2 - SUBIR CAMBIOS A GITHUB
echo ============================================
echo   SUBIENDO CAMBIOS A GITHUB (Rama develop)
echo ============================================
cd /d "%~dp0"
git status
echo.
set /p MSG="Escribe el mensaje del commit (o presiona Enter para 'Actualizacion'): "
if "%MSG%"=="" set MSG=Actualizacion
git add .
git commit -m "%MSG%"
git push origin develop
echo.
echo Subida completada.
pause
