param([string]$Node, [int]$IndexTimeout = 600)
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
$codexRoot = Join-Path $env:USERPROFILE '.codex'
$python = Join-Path $codexRoot 'tools\serena\Scripts\python.exe'
$helper = Join-Path $codexRoot 'skills\project-architecture-audit\scripts\ensure-project.py'
$candidates = if ($Node) { @($Node) } else {
    @($env:GITNEXUS_NODE_BIN) + @(Get-Command node -All -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source -Unique)
}
$selectedNode = $null
foreach ($candidate in $candidates) {
    if (-not $candidate -or -not (Test-Path -LiteralPath $candidate -PathType Leaf)) { continue }
    $reportedVersion = & $candidate --version
    if ($LASTEXITCODE -eq 0 -and $reportedVersion -match '^v(\d+)\.(\d+)\.') {
        $major = [int]$Matches[1]; $minor = [int]$Matches[2]
        if (($major -eq 22 -and $minor -ge 18) -or ($major -eq 24 -and $minor -ge 11) -or $major -gt 24) { $selectedNode = $candidate; break }
    }
}
if (-not $selectedNode) { throw 'GitNexus 1.6.12 needs Node 22.18+ or 24.11+. Pass -Node <absolute node.exe path> or set GITNEXUS_NODE_BIN. Nothing was installed or changed.' }
Write-Output "GitNexus Node: $selectedNode"
& $python $helper --project $projectRoot --software-project --index --node $selectedNode --index-timeout $IndexTimeout
if ($LASTEXITCODE -ne 0) { throw 'Architecture helper failed.' }
$status = Get-Content -LiteralPath (Join-Path $projectRoot 'docs\architecture\tool-status.json') -Raw | ConvertFrom-Json
if ($status.index -ne 'passed') { throw ('GitNexus refresh failed: ' + $status.index + '. See docs/architecture/gitnexus-index.log.') }
& $python (Join-Path $PSScriptRoot 'verify-architecture-index.py')
if ($LASTEXITCODE -ne 0) { throw 'GitNexus coverage/freshness verification failed.' }
