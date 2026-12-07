[CmdletBinding()]
param (
    [string]$ProjectPath = "C:\wamp64\www\batipilot26",

    [string]$DestDir = (Join-Path ([Environment]::GetFolderPath("Desktop")) "batipilot_wizard_extract"),

    [int]$MaxFiles = 10
)

Set-StrictMode -Version Latest
$ErrorActionPreference = "Stop"

$resolvedProject = (Resolve-Path -LiteralPath $ProjectPath).Path
$excludeDirs = @("\.git\", "\vendor\", "\node_modules\", "\var\cache\", "\var\log\", "\.idea\", "\.vscode\")

$allFiles = Get-ChildItem -LiteralPath $resolvedProject -Recurse -File -ErrorAction SilentlyContinue | Where-Object {
    $p = $_.FullName
    $isExcluded = $false
    foreach ($ex in $excludeDirs) {
        if ($p -like "*$ex*") {
            $isExcluded = $true
            break
        }
    }
    -not $isExcluded
}

# Regles ciblees (10 fichiers max au total)
$rules = @(
    @{ Priority = 1;  Filter = { param($r, $n) $n -like "*Devis*Controller*.php" } }
    @{ Priority = 2;  Filter = { param($r, $n) $n -like "*Wizard*.php" } }
    @{ Priority = 3;  Filter = { param($r, $n) $n -like "*devis*.js" } }
    @{ Priority = 4;  Filter = { param($r, $n) $r -like "src\Form\*Devis*.php" } }
    @{ Priority = 5;  Filter = { param($r, $n) $r -like "templates\devis\*.twig" } }
    @{ Priority = 6;  Filter = { param($r, $n) $n -like "*Chantier*Controller*.php" } }
    @{ Priority = 7;  Filter = { param($r, $n) $r -eq "src\Entity\Chantier.php" } }
    @{ Priority = 8;  Filter = { param($r, $n) $r -eq "src\Form\ChantierType.php" } }
    @{ Priority = 9;  Filter = { param($r, $n) $r -like "templates\chantier\*.twig" } }
    @{ Priority = 10; Filter = { param($r, $n) $r -like "assets\*.js" -and ($n -like "*chantier*" -or $n -like "*wizard*") } }
)

$picked = New-Object System.Collections.Generic.HashSet[string]
$results = New-Object System.Collections.Generic.List[object]

foreach ($rule in $rules) {
    if ($results.Count -ge $MaxFiles) { break }

    $matches = $allFiles | Where-Object {
        $rel = $_.FullName.Substring($resolvedProject.Length).TrimStart('\')
        (-not $picked.Contains($_.FullName)) -and (& $rule.Filter $rel $_.Name)
    } | Sort-Object FullName

    foreach ($m in $matches) {
        if ($results.Count -ge $MaxFiles) { break }
        [void]$picked.Add($m.FullName)
        $results.Add([PSCustomObject]@{
            Priority = $rule.Priority
            RelPath  = $m.FullName.Substring($resolvedProject.Length).TrimStart('\')
            Full     = $m.FullName
        })
    }
}

if (Test-Path -LiteralPath $DestDir) {
    Remove-Item -LiteralPath $DestDir -Recurse -Force
}
New-Item -ItemType Directory -Path $DestDir -Force | Out-Null

$manifest = foreach ($item in $results) {
    $targetFile = Join-Path $DestDir $item.RelPath
    $targetFolder = Split-Path -Path $targetFile -Parent
    if (-not (Test-Path -LiteralPath $targetFolder)) {
        New-Item -ItemType Directory -Path $targetFolder -Force | Out-Null
    }
    Copy-Item -LiteralPath $item.Full -Destination $targetFile -Force
    [PSCustomObject]@{
        Prio    = $item.Priority
        RelPath = $item.RelPath
        Bytes   = (Get-Item -LiteralPath $item.Full).Length
    }
}

$manifestPath = Join-Path $DestDir "_manifest.txt"
$manifest | Format-Table -AutoSize | Out-String | Set-Content -LiteralPath $manifestPath -Encoding UTF8

Write-Host "Total extrait : $($manifest.Count) / $MaxFiles fichier(s) dans $DestDir" -ForegroundColor Green
$manifest | Format-Table -AutoSize
