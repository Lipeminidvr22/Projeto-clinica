@echo off
set PASTA=%~dp0
set PHP=%PASTA%..\..\php\php.exe

if not exist "%PHP%" (
  echo Nao encontrei o PHP em %PHP%
  echo Abra este arquivo no Bloco de Notas e corrija a linha "set PHP=".
  pause
  exit /b 1
)

schtasks /create /f /tn "SGA Backup" /sc hourly /mo 2 /tr "\"%PHP%\" \"%PASTA%backup.php\""
echo.
echo Pronto! O backup vai rodar a cada 2 horas. Testando agora...
"%PHP%" "%PASTA%backup.php"
pause
