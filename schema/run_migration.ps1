# ==============================================================================
# JEEWAKA MEDICAL CENTER (JMC) - AUTOMATED MIGRATION RUNNER
# ==============================================================================

param (
    [string]$MySqlBin = "C:\xampp\mysql\bin",
    [string]$DbUser = "root",
    [string]$DbPass = "",
    [string]$StagingDb = "medical_centre_new_staging",
    [string]$TargetDb = "jmc"
)

$ErrorActionPreference = "Stop"

Write-Host "==========================================================" -ForegroundColor Cyan
Write-Host "   JEEWAKA MEDICAL CENTER - DATABASE MIGRATION RUNNER    " -ForegroundColor Cyan
Write-Host "==========================================================" -ForegroundColor Cyan

$MysqlExe = Join-Path $MySqlBin "mysql.exe"
if (-not (Test-Path $MysqlExe)) {
    Write-Error "mysql.exe not found at $MysqlExe. Please check your XAMPP installation."
    exit 1
}

$AuthArgs = @("-u", $DbUser)
if ($DbPass -ne "") {
    $AuthArgs += "-p$DbPass"
}

# 1. Test MySQL Connection
Write-Host "`n[1/5] Testing MySQL connection..." -ForegroundColor Yellow
try {
    & $MysqlExe @AuthArgs -e "SELECT VERSION();"
    Write-Host "MySQL connection successful." -ForegroundColor Green
} catch {
    Write-Error "Cannot connect to MySQL server. Please ensure XAMPP MySQL service is running."
    exit 1
}

# 2. Create Staging Database & increase max_allowed_packet
Write-Host "`n[2/5] Creating staging database '$StagingDb'..." -ForegroundColor Yellow
& $MysqlExe @AuthArgs -e "SET GLOBAL max_allowed_packet=536870912; DROP DATABASE IF EXISTS ``$StagingDb``; CREATE DATABASE ``$StagingDb`` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
if ($LASTEXITCODE -ne 0) { Write-Error "Failed to create staging database."; exit 1 }
Write-Host "Staging database ready." -ForegroundColor Green

# 3. Import New Production Dump into Staging
$DumpFiles = Get-ChildItem -Path "c:\xampp\htdocs\jmc\schema\new" -Filter "*.sql" | Sort-Object LastWriteTime -Descending
if ($DumpFiles.Count -eq 0) {
    Write-Error "No .sql file found in c:\xampp\htdocs\jmc\schema\new"
    exit 1
}
$DumpPath = $DumpFiles[0].FullName
Write-Host "`n[3/5] Importing production dump into '$StagingDb'..." -ForegroundColor Yellow
Write-Host "Source: $DumpPath ($([math]::Round($DumpFiles[0].Length / 1MB, 2)) MB)" -ForegroundColor Gray
$importCmd = "Get-Content -Raw -Encoding UTF8 '$DumpPath' | & '$MysqlExe' $($AuthArgs -join ' ') --force --max_allowed_packet=512M '$StagingDb'"
Invoke-Expression $importCmd
Write-Host "Production dump imported into staging." -ForegroundColor Green

# 4. Run Migration Plan into Target Database
$MigrationSqlPath = "c:\xampp\htdocs\jmc\schema\new_migration_plan_2026_11_24.sql"
Write-Host "`n[4/5] Running migration transformation script into '$TargetDb'..." -ForegroundColor Yellow
Write-Host "Script: $MigrationSqlPath" -ForegroundColor Gray
$migCmd = "Get-Content -Raw -Encoding UTF8 '$MigrationSqlPath' | & '$MysqlExe' $($AuthArgs -join ' ') --max_allowed_packet=512M '$TargetDb'"
Invoke-Expression $migCmd
if ($LASTEXITCODE -ne 0) { Write-Error "Failed to run migration transformation script."; exit 1 }
Write-Host "Data migration transformations completed successfully!" -ForegroundColor Green

# 5. Verification & Record Counts
Write-Host "`n[5/5] Running verification checks on target '$TargetDb'..." -ForegroundColor Yellow
$VerificationQuery = @"
SELECT 'patient' AS table_name, COUNT(*) AS count FROM ``$TargetDb``.``patient``
UNION ALL SELECT 'medical_session', COUNT(*) FROM ``$TargetDb``.``medical_session``
UNION ALL SELECT 'cashier', COUNT(*) FROM ``$TargetDb``.``cashier``
UNION ALL SELECT 'pharmacy_session', COUNT(*) FROM ``$TargetDb``.``pharmacy_session``
UNION ALL SELECT 'pharmacy_data', COUNT(*) FROM ``$TargetDb``.``pharmacy_data``
UNION ALL SELECT 'medicine', COUNT(*) FROM ``$TargetDb``.``medicine``
UNION ALL SELECT 'grn', COUNT(*) FROM ``$TargetDb``.``grn``
UNION ALL SELECT 'grn_items', COUNT(*) FROM ``$TargetDb``.``grn_items``
UNION ALL SELECT 'stock', COUNT(*) FROM ``$TargetDb``.``stock``
UNION ALL SELECT 'loyalty_cards', COUNT(*) FROM ``$TargetDb``.``loyalty_cards``
UNION ALL SELECT 'user', COUNT(*) FROM ``$TargetDb``.``user``;
"@

& $MysqlExe @AuthArgs -e "$VerificationQuery"

Write-Host "`n==========================================================" -ForegroundColor Green
Write-Host "      MIGRATION PROCESS COMPLETED SUCCESSFULLY!           " -ForegroundColor Green
Write-Host "==========================================================" -ForegroundColor Green
