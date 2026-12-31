@echo off
setlocal
set "TARGET_DIR=%~dp0"
if "%TARGET_DIR:~-1%"=="\" set "TARGET_DIR=%TARGET_DIR:~0,-1%"

powershell -NoProfile -STA -ExecutionPolicy Bypass -Command ^
  "$raw = Get-Content -LiteralPath '%~f0' -Raw; " ^
  "$idx = $raw.LastIndexOf('###PS_CODE###'); " ^
  "$sb = [ScriptBlock]::Create($raw.Substring($idx + 13)); " ^
  "& $sb -RootPath '%TARGET_DIR%'"
if errorlevel 1 pause
exit /b

###PS_CODE###
param([string]$RootPath)

Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

# Main Window
$form = New-Object System.Windows.Forms.Form
$form.Text = "Folder Tree Viewer"
$form.Size = New-Object System.Drawing.Size(720, 560)
$form.StartPosition = "CenterScreen"
$form.Font = New-Object System.Drawing.Font("Segoe UI", 9.5)

# Top Panel for Controls
$topPanel = New-Object System.Windows.Forms.Panel
$topPanel.Dock = "Top"
$topPanel.Height = 78
$topPanel.Padding = New-Object System.Windows.Forms.Padding(10)
$form.Controls.Add($topPanel)

# Path Label
$lblPath = New-Object System.Windows.Forms.Label
$lblPath.Text = "Directory: $RootPath"
$lblPath.Location = New-Object System.Drawing.Point(12, 10)
$lblPath.Size = New-Object System.Drawing.Size(680, 22)
$lblPath.AutoEllipsis = $true
$lblPath.Font = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Bold)
$topPanel.Controls.Add($lblPath)

# Include Files Toggle
$chkFiles = New-Object System.Windows.Forms.CheckBox
$chkFiles.Text = "Include Files"
$chkFiles.Checked = $true
$chkFiles.Location = New-Object System.Drawing.Point(12, 42)
$chkFiles.AutoSize = $true
$topPanel.Controls.Add($chkFiles)

# Exclude Folders Input
$lblExclude = New-Object System.Windows.Forms.Label
$lblExclude.Text = "Exclude folders:"
$lblExclude.Location = New-Object System.Drawing.Point(130, 44)
$lblExclude.AutoSize = $true
$topPanel.Controls.Add($lblExclude)

$txtExclude = New-Object System.Windows.Forms.TextBox
$txtExclude.Text = "node_modules, .git, vendor"
$txtExclude.Location = New-Object System.Drawing.Point(230, 41)
$txtExclude.Size = New-Object System.Drawing.Size(240, 24)
$topPanel.Controls.Add($txtExclude)

# Refresh Button
$btnRefresh = New-Object System.Windows.Forms.Button
$btnRefresh.Text = "Refresh"
$btnRefresh.Location = New-Object System.Drawing.Point(480, 40)
$btnRefresh.Size = New-Object System.Drawing.Size(85, 27)
$topPanel.Controls.Add($btnRefresh)

# Copy to Clipboard Button
$btnCopy = New-Object System.Windows.Forms.Button
$btnCopy.Text = "Copy Tree"
$btnCopy.Location = New-Object System.Drawing.Point(575, 40)
$btnCopy.Size = New-Object System.Drawing.Size(115, 27)
$btnCopy.BackColor = [System.Drawing.Color]::FromArgb(0, 120, 215)
$btnCopy.ForeColor = [System.Drawing.Color]::White
$btnCopy.FlatStyle = "Flat"
$topPanel.Controls.Add($btnCopy)

# Tree Output Box
$txtTree = New-Object System.Windows.Forms.TextBox
$txtTree.Multiline = $true
$txtTree.ReadOnly = $true
$txtTree.ScrollBars = "Both"
$txtTree.WordWrap = $false
$txtTree.Dock = "Fill"
$txtTree.Font = New-Object System.Drawing.Font("Consolas", 10)
$txtTree.BackColor = [System.Drawing.Color]::White
$form.Controls.Add($txtTree)
$txtTree.BringToFront()

# Recursive Tree Builder Function
function Build-Tree {
    param(
        [string]$CurrentDir,
        [string]$Prefix,
        [bool]$ShowFiles,
        [string[]]$ExcludedNames
    )

    $sb = New-Object System.Text.StringBuilder
    try {
        $dirs = Get-ChildItem -LiteralPath $CurrentDir -Directory -Force -ErrorAction SilentlyContinue |
                Where-Object { $ExcludedNames -notcontains $_.Name } |
                Sort-Object Name

        $files = @()
        if ($ShowFiles) {
            $files = Get-ChildItem -LiteralPath $CurrentDir -File -Force -ErrorAction SilentlyContinue |
                     Where-Object { $_.Name -ne "FolderTreeViewer.bat" } |
                     Sort-Object Name
        }

        $items = @($dirs) + @($files)
        $count = $items.Count

        for ($i = 0; $i -lt $count; $i++) {
            $item = $items[$i]
            $isLast = ($i -eq ($count - 1))
            $connector = if ($isLast) { "+-- " } else { "|-- " }

            if ($item.PSIsContainer) {
                [void]$sb.AppendLine("$Prefix$connector$($item.Name)/")
                $nextPrefix = $Prefix + $(if ($isLast) { "    " } else { "|   " })
                $subTree = Build-Tree -CurrentDir $item.FullName -Prefix $nextPrefix -ShowFiles $ShowFiles -ExcludedNames $ExcludedNames
                if ($subTree) {
                    [void]$sb.Append($subTree)
                }
            } else {
                [void]$sb.AppendLine("$Prefix$connector$($item.Name)")
            }
        }
    } catch {}

    return $sb.ToString()
}

# Update UI Action
$updateTree = {
    $txtTree.Text = "Generating tree..."
    $form.Refresh()

    $excludes = $txtExclude.Text -split "," | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne "" }
    $rootName = Split-Path -Path $RootPath -Leaf
    if (-not $rootName) { $rootName = $RootPath }

    $treeBody = Build-Tree -CurrentDir $RootPath -Prefix "" -ShowFiles $chkFiles.Checked -ExcludedNames $excludes
    $txtTree.Text = "$rootName/`r`n$treeBody"
}

# Event Handlers
$chkFiles.Add_CheckedChanged($updateTree)
$btnRefresh.Add_Click($updateTree)

$btnCopy.Add_Click({
    if (-not [string]::IsNullOrEmpty($txtTree.Text)) {
        [System.Windows.Forms.Clipboard]::SetText($txtTree.Text)
        $btnCopy.Text = "Copied!"
        $timer = New-Object System.Windows.Forms.Timer
        $timer.Interval = 1500
        $timer.Add_Tick({
            $btnCopy.Text = "Copy Tree"
            $timer.Stop()
            $timer.Dispose()
        })
        $timer.Start()
    }
})

# Initial Load & Show
$form.Add_Shown($updateTree)
$form.Activate()
[void]$form.ShowDialog()
