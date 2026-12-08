@echo off
setlocal
set "RAIZ=%~dp0"
set "PHP="
if exist "%RAIZ%php\php.exe" set "PHP=%RAIZ%php\php.exe"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP for /f "delims=" %%i in ('where php.exe 2^>nul') do if not defined PHP set "PHP=%%i"
if not defined PHP goto sem_php

for %%i in ("%PHP%") do set "PHPDIR=%%~dpi"
"%PHP%" -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('mbstring') ? 0 : 1);" >nul 2>&1
if errorlevel 1 goto com_extensoes
"%PHP%" "%RAIZ%ferramentas\redefinir-senha-admin.php"
goto fim

:com_extensoes
"%PHP%" -d "extension_dir=%PHPDIR%ext" -d extension=pdo_sqlite -d extension=mbstring "%RAIZ%ferramentas\redefinir-senha-admin.php"
goto fim

:sem_php
echo PHP nao encontrado. Veja o passo 1 do arquivo LEIA-ME.txt

:fim
pause
