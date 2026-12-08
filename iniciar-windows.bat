@echo off
title Agenda de Recarga - NAO FECHE esta janela
setlocal
set "PORTA=8080"
set "RAIZ=%~dp0"

rem Procura o PHP: pasta "php" do projeto, depois XAMPP, depois o PATH do Windows.
set "PHP="
if exist "%RAIZ%php\php.exe" set "PHP=%RAIZ%php\php.exe"
if not defined PHP if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe"
if not defined PHP for /f "delims=" %%i in ('where php.exe 2^>nul') do if not defined PHP set "PHP=%%i"
if not defined PHP goto sem_php

"%PHP%" -v >nul 2>&1
if not "%errorlevel%"=="0" goto php_quebrado

for %%i in ("%PHP%") do set "PHPDIR=%%~dpi"

echo.
echo  AGENDA DE RECARGA
echo  -----------------
echo  Neste computador:  http://127.0.0.1:%PORTA%/
echo.
echo  Para os usuarios, use um dos enderecos IPv4 abaixo seguido de :%PORTA%
echo  Exemplo: http://192.168.0.10:%PORTA%/
echo.
ipconfig | findstr /c:"IPv4"
echo.
echo  Deixe esta janela aberta. Para desligar o servidor, feche a janela.
echo.

start "" "http://127.0.0.1:%PORTA%/"

rem Se as extensoes ja estiverem ativas no php.ini, usa direto; senao, ativa aqui.
"%PHP%" -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('mbstring') ? 0 : 1);" >nul 2>&1
if errorlevel 1 goto com_extensoes
"%PHP%" -S 0.0.0.0:%PORTA% -t "%RAIZ%public"
goto fim

:com_extensoes
"%PHP%" -d "extension_dir=%PHPDIR%ext" -d extension=pdo_sqlite -d extension=mbstring -S 0.0.0.0:%PORTA% -t "%RAIZ%public"
goto fim

:sem_php
echo PHP nao encontrado. Veja o passo 1 do arquivo LEIA-ME.txt
goto fim

:php_quebrado
echo O PHP foi encontrado mas nao abriu. Instale o Visual C++ Redistributable x64:
echo https://aka.ms/vc14/vc_redist.x64.exe

:fim
echo.
echo O servidor parou. Se a porta %PORTA% ja estiver em uso, feche a outra janela da agenda.
pause
