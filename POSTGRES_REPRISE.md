# PostgreSQL reprise rapide (si la conversation est terminee)

Contexte connu:
- Le service Windows postgresql-x64-18 est desactive volontairement.
- Le demarrage normal passe par la tache planifiee PostgreSQL18-DirectStart.

## 1) Verification rapide
Ouvrir PowerShell (admin recommande) puis:

```powershell
Get-ScheduledTask -TaskName PostgreSQL18-DirectStart | Select TaskName,State,LastRunTime,LastTaskResult
Get-NetTCPConnection -LocalPort 5432 -State Listen -ErrorAction SilentlyContinue | Select LocalAddress,LocalPort,OwningProcess
& "C:\Program Files\PostgreSQL\18\bin\pg_isready.exe" -h 127.0.0.1 -p 5432
```

Si tu vois "accepting/acceptation des connexions", c'est bon.

## 2) Redemarrage en 1 commande
Depuis la racine du projet:

```powershell
powershell -ExecutionPolicy Bypass -File .\scripts\postgresql-check-and-restart.ps1
```

Depuis n'importe quel dossier:

```powershell
powershell -ExecutionPolicy Bypass -File "C:\Users\a\suivi-textes-interministeriel\scripts\postgresql-check-and-restart.ps1"
```

Le script fait:
- check du port 5432 + pg_isready
- tentative via tache planifiee
- fallback en lancement direct postgres.exe
- ecrit un log dans `C:\ProgramData\PostgreSQL18-DirectStart\postgresql-check-and-restart.log`

## 3) Si ca ne repart pas
Executer ce bloc et conserver la sortie:

```powershell
Get-ScheduledTask -TaskName PostgreSQL18-DirectStart | Select *
Get-Content "C:\ProgramData\PostgreSQL18-DirectStart\postgresql-check-and-restart.log" -Tail 80
Get-WinEvent -FilterHashtable @{LogName='Application'; StartTime=(Get-Date).AddHours(-6)} |
  Where-Object { $_.ProviderName -match 'PostgreSQL|Application Error|Windows Error Reporting' -or $_.Message -match 'postgres|pg_ctl|ucrtbase|0xc0000409' } |
  Select-Object -First 40 TimeCreated,Id,ProviderName,Message
Get-ChildItem "C:\Program Files\PostgreSQL\18\data\log" -File | Sort LastWriteTime -Desc | Select -First 3 Name,LastWriteTime,Length
```

## 4) Backup immediate (des que la DB est UP)
Adapter USER et DBNAME:

```powershell
& "C:\Program Files\PostgreSQL\18\bin\pg_dump.exe" -h 127.0.0.1 -p 5432 -U USER -F c -d DBNAME -f "$env:USERPROFILE\Desktop\DBNAME-$(Get-Date -Format yyyyMMdd-HHmm).backup"
```
