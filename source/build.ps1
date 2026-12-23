# Builds the installable Joomla package into ..\releases.
# Uses forward-slash entry names (Compress-Archive on Windows PowerShell 5.1 writes
# backslashes, which break installation on Linux servers).

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem

function New-Zip([string]$Source, [string]$Target) {
    if (Test-Path $Target) { Remove-Item $Target -Confirm:$false }
    $archive = [System.IO.Compression.ZipFile]::Open($Target, 'Create')
    try {
        Get-ChildItem $Source -Recurse -File | ForEach-Object {
            $entry = $_.FullName.Substring($Source.Length + 1).Replace('\', '/')
            [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, $_.FullName, $entry)
        }
    }
    finally {
        $archive.Dispose()
    }
}

$releases = Join-Path (Split-Path $PSScriptRoot -Parent) 'releases'
$work = Join-Path ([System.IO.Path]::GetTempPath()) ('hxtheme-' + [guid]::NewGuid())
$version = ([xml](Get-Content (Join-Path $PSScriptRoot 'pkg/pkg_hxtheme.xml') -Raw)).extension.version
$zip = Join-Path $releases "pkg_hxtheme_$version.zip"

New-Item $work, $releases -ItemType Directory -Force | Out-Null

try {
    # Resolved, so that the length used for the entry names is right.
    $work = (Get-Item $work).FullName
    Copy-Item (Join-Path $PSScriptRoot 'pkg/*') $work -Recurse
    foreach ($name in 'plg_system_hxtheme', 'mod_hxtheme') {
        New-Zip (Join-Path $PSScriptRoot $name) (Join-Path $work "$name.zip")
    }
    New-Zip $work $zip
}
finally {
    Remove-Item $work -Recurse -Confirm:$false
}

Write-Host "Built $zip"
