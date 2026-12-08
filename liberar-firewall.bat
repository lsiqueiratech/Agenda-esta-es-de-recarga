@echo off
rem Libera a porta 8080 no Firewall do Windows, somente para a rede local.
rem Clique com o botao direito e escolha "Executar como administrador".

net session >nul 2>&1
if errorlevel 1 goto sem_permissao

netsh advfirewall firewall delete rule name="Agenda de Recarga" >nul 2>&1
netsh advfirewall firewall add rule name="Agenda de Recarga" dir=in action=allow protocol=TCP localport=8080 profile=private,domain remoteip=localsubnet
if errorlevel 1 goto falhou
echo.
echo Pronto. Confira se sua rede esta marcada como "Privada" no Windows.
goto fim

:sem_permissao
echo Execute este arquivo como administrador:
echo botao direito no arquivo, depois "Executar como administrador".
goto fim

:falhou
echo Nao foi possivel criar a regra.

:fim
pause
