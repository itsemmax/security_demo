param(
    [ValidateSet('up', 'down', 'status', 'logs', 'test', 'db')]
    [string] $Action = 'up'
)

$ErrorActionPreference = 'Stop'
$dockerCommand = Get-Command docker -ErrorAction SilentlyContinue

if ($dockerCommand) {
    $dockerExecutable = $dockerCommand.Source
} else {
    $candidates = @(
        (Join-Path $env:LOCALAPPDATA 'Programs\DockerDesktop\resources\bin\docker.exe'),
        (Join-Path $env:ProgramFiles 'Docker\Docker\resources\bin\docker.exe')
    )
    $dockerExecutable = $candidates | Where-Object { Test-Path -LiteralPath $_ } | Select-Object -First 1
}

if (-not $dockerExecutable) {
    throw 'Docker Desktop est introuvable. Installez-le et activez les conteneurs Linux.'
}

$composeArguments = @('compose', '--project-directory', $PSScriptRoot, '-f', (Join-Path $PSScriptRoot 'compose.yaml'))

switch ($Action) {
    'up'     { $composeArguments += @('up', '-d', '--build', '--wait', '--wait-timeout', '180') }
    'down'   { $composeArguments += @('down') }
    'status' { $composeArguments += @('ps') }
    'logs'   { $composeArguments += @('logs', '--tail=100') }
    'test'   { $composeArguments += @('exec', '-T', 'web', 'php', 'tests/smoke.php') }
    'db'     { $composeArguments += @('exec', 'db', 'mysql', '--user=security_demo', '--password', 'security_demo') }
}

& $dockerExecutable @composeArguments
if ($LASTEXITCODE -ne 0) {
    throw "Docker a échoué (code $LASTEXITCODE). Vérifiez que Docker Desktop est démarré, puis consultez .\dev.ps1 logs."
}

if ($Action -eq 'up') {
    Write-Host 'Application démarrée. Adresse par défaut : http://127.0.0.1:8082/ (APP_PORT dans .env).'
    Write-Host 'Tests : .\dev.ps1 test | État : .\dev.ps1 status | Arrêt : .\dev.ps1 down'
}
