$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing
[System.Windows.Forms.Application]::EnableVisualStyles()

$taskRoot = Split-Path $PSScriptRoot -Parent
$taskForm = New-Object System.Windows.Forms.Form
$taskForm.Text = 'Hubungkan database Nasi Darurat'
$taskForm.Size = New-Object System.Drawing.Size(480, 245)
$taskForm.StartPosition = 'CenterScreen'
$taskForm.TopMost = $true
$taskForm.FormBorderStyle = 'FixedDialog'
$taskForm.MaximizeBox = $false
$taskForm.MinimizeBox = $false

$taskLabel = New-Object System.Windows.Forms.Label
$taskLabel.Location = New-Object System.Drawing.Point(20, 18)
$taskLabel.Size = New-Object System.Drawing.Size(430, 55)
$taskLabel.Text = "Masukkan password PostgreSQL untuk user postgres.`nServer lokal: 127.0.0.1:5432, database: nasi_darurat.`nPassword disimpan hanya dalam .env lokal project."
$taskForm.Controls.Add($taskLabel)

$taskInput = New-Object System.Windows.Forms.TextBox
$taskInput.Location = New-Object System.Drawing.Point(20, 82)
$taskInput.Size = New-Object System.Drawing.Size(420, 28)
$taskInput.UseSystemPasswordChar = $true
$taskForm.Controls.Add($taskInput)

$taskNote = New-Object System.Windows.Forms.Label
$taskNote.Location = New-Object System.Drawing.Point(20, 119)
$taskNote.Size = New-Object System.Drawing.Size(430, 32)
$taskNote.Text = 'Setup memakai akun yang sudah ada; tidak membuat role/database baru.'
$taskForm.Controls.Add($taskNote)

$taskButton = New-Object System.Windows.Forms.Button
$taskButton.Location = New-Object System.Drawing.Point(295, 159)
$taskButton.Size = New-Object System.Drawing.Size(145, 30)
$taskButton.Text = 'Hubungkan'
$taskButton.DialogResult = [System.Windows.Forms.DialogResult]::OK
$taskForm.Controls.Add($taskButton)
$taskForm.AcceptButton = $taskButton
$taskForm.Add_Shown({ $taskInput.Focus() })

if ($taskForm.ShowDialog() -eq [System.Windows.Forms.DialogResult]::OK) {
    try {
        $env:NASI_DATABASE_SETUP_PASSWORD = $taskInput.Text
        $taskInput.Clear()
        $taskOutput = & 'C:\xampp\php\php.exe' -d extension=pdo_pgsql -d extension=pgsql (Join-Path $PSScriptRoot 'bootstrap-database.php') 2>&1
        $taskCode = $LASTEXITCODE
        Remove-Item Env:\NASI_DATABASE_SETUP_PASSWORD -ErrorAction SilentlyContinue
        if ($taskCode -eq 0) {
            [System.Windows.Forms.MessageBox]::Show('Koneksi berhasil. Kembali ke Codex; tabel akan dibuat melalui migration.', 'Nasi Darurat') | Out-Null
        } else {
            [System.Windows.Forms.MessageBox]::Show('Koneksi belum berhasil. Periksa password PostgreSQL. Tidak ada tabel proyek yang dihapus.', 'Nasi Darurat') | Out-Null
        }
    } finally {
        Remove-Item Env:\NASI_DATABASE_SETUP_PASSWORD -ErrorAction SilentlyContinue
        $taskInput.Clear()
    }
}
$taskForm.Dispose()
