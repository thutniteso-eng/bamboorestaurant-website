Option Explicit
Dim WshShell, fso, rootDir, phpExe, scriptFile

Set WshShell = CreateObject("WScript.Shell")
Set fso = CreateObject("Scripting.FileSystemObject")

rootDir = "D:\laragon\www\tastyigniter"
phpExe = "D:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe"
scriptFile = rootDir & "\bamboo-printer-relay.php"

If Not fso.FileExists(phpExe) Then
    phpExe = "php"
End If

WshShell.CurrentDirectory = rootDir
WshShell.Run """" & phpExe & """ """ & scriptFile & """", 0, False

Set WshShell = Nothing
Set fso = Nothing
