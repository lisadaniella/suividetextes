param(
    [string]$ServiceName = "postgresql-x64-18",
    [string]$TaskName = "PostgreSQL18-DirectStart",
    [string]$PgBin = "C:\Program Files\PostgreSQL\18\bin\pg_isready.exe",
    [string]$PostgresExe = "C:\Program Files\PostgreSQL\18\bin\postgres.exe",
    [string]$DataDir = "C:\Program Files\PostgreSQL\18\data",
    [string]$LogDir = "C:\ProgramData\PostgreSQL18-DirectStart",
    [int]$Port = 5432,
    [int]$WaitSeconds = 10
)

$CurrentUser = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
$IsSystemAccount = $CurrentUser -eq "NT AUTHORITY\SYSTEM"

function Write-Log {
    param(
        [string]$Message,
        [string]$Level = "INFO"
    )

    $line = "[$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')] [$Level] $Message"
    Write-Host $line
    Add-Content -Path $script:LogFile -Value $line
}

function Test-PgReady {
    if (-not (Test-Path $PgBin)) {
        Write-Log "pg_isready not found: $PgBin" "ERROR"
        return $false
    }

    $result = & $PgBin -h 127.0.0.1 -p $Port 2>&1
    if ($result) {
        $result | ForEach-Object { Write-Log $_ }
    }

    return ($LASTEXITCODE -eq 0)
}

function Show-Listener {
    $listeners = Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue |
        Select-Object LocalAddress, LocalPort, OwningProcess

    if ($listeners) {
        $listeners | ForEach-Object {
            Write-Log ("Listener {0}:{1} pid={2}" -f $_.LocalAddress, $_.LocalPort, $_.OwningProcess)
        }
        return
    }

    Write-Log "No process is listening on port $Port."
}

function Start-PostgresService {
    param([string]$Name)

    $service = Get-Service -Name $Name -ErrorAction SilentlyContinue
    if (-not $service) {
        Write-Log "Service not found: $Name" "WARN"
        return
    }

    Write-Log "Service status name=$Name status=$($service.Status) startType=$($service.StartType)"

    if ($service.Status -eq "Running") {
        Write-Log "Service $Name is already running."
        return
    }

    if ($service.StartType -eq "Disabled") {
        Write-Log "Service $Name is disabled. Enable it as admin: sc.exe config $Name start= auto" "WARN"
        return
    }

    Write-Log "Trying Start-Service $Name"
    try {
        Start-Service -Name $Name -ErrorAction Stop
    }
    catch {
        Write-Log "Start-Service failed for ${Name}: $($_.Exception.Message)" "WARN"
    }
}

if (-not (Test-Path $LogDir)) {
    New-Item -ItemType Directory -Path $LogDir -Force | Out-Null
}

$script:LogFile = Join-Path $LogDir "postgresql-check-and-restart.log"
Write-Log "== PostgreSQL quick check =="
Write-Log "Context user=$CurrentUser service=$ServiceName task=$TaskName port=$Port wait=${WaitSeconds}s"
Show-Listener

if (Test-PgReady) {
    Write-Log "PostgreSQL is already up."
    exit 0
}

Start-PostgresService -Name $ServiceName
Start-Sleep -Seconds $WaitSeconds
Show-Listener

if (Test-PgReady) {
    Write-Log "PostgreSQL started after service phase."
    exit 0
}

if ($IsSystemAccount) {
    Write-Log "Running under SYSTEM. Skipping Start-ScheduledTask to avoid task recursion."
}
else {
    Write-Log "PostgreSQL not ready. Trying scheduled task: $TaskName"
    try {
        Start-ScheduledTask -TaskName $TaskName -ErrorAction Stop
    }
    catch {
        Write-Log "Cannot start scheduled task ($TaskName): $($_.Exception.Message)" "WARN"
    }
}

Start-Sleep -Seconds $WaitSeconds
Show-Listener

if (Test-PgReady) {
    Write-Log "PostgreSQL started after task phase."
    exit 0
}

Write-Log "Task phase did not bring PostgreSQL up. Trying direct postgres.exe start..." "WARN"
if (-not (Test-Path $PostgresExe)) {
    Write-Log "postgres.exe not found: $PostgresExe" "ERROR"
    exit 2
}

if (-not (Test-Path $DataDir)) {
    Write-Log "Data directory not found: $DataDir" "ERROR"
    exit 3
}

Start-Process -FilePath $PostgresExe -ArgumentList "-D `"$DataDir`"" -WindowStyle Hidden
Start-Sleep -Seconds $WaitSeconds
Show-Listener

if (Test-PgReady) {
    Write-Log "PostgreSQL started by direct process launch."
    exit 0
}

Write-Log "PostgreSQL is still down. Run advanced diagnostics from the runbook." "ERROR"
exit 1
