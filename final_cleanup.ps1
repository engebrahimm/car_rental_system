$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$backup = Join-Path $root ("cleanup_backup_" + (Get-Date -Format "yyyy-MM-dd_HH-mm-ss"))
New-Item -ItemType Directory -Path $backup -Force | Out-Null
$targets = @("bookings", "booking-view.php", "payment.php", "includes\sidebar.php", "test_connection.php")
foreach ($relative in $targets) {
    $source = Join-Path $root $relative
    if (Test-Path $source) {
        $destination = Join-Path $backup $relative
        $parent = Split-Path -Parent $destination
        if ($parent) { New-Item -ItemType Directory -Path $parent -Force | Out-Null }
        Move-Item -Path $source -Destination $destination -Force
        Write-Host "Moved old duplicate: $relative" -ForegroundColor Yellow
    }
}
Write-Host "Cleanup completed. Backup: $backup" -ForegroundColor Green
