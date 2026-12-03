@echo off
title 1 - ACTUALIZAR PROYECTO DESDE GITHUB
echo ============================================
echo   ACTUALIZANDO DESDE GITHUB (Rama develop)
echo ============================================
cd /d "%~dp0"
git pull origin develop
echo.
echo Actualizacion completada.
pause
