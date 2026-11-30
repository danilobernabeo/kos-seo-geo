# Ambiente di lavoro KOS SEO/GEO per PowerShell (Windows di Danilo).
# Si carica dal profilo di PowerShell con:  . "C:\Users\danil\progetti\kos-seo-geo\repo\scripts\windows\ambiente-kos.ps1"
# Nessun segreto in questo file: la password dello stage sta cifrata (DPAPI, legata al tuo utente Windows)
# in %LOCALAPPDATA%\kos-seo-geo, fuori dal repository.

$global:R = "C:\Users\danil\progetti\kos-seo-geo\repo"

$chiave    = "$env:USERPROFILE\.ssh\modxcloud-2026"
$pageant   = "C:\Program Files\PuTTY\pageant.exe"
$fileAuth  = "$env:LOCALAPPDATA\kos-seo-geo\auth-stage.xml"
$global:FileAuthKos = $fileAuth

# 1. Pageant di PuTTY (HeidiSQL, FileZilla, WinSCP): avvia quello giusto se non gira.
$p = Get-Process pageant -ErrorAction SilentlyContinue
if (-not $p) {
    if (Test-Path "$chiave.ppk") { Start-Process $pageant -ArgumentList "`"$chiave.ppk`"" }
} elseif ($p | Where-Object { $_.Path -and $_.Path -ne $pageant }) {
    Write-Host "Attenzione: gira un Pageant diverso da $pageant (chiudilo e riapri PowerShell)." -ForegroundColor Yellow
}

# 2. Agente OpenSSH (ssh e scp dei rilasci): la chiave resta nell'agente anche dopo il riavvio.
$sa = Get-Service ssh-agent -ErrorAction SilentlyContinue
if ($sa -and $sa.Status -eq 'Running') {
    ssh-add -l *> $null
    if ($LASTEXITCODE -eq 1 -and (Test-Path $chiave)) { ssh-add $chiave }
} else {
    Write-Host "ssh-agent non attivo: ssh chiedera' la passphrase a ogni connessione." -ForegroundColor Yellow
}

# 3. Password Basic Auth dello stage in $env:AUTH.
if (Test-Path $global:FileAuthKos) {
    $env:AUTH = (Import-Clixml $global:FileAuthKos).GetNetworkCredential().Password
} else {
    Write-Host "Password dello stage non salvata: lancia Salva-AuthStage (una volta sola)." -ForegroundColor Yellow
}

function global:Salva-AuthStage {
    New-Item -ItemType Directory -Force (Split-Path $global:FileAuthKos) | Out-Null
    $pw = Read-Host -AsSecureString "Password Basic Auth dello stage (utente kos)"
    New-Object System.Management.Automation.PSCredential("kos", $pw) | Export-Clixml $global:FileAuthKos
    $env:AUTH = (Import-Clixml $global:FileAuthKos).GetNetworkCredential().Password
    Write-Host "Salvata (cifrata per il tuo utente Windows)."
}

Write-Host "Ambiente KOS pronto: `$R = $R" -ForegroundColor Green
