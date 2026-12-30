# Tâche Windows « PME-Online planificateur » : chaque minute, sans fenêtre, sous votre compte. Sans droits administrateur.
#   powershell -ExecutionPolicy Bypass -File planifier-windows.ps1            (ajoute ou remplace)
#   powershell -ExecutionPolicy Bypass -File planifier-windows.ps1 -Retirer
param([switch]$Retirer, [string]$Php = 'C:\wamp64\bin\php\php8.3.28\php-win.exe')
$ErrorActionPreference = 'Stop'; $nom = 'PME-Online planificateur'
if ($Retirer) { Unregister-ScheduledTask -TaskName $nom -Confirm:$false; "Tache retiree."; return }
if (-not (Test-Path $Php)) { throw "PHP introuvable : $Php" }
$action = New-ScheduledTaskAction -Execute $Php -Argument "-d xdebug.mode=off `"$PSScriptRoot\planificateur.php`"" -WorkingDirectory $PSScriptRoot
$quand = New-ScheduledTaskTrigger -Once -At (Get-Date).Date -RepetitionInterval (New-TimeSpan -Minutes 1)
$regles = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Minutes 5) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -StartWhenAvailable
Register-ScheduledTask -TaskName $nom -Action $action -Trigger $quand -Settings $regles -Description 'Courriels, analyse des pieces, echeances et controle des API de PME-Online (local).' -Force | Out-Null
"Tache en place : $nom"
