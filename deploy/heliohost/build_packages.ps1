param(
    [string] $OutputRoot = ''
)

$ErrorActionPreference = 'Stop'

$repositoryRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..')).Path
$timestamp = Get-Date -Format 'yyyyMMdd-HHmmss'

if ([string]::IsNullOrWhiteSpace($OutputRoot)) {
    $OutputRoot = Join-Path `
        ([Environment]::GetFolderPath('MyDocuments')) `
        'PCMS-Deployment\HelioHost'
}

$releaseRoot = Join-Path $OutputRoot "pcms-heliohost-$timestamp"
$mainRoot = Join-Path $releaseRoot 'main'
$procurementRoot = Join-Path $releaseRoot 'procurement'
$propertyCoreRoot = Join-Path $releaseRoot 'property-core'

New-Item -ItemType Directory -Path $mainRoot -Force | Out-Null
New-Item -ItemType Directory -Path $procurementRoot -Force | Out-Null
New-Item -ItemType Directory -Path $propertyCoreRoot -Force | Out-Null

$mainFiles = @(
    '.htaccess',
    '.env.example',
    'access_denied.php',
    'dashboard.php',
    'index.php'
)
$mainDirectories = @('assets', 'auth', 'config', 'includes', 'modules')

foreach ($file in $mainFiles) {
    Copy-Item -LiteralPath (Join-Path $repositoryRoot $file) `
        -Destination (Join-Path $mainRoot $file)
}

foreach ($directory in $mainDirectories) {
    Copy-Item -LiteralPath (Join-Path $repositoryRoot $directory) `
        -Destination $mainRoot -Recurse
}

function Copy-ServicePackage(
    [string] $ServiceDirectory,
    [string] $Destination
) {
    Copy-Item -LiteralPath (Join-Path $ServiceDirectory 'config.php') `
        -Destination $Destination
    Copy-Item -LiteralPath (Join-Path $ServiceDirectory '.env.example') `
        -Destination $Destination
    Copy-Item -LiteralPath (Join-Path $ServiceDirectory 'src') `
        -Destination $Destination -Recurse
    Copy-Item -LiteralPath (Join-Path $ServiceDirectory 'public') `
        -Destination $Destination -Recurse
}

Copy-ServicePackage `
    (Join-Path $repositoryRoot 'services\procurement') `
    $procurementRoot
Copy-ServicePackage `
    (Join-Path $repositoryRoot 'services\property_core') `
    $propertyCoreRoot

$zipTargets = @(
    @{ Name = 'pcms-main.zip'; Path = $mainRoot },
    @{ Name = 'pcms-procurement.zip'; Path = $procurementRoot },
    @{ Name = 'pcms-property-core.zip'; Path = $propertyCoreRoot }
)

Add-Type -AssemblyName System.IO.Compression.FileSystem

foreach ($target in $zipTargets) {
    $zipPath = Join-Path $releaseRoot $target.Name
    [System.IO.Compression.ZipFile]::CreateFromDirectory(
        $target.Path,
        $zipPath,
        [System.IO.Compression.CompressionLevel]::Optimal,
        $false
    )

    $archive = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
    try {
        $unsafe = @(
            $archive.Entries | Where-Object {
                $_.FullName -match '(^|/)\.env$' -or
                $_.FullName -match '(^|/)\.git(/|$)'
            }
        )

        if ($unsafe.Count -gt 0) {
            throw "A private environment or Git file entered $($target.Name)."
        }
    } finally {
        $archive.Dispose()
    }
}

Write-Output $releaseRoot
