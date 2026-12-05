<#
.SYNOPSIS
    Servidor PostgreSQL local y exclusivo del proyecto (desarrollo y pruebas).

.DESCRIPTION
    Usa los binarios de PostgreSQL ya instalados para crear y operar un clúster
    propio en .postgres\data (no versionado), escuchando solo en
    127.0.0.1:5433. No es un servicio de Windows, no necesita permisos de
    administrador y no modifica otras instalaciones de PostgreSQL.

    La contraseña del superusuario del clúster se genera al azar y se guarda en
    .postgres\superuser.password. La aplicación NUNCA usa ese superusuario: usa
    los usuarios odontologia_dev y odontologia_test (ver setup-local.sql).

.PARAMETER Action
    init   Crea el clúster, lo inicia y configura usuarios y bases de datos.
    start  Inicia el servidor (necesario después de reiniciar el equipo).
    stop   Detiene el servidor.
    status Muestra si el servidor está en ejecución.

.EXAMPLE
    .\database\postgres\local-server.ps1 init
    .\database\postgres\local-server.ps1 start
#>
param(
    [Parameter(Mandatory = $true, Position = 0)]
    [ValidateSet('init', 'start', 'stop', 'status')]
    [string]$Action,
    [int]$Port = 5433,
    [string]$BinDir
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$baseDir = Join-Path $projectRoot '.postgres'
$dataDir = Join-Path $baseDir 'data'
$logFile = Join-Path $baseDir 'postgres.log'
$passwordFile = Join-Path $baseDir 'superuser.password'

if (-not $BinDir) {
    $BinDir = Get-ChildItem 'C:\Program Files\PostgreSQL\*\bin\pg_ctl.exe' -ErrorAction SilentlyContinue |
        Sort-Object { $_.Directory.Parent.Name -as [int] } -Descending |
        Select-Object -First 1 |
        ForEach-Object { $_.DirectoryName }
}
if (-not $BinDir -or -not (Test-Path (Join-Path $BinDir 'pg_ctl.exe'))) {
    throw 'No se encontraron los binarios de PostgreSQL. Indica la carpeta con -BinDir.'
}

$pgCtl = Join-Path $BinDir 'pg_ctl.exe'
$initdb = Join-Path $BinDir 'initdb.exe'
$psql = Join-Path $BinDir 'psql.exe'
$pgIsReady = Join-Path $BinDir 'pg_isready.exe'

function Test-ClusterExists {
    return Test-Path (Join-Path $dataDir 'PG_VERSION')
}

function Test-ServerRunning {
    & $pgCtl status -D $dataDir *> $null
    return $LASTEXITCODE -eq 0
}

function Start-Server {
    if (-not (Test-ClusterExists)) {
        throw 'No existe el clúster. Ejecuta primero: .\database\postgres\local-server.ps1 init'
    }
    if (Test-ServerRunning) {
        Write-Host "PostgreSQL del proyecto ya está en ejecución en 127.0.0.1:$Port."
        return
    }
    # Start-Process evita que el servidor herede la salida capturada de la
    # consola (que dejaría colgado al script que lo invoca).
    $process = Start-Process -FilePath $pgCtl -ArgumentList @('start', '-D', "`"$dataDir`"", '-l', "`"$logFile`"", '-w') -NoNewWindow -PassThru
    $process.WaitForExit()
    # Windows PowerShell no siempre informa ExitCode con -PassThru; se
    # comprueba el estado real del servidor.
    if (-not (Test-ServerRunning)) {
        throw "No se pudo iniciar PostgreSQL. Revisa $logFile"
    }
    Write-Host "PostgreSQL del proyecto iniciado en 127.0.0.1:$Port." -ForegroundColor Green
}

switch ($Action) {
    'init' {
        if (Test-ClusterExists) {
            throw "Ya existe un clúster en $dataDir. Usa 'start' para iniciarlo."
        }

        New-Item -ItemType Directory -Force $baseDir | Out-Null

        $bytes = New-Object byte[] 24
        [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
        $superPassword = -join ($bytes | ForEach-Object { $_.ToString('x2') })
        [IO.File]::WriteAllText($passwordFile, $superPassword)

        $pwTemp = Join-Path $baseDir 'pwfile.tmp'
        [IO.File]::WriteAllText($pwTemp, $superPassword)

        try {
            # Intenta usar ICU es-PE (orden alfabético correcto en español).
            & $initdb -D $dataDir -U postgres "--pwfile=$pwTemp" --auth-host=scram-sha-256 --auth-local=scram-sha-256 -E UTF8 --locale-provider=icu --icu-locale=es-PE
            if ($LASTEXITCODE -ne 0) {
                Write-Warning 'initdb con ICU es-PE falló; se reintenta con la configuración regional por defecto.'
                if (Test-Path $dataDir) { Remove-Item $dataDir -Recurse -Force }
                & $initdb -D $dataDir -U postgres "--pwfile=$pwTemp" --auth-host=scram-sha-256 --auth-local=scram-sha-256 -E UTF8
                if ($LASTEXITCODE -ne 0) {
                    throw "initdb terminó con código $LASTEXITCODE."
                }
            }
        } finally {
            Remove-Item $pwTemp -ErrorAction SilentlyContinue
        }

        $settings = @(
            '',
            '# --- Proyecto odontologia (servidor local de desarrollo) ---',
            "port = $Port",
            "listen_addresses = '127.0.0.1'",
            "timezone = 'UTC'",
            "log_timezone = 'UTC'"
        )
        Add-Content -Path (Join-Path $dataDir 'postgresql.conf') -Value $settings -Encoding ASCII

        Start-Server

        $env:PGPASSWORD = $superPassword
        try {
            & (Join-Path $PSScriptRoot 'setup-local.ps1') -SuperUser postgres -Port $Port -Psql $psql
        } finally {
            Remove-Item Env:PGPASSWORD -ErrorAction SilentlyContinue
        }
    }
    'start' {
        Start-Server
    }
    'stop' {
        if (Test-ServerRunning) {
            & $pgCtl stop -D $dataDir -m fast -w
        } else {
            Write-Host 'PostgreSQL del proyecto no está en ejecución.'
        }
    }
    'status' {
        if (-not (Test-ClusterExists)) {
            Write-Host 'No existe el clúster. Ejecuta: .\database\postgres\local-server.ps1 init'
            return
        }
        & $pgIsReady -h 127.0.0.1 -p $Port
    }
}
