@echo off
title QuickPark - Supervision et Reservation de Parking
echo ========================================================
echo   Lancement de QuickPark - http://127.0.0.1:8000
echo ========================================================
echo.

set PHP_BIN=%LOCALAPPDATA%\Programs\php\php.exe
if not exist "%PHP_BIN%" (
    where php >nul 2>nul
    if %errorlevel% equ 0 (
        set PHP_BIN=php
    ) else (
        echo [ERREUR] PHP n'a pas ete trouve dans le systeme.
        pause
        exit /b 1
    )
)

echo Ouverture dans le navigateur par defaut...
start http://127.0.0.1:8000
echo Serveur actif sur http://127.0.0.1:8000 (Fermez cette fenetre pour arreter)
"%PHP_BIN%" -S 127.0.0.1:8000
