Param(
    [Parameter(Mandatory=$false)] [ValidateSet('dry-run','apply')] [string]$Action = 'dry-run',
    [Parameter(Mandatory=$false)] [string]$AddStatut = 'reserve',
    [Parameter(Mandatory=$false)] [string]$RemoveStatut = 'emprunte',
    [Parameter(Mandatory=$false)] [string]$DbUser = 'root',
    [Parameter(Mandatory=$false)] [string]$DbName = 'papyrus_iuc',
    [Parameter(Mandatory=$false)] [string]$BackupDir = '.'
)

Write-Host "Auto migration helper - Action: $Action" -ForegroundColor Cyan

$password = Read-Host -Prompt "MySQL password (will not be stored)" -AsSecureString
$plainPassword = [Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($password))

if (-not (Get-Command mysqldump -ErrorAction SilentlyContinue)) {
    Write-Warning "mysqldump not found in PATH. Please ensure MySQL client is installed and in PATH."; exit 1
}

if (-not (Get-Command mysql -ErrorAction SilentlyContinue)) {
    Write-Warning "mysql client not found in PATH. Please ensure MySQL client is installed and in PATH."; exit 1
}

$timestamp = Get-Date -Format "yyyyMMddHHmmss"
$backupFile = Join-Path -Path $BackupDir -ChildPath "$DbName-backup-$timestamp.sql"

Write-Host "Backing up DB $DbName to $backupFile ..." -ForegroundColor Yellow
mysqldump -u $DbUser -p$plainPassword $DbName > $backupFile
if ($LASTEXITCODE -ne 0) { Write-Error "mysqldump failed"; exit 2 }
Write-Host "Backup completed." -ForegroundColor Green

if ($Action -eq 'dry-run') {
    Write-Host "Running dry-run: normalize_exemplaires.php --add-statut=$AddStatut --remove-statut=$RemoveStatut" -ForegroundColor Yellow
    php ..\normalize_exemplaires.php --add-statut=$AddStatut --remove-statut=$RemoveStatut
    exit 0
}

if ($Action -eq 'apply') {
    Write-Host "Applying normalization helper first..." -ForegroundColor Yellow
    php ..\normalize_exemplaires.php --add-statut=$AddStatut --remove-statut=$RemoveStatut --apply
    if ($LASTEXITCODE -ne 0) { Write-Error "Normalization helper failed"; exit 3 }

    # Apply migration SQL files (in order)
    $migrations = @("2025-12-11-standardize-exemplaire-enums.sql","2025-12-12-ensure-reserve-and-remove-deprecated-statut-values.sql","2025-12-13-add-soft-delete-exemplaires.sql")
    foreach ($m in $migrations) {
        $f = Join-Path -Path $(Split-Path -Path $MyInvocation.MyCommand.Definition -Parent) -ChildPath "migrations\$m"
        if (Test-Path $f) {
            Write-Host "Applying migration $m" -ForegroundColor Yellow
            mysql -u $DbUser -p$plainPassword $DbName < $f
            if ($LASTEXITCODE -ne 0) { Write-Error "Migration $m failed"; exit 4 }
        } else {
            Write-Warning "Migration file $f not found, skipping.";
        }
    }

    Write-Host "All migrations applied successfully." -ForegroundColor Green
    php ..\tests\migration_enum_values_test.php
}
