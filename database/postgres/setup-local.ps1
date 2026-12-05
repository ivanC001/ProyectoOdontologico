<#
.SYNOPSIS
    Crea los usuarios y las bases de datos PostgreSQL locales del proyecto.

.DESCRIPTION
    Lee usuario, base y contraseña de la aplicación desde .env (desarrollo) y
    .env.testing (pruebas) y ejecuta setup-local.sql con un superusuario.
    psql pedirá la contraseña del superusuario: este script no la lee, no la
    muestra y no la guarda. Es idempotente.

.EXAMPLE
    .\database\postgres\setup-local.ps1
    .\database\postgres\setup-local.ps1 -SuperUser postgres -Port 5432
#>
param(
    [string]$SuperUser = 'postgres',
    [string]$DbHost = '127.0.0.1',
    [int]$Port = 5432,
    [string]$Psql
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path

function Get-EnvValue([string]$File, [string]$Key) {
    $path = Join-Path $projectRoot $File
    if (-not (Test-Path $path)) {
        throw "No existe $File. Créalo a partir de $File.example."
    }
    $line = Get-Content $path -Encoding UTF8 | Where-Object { $_ -match "^$Key=" } | Select-Object -First 1
    if (-not $line) { return '' }
    return ($line -replace "^$Key=", '').Trim().Trim('"')
}

$environments = @(
    @{ File = '.env';         User = 'odontologia_dev';  Database = 'odontologia';         Variable = 'ODONTOLOGIA_DEV_DB_PASSWORD' },
    @{ File = '.env.testing'; User = 'odontologia_test'; Database = 'odontologia_testing'; Variable = 'ODONTOLOGIA_TEST_DB_PASSWORD' }
)

foreach ($environment in $environments) {
    $user = Get-EnvValue $environment.File 'DB_USERNAME'
    $database = Get-EnvValue $environment.File 'DB_DATABASE'
    $password = Get-EnvValue $environment.File 'DB_PASSWORD'

    if ($user -ne $environment.User -or $database -ne $environment.Database) {
        throw "$($environment.File) debe usar DB_USERNAME=$($environment.User) y DB_DATABASE=$($environment.Database)."
    }
    if ($password.Length -lt 16) {
        throw "DB_PASSWORD en $($environment.File) debe tener al menos 16 caracteres."
    }

    Set-Item -Path "Env:$($environment.Variable)" -Value $password
}

if (-not $Psql) {
    $command = Get-Command psql -ErrorAction SilentlyContinue
    if ($command) {
        $Psql = $command.Source
    } else {
        $Psql = Get-ChildItem 'C:\Program Files\PostgreSQL\*\bin\psql.exe' -ErrorAction SilentlyContinue |
            Sort-Object { $_.Directory.Parent.Name -as [int] } -Descending |
            Select-Object -First 1 -ExpandProperty FullName
    }
}
if (-not $Psql) {
    throw 'No se encontró psql. Indica la ruta con -Psql "C:\Program Files\PostgreSQL\17\bin\psql.exe".'
}

Write-Host "Usando $Psql"
Write-Host "Conectando a $DbHost`:$Port como '$SuperUser'."
if (-not $env:PGPASSWORD) {
    Write-Host 'Escribe la contraseña del superusuario cuando psql la pida.'
}

try {
    & $Psql -h $DbHost -p $Port -U $SuperUser -d postgres -X -v ON_ERROR_STOP=1 -f (Join-Path $PSScriptRoot 'setup-local.sql')
    if ($LASTEXITCODE -ne 0) {
        throw "psql terminó con código $LASTEXITCODE."
    }
    Write-Host 'Listo: usuarios y bases de datos locales configurados.' -ForegroundColor Green
} finally {
    Remove-Item Env:ODONTOLOGIA_DEV_DB_PASSWORD, Env:ODONTOLOGIA_TEST_DB_PASSWORD -ErrorAction SilentlyContinue
}
