@echo off
chcp 65001 >nul
title Angebots-Programm – Premium Umzüge
cd /d "%~dp0"

where python >nul 2>nul
if %errorlevel%==0 (
  python start.py
) else (
  where py >nul 2>nul
  if %errorlevel%==0 (
    py start.py
  ) else (
    echo.
    echo Python wurde nicht gefunden.
    echo Bitte Python 3 installieren: https://www.python.org/downloads/
    echo Wichtig: bei der Installation "Add Python to PATH" anhaekeln.
    echo.
    pause
  )
)
