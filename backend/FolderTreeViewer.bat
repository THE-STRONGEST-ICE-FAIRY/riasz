@echo off
setlocal
if "%~1"=="HIDDEN" goto :RUN

set "SCRIPT_PATH=%~f0"
set "TARGET_DIR=%~dp0"
if "%TARGET_DIR:~-1%"=="\" if not "%TARGET_DIR:~-2%"==":\" set "TARGET_DIR=%TARGET_DIR:~0,-1%"

powershell -NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -Command ^
  "Start-Process -FilePath $env:SCRIPT_PATH -ArgumentList 'HIDDEN', ('\"' + $env:TARGET_DIR + '\"') -WindowStyle Hidden"
exit /b

:RUN
set "SCRIPT_PATH=%~f0"
set "SCRIPT_NAME=%~nx0"
set "ROOT_PATH=%~2"
if "%ROOT_PATH%"=="" set "ROOT_PATH=%~dp0"

powershell -NoProfile -STA -WindowStyle Hidden -ExecutionPolicy Bypass -Command ^
  "$raw = Get-Content -LiteralPath $env:SCRIPT_PATH -Raw; " ^
  "$marker = '###PS_' + 'CODE###'; " ^
  "$idx = $raw.LastIndexOf($marker); " ^
  "if ($idx -lt 0) { exit 1 }; " ^
  "$sb = [ScriptBlock]::Create($raw.Substring($idx + $marker.Length).TrimStart()); " ^
  "& $sb -RootPath $env:ROOT_PATH -SelfName $env:SCRIPT_NAME"
exit /b

###PS_CODE###
param(
    [string]$RootPath,
    [string]$SelfName = "FolderTreeViewer.bat"
)

Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

# Main Window
$form = New-Object System.Windows.Forms.Form
$form.Text = "Folder Tree Viewer"
$form.Size = New-Object System.Drawing.Size(1020, 650)
$form.StartPosition = "CenterScreen"
$form.Font = New-Object System.Drawing.Font("Segoe UI", 9.5)

# Top Panel for Controls
$topPanel = New-Object System.Windows.Forms.Panel
$topPanel.Dock = "Top"
$topPanel.Height = 108
$topPanel.Padding = New-Object System.Windows.Forms.Padding(10)
$form.Controls.Add($topPanel)

# Path Label
$lblPath = New-Object System.Windows.Forms.Label
$lblPath.Text = "Directory: $RootPath"
$lblPath.Location = New-Object System.Drawing.Point(12, 10)
$lblPath.Size = New-Object System.Drawing.Size(980, 22)
$lblPath.AutoEllipsis = $true
$lblPath.Font = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Bold)
$topPanel.Controls.Add($lblPath)

# Row 1: Include Files, Column Toggles, Compact Mode, Merge Mode & Selected Counter
$chkFiles = New-Object System.Windows.Forms.CheckBox
$chkFiles.Text = "Include Files"
$chkFiles.Checked = $true
$chkFiles.Location = New-Object System.Drawing.Point(12, 38)
$chkFiles.AutoSize = $true
$topPanel.Controls.Add($chkFiles)

$chkSize = New-Object System.Windows.Forms.CheckBox
$chkSize.Text = "Show Size"
$chkSize.Checked = $true
$chkSize.Location = New-Object System.Drawing.Point(125, 38)
$chkSize.AutoSize = $true
$topPanel.Controls.Add($chkSize)

$chkModified = New-Object System.Windows.Forms.CheckBox
$chkModified.Text = "Show Last Modified"
$chkModified.Checked = $false
$chkModified.Location = New-Object System.Drawing.Point(225, 38)
$chkModified.AutoSize = $true
$topPanel.Controls.Add($chkModified)

$chkCreated = New-Object System.Windows.Forms.CheckBox
$chkCreated.Text = "Show First Created"
$chkCreated.Checked = $false
$chkCreated.Location = New-Object System.Drawing.Point(378, 38)
$chkCreated.AutoSize = $true
$topPanel.Controls.Add($chkCreated)

$chkCompact = New-Object System.Windows.Forms.CheckBox
$chkCompact.Text = "Compact (AI)"
$chkCompact.Checked = $false
$chkCompact.Location = New-Object System.Drawing.Point(530, 38)
$chkCompact.AutoSize = $true
$chkCompact.Font = New-Object System.Drawing.Font("Segoe UI", 9.5, [System.Drawing.FontStyle]::Bold)
$chkCompact.ForeColor = [System.Drawing.Color]::FromArgb(0, 90, 160)
$topPanel.Controls.Add($chkCompact)

$chkMerge = New-Object System.Windows.Forms.CheckBox
$chkMerge.Text = "Merge Mode"
$chkMerge.Checked = $false
$chkMerge.Location = New-Object System.Drawing.Point(650, 38)
$chkMerge.AutoSize = $true
$chkMerge.Font = New-Object System.Drawing.Font("Segoe UI", 9.5, [System.Drawing.FontStyle]::Bold)
$chkMerge.ForeColor = [System.Drawing.Color]::FromArgb(20, 125, 65)
$topPanel.Controls.Add($chkMerge)

$lblSelectedCount = New-Object System.Windows.Forms.Label
$lblSelectedCount.Text = "Selected: 0 files"
$lblSelectedCount.Location = New-Object System.Drawing.Point(775, 40)
$lblSelectedCount.AutoSize = $true
$lblSelectedCount.Font = New-Object System.Drawing.Font("Segoe UI", 9.5, [System.Drawing.FontStyle]::Bold)
$lblSelectedCount.ForeColor = [System.Drawing.Color]::FromArgb(20, 125, 65)
$lblSelectedCount.Visible = $false
$topPanel.Controls.Add($lblSelectedCount)

# Row 2: Exclude Folders & Action Buttons
$lblExclude = New-Object System.Windows.Forms.Label
$lblExclude.Text = "Exclude folders:"
$lblExclude.Location = New-Object System.Drawing.Point(12, 72)
$lblExclude.AutoSize = $true
$topPanel.Controls.Add($lblExclude)

$txtExclude = New-Object System.Windows.Forms.TextBox
$txtExclude.Text = "node_modules, .git, vendor"
$txtExclude.Location = New-Object System.Drawing.Point(115, 69)
$txtExclude.Size = New-Object System.Drawing.Size(340, 24)
$topPanel.Controls.Add($txtExclude)

$btnRefresh = New-Object System.Windows.Forms.Button
$btnRefresh.Text = "Refresh"
$btnRefresh.Location = New-Object System.Drawing.Point(470, 68)
$btnRefresh.Size = New-Object System.Drawing.Size(90, 27)
$topPanel.Controls.Add($btnRefresh)

$btnCopy = New-Object System.Windows.Forms.Button
$btnCopy.Text = "Copy Tree"
$btnCopy.Location = New-Object System.Drawing.Point(570, 68)
$btnCopy.Size = New-Object System.Drawing.Size(115, 27)
$btnCopy.BackColor = [System.Drawing.Color]::FromArgb(0, 120, 215)
$btnCopy.ForeColor = [System.Drawing.Color]::White
$btnCopy.FlatStyle = "Flat"
$topPanel.Controls.Add($btnCopy)

$btnMerge = New-Object System.Windows.Forms.Button
$btnMerge.Text = "Merge Selected (.txt)"
$btnMerge.Location = New-Object System.Drawing.Point(695, 68)
$btnMerge.Size = New-Object System.Drawing.Size(165, 27)
$btnMerge.BackColor = [System.Drawing.Color]::FromArgb(20, 125, 65)
$btnMerge.ForeColor = [System.Drawing.Color]::White
$btnMerge.FlatStyle = "Flat"
$btnMerge.Visible = $false
$topPanel.Controls.Add($btnMerge)

$btnFoldAll = New-Object System.Windows.Forms.Button
$btnFoldAll.Text = "Fold All"
$btnFoldAll.Location = New-Object System.Drawing.Point(868, 68)
$btnFoldAll.Size = New-Object System.Drawing.Size(98, 27)
$btnFoldAll.BackColor = [System.Drawing.Color]::FromArgb(240, 242, 245)
$btnFoldAll.ForeColor = [System.Drawing.Color]::FromArgb(40, 50, 65)
$btnFoldAll.FlatStyle = "Flat"
$btnFoldAll.Visible = $false
$topPanel.Controls.Add($btnFoldAll)

# Standard Tree Output Box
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

# Merge Mode Grid (Fold/Unfold Triangles + Display-only Tri-State Checkboxes + Checked Count)
$grid = New-Object System.Windows.Forms.DataGridView
$grid.Dock = "Fill"
$grid.Visible = $false
$grid.AllowUserToAddRows = $false
$grid.AllowUserToDeleteRows = $false
$grid.AllowUserToResizeRows = $false
$grid.RowHeadersVisible = $false
$grid.SelectionMode = "FullRowSelect"
$grid.MultiSelect = $false
$grid.BackgroundColor = [System.Drawing.Color]::White
$grid.BorderStyle = "None"
$grid.GridColor = [System.Drawing.Color]::FromArgb(235, 235, 235)
$grid.CellBorderStyle = "SingleHorizontal"
$grid.Font = New-Object System.Drawing.Font("Consolas", 9.5)
$grid.ColumnHeadersDefaultCellStyle.Font = New-Object System.Drawing.Font("Segoe UI", 9, [System.Drawing.FontStyle]::Bold)
$grid.EnableHeadersVisualStyles = $false
$grid.ColumnHeadersDefaultCellStyle.BackColor = [System.Drawing.Color]::FromArgb(245, 245, 245)

$colFold = New-Object System.Windows.Forms.DataGridViewTextBoxColumn
$colFold.Name = "Fold"
$colFold.HeaderText = ""
$colFold.Width = 30
$colFold.ReadOnly = $true
$colFold.SortMode = "NotSortable"
$colFold.DefaultCellStyle.Alignment = "MiddleCenter"
$colFold.DefaultCellStyle.Font = New-Object System.Drawing.Font("Segoe UI Symbol", 9.5, [System.Drawing.FontStyle]::Bold)
$colFold.DefaultCellStyle.ForeColor = [System.Drawing.Color]::FromArgb(90, 100, 115)
[void]$grid.Columns.Add($colFold)

$colCheck = New-Object System.Windows.Forms.DataGridViewCheckBoxColumn
$colCheck.Name = "Merge"
$colCheck.HeaderText = "MERGE"
$colCheck.Width = 65
$colCheck.ReadOnly = $true
$colCheck.ThreeState = $true
$colCheck.TrueValue = [System.Windows.Forms.CheckState]::Checked
$colCheck.FalseValue = [System.Windows.Forms.CheckState]::Unchecked
$colCheck.IndeterminateValue = [System.Windows.Forms.CheckState]::Indeterminate
$colCheck.SortMode = "NotSortable"
[void]$grid.Columns.Add($colCheck)

$colCheckedCount = New-Object System.Windows.Forms.DataGridViewTextBoxColumn
$colCheckedCount.Name = "CheckedCount"
$colCheckedCount.HeaderText = "SEL"
$colCheckedCount.Width = 52
$colCheckedCount.ReadOnly = $true
$colCheckedCount.SortMode = "NotSortable"
$colCheckedCount.DefaultCellStyle.Alignment = "MiddleCenter"
$colCheckedCount.DefaultCellStyle.ForeColor = [System.Drawing.Color]::FromArgb(20, 125, 65)
[void]$grid.Columns.Add($colCheckedCount)

$colSize = New-Object System.Windows.Forms.DataGridViewTextBoxColumn
$colSize.Name = "Size"
$colSize.HeaderText = "SIZE"
$colSize.Width = 100
$colSize.ReadOnly = $true
$colSize.SortMode = "NotSortable"
[void]$grid.Columns.Add($colSize)

$colMod = New-Object System.Windows.Forms.DataGridViewTextBoxColumn
$colMod.Name = "Modified"
$colMod.HeaderText = "LAST MODIFIED"
$colMod.Width = 150
$colMod.ReadOnly = $true
$colMod.SortMode = "NotSortable"
[void]$grid.Columns.Add($colMod)

$colCre = New-Object System.Windows.Forms.DataGridViewTextBoxColumn
$colCre.Name = "Created"
$colCre.HeaderText = "FIRST CREATED"
$colCre.Width = 150
$colCre.ReadOnly = $true
$colCre.SortMode = "NotSortable"
[void]$grid.Columns.Add($colCre)

$colTree = New-Object System.Windows.Forms.DataGridViewTextBoxColumn
$colTree.Name = "Tree"
$colTree.HeaderText = "TREE"
$colTree.AutoSizeMode = "Fill"
$colTree.ReadOnly = $true
$colTree.SortMode = "NotSortable"
[void]$grid.Columns.Add($colTree)

$form.Controls.Add($grid)
$grid.BringToFront()

# Triangle Glyphs (down = expanded, right = collapsed)
$script:GlyphExpanded  = [char]0x25BE  # ▾
$script:GlyphCollapsed = [char]0x25B8  # ▸

# State tracking for Merge Mode nodes
$script:mergeNodes = New-Object System.Collections.Generic.List[object]
$script:rootNode = $null
$script:isUpdatingChecks = $false

# Format Byte Size Helper
function Format-ByteSize {
    param([long]$Bytes)
    if ($Bytes -ge 1GB) { return "{0:N2} GB" -f ($Bytes / 1GB) }
    if ($Bytes -ge 1MB) { return "{0:N2} MB" -f ($Bytes / 1MB) }
    if ($Bytes -ge 1KB) { return "{0:N1} KB" -f ($Bytes / 1KB) }
    return "$Bytes B"
}

# Build Metadata Left-Side Columns Helper
function Format-MetaPrefix {
    param(
        [long]$Bytes,
        [datetime]$Modified,
        [datetime]$Created,
        [bool]$IsFile,
        [bool]$ShowSize,
        [bool]$ShowMod,
        [bool]$ShowCre
    )
    if (-not ($ShowSize -or $ShowMod -or $ShowCre)) { return "" }

    $indent = if ($IsFile) { "  " } else { "" }
    $parts = @()

    if ($ShowSize) {
        $sizeStr = Format-ByteSize -Bytes $Bytes
        $val = if ($IsFile) { $indent + $sizeStr.PadRight(8) } else { $sizeStr.PadRight(10) }
        $parts += $val
    }
    if ($ShowMod) {
        $modStr = $Modified.ToString("yyyy-MM-dd HH:mm")
        $val = if ($IsFile) { $indent + $modStr.PadRight(16) } else { $modStr.PadRight(18) }
        $parts += $val
    }
    if ($ShowCre) {
        $creStr = $Created.ToString("yyyy-MM-dd HH:mm")
        $val = if ($IsFile) { $indent + $creStr.PadRight(16) } else { $creStr.PadRight(18) }
        $parts += $val
    }

    return ($parts -join " | ") + " | "
}

# Recursive Standard Tree Builder (Returns Total Size + Lines + Node Objects)
function Build-TreeData {
    param(
        [string]$CurrentDir,
        [string]$Prefix,
        [bool]$ShowFiles,
        [string[]]$ExcludedNames,
        [bool]$ShowSize,
        [bool]$ShowMod,
        [bool]$ShowCre,
        [object]$ParentNode = $null
    )

    $totalBytes = [long]0
    $lines = New-Object System.Collections.Generic.List[string]
    $nodes = New-Object System.Collections.Generic.List[object]

    try {
        $dirs = @(Get-ChildItem -LiteralPath $CurrentDir -Directory -Force -ErrorAction SilentlyContinue |
                Where-Object { $ExcludedNames -notcontains $_.Name } |
                Sort-Object Name)

        $files = @()
        if ($ShowFiles) {
            $files = @(Get-ChildItem -LiteralPath $CurrentDir -File -Force -ErrorAction SilentlyContinue |
                     Where-Object { $_.Name -ne $SelfName } |
                     Sort-Object Name)
        }

        $items = @($dirs) + @($files)
        $count = $items.Count

        for ($i = 0; $i -lt $count; $i++) {
            $item = $items[$i]
            $isLast = ($i -eq ($count - 1))
            $connector = if ($isLast) { "+-- " } else { "|-- " }

            if ($item.PSIsContainer) {
                $folderNode = [PSCustomObject]@{
                    FullPath   = $item.FullName
                    Name       = $item.Name
                    IsDir      = $true
                    Bytes      = [long]0
                    Modified   = $item.LastWriteTime
                    Created    = $item.CreationTime
                    TreeLabel  = "$Prefix$connector$($item.Name)/"
                    Parent     = $ParentNode
                    Children   = New-Object System.Collections.Generic.List[object]
                    State      = [System.Windows.Forms.CheckState]::Unchecked
                    IsExpanded = $true
                    RowIndex   = -1
                }
                $nodes.Add($folderNode)
                if ($null -ne $ParentNode) { $ParentNode.Children.Add($folderNode) }

                $nextPrefix = $Prefix + $(if ($isLast) { "    " } else { "|   " })
                $subData = Build-TreeData -CurrentDir $item.FullName -Prefix $nextPrefix `
                    -ShowFiles $ShowFiles -ExcludedNames $ExcludedNames `
                    -ShowSize $ShowSize -ShowMod $ShowMod -ShowCre $ShowCre `
                    -ParentNode $folderNode

                $folderNode.Bytes = $subData.TotalBytes
                $totalBytes += $subData.TotalBytes

                $meta = Format-MetaPrefix -Bytes $subData.TotalBytes -Modified $item.LastWriteTime -Created $item.CreationTime `
                    -IsFile $false -ShowSize $ShowSize -ShowMod $ShowMod -ShowCre $ShowCre

                $lines.Add("$meta$Prefix$connector$($item.Name)/")
                foreach ($subLine in $subData.Lines) { $lines.Add($subLine) }
                foreach ($subNode in $subData.Nodes) { $nodes.Add($subNode) }
            } else {
                $fileNode = [PSCustomObject]@{
                    FullPath   = $item.FullName
                    Name       = $item.Name
                    IsDir      = $false
                    Bytes      = [long]$item.Length
                    Modified   = $item.LastWriteTime
                    Created    = $item.CreationTime
                    TreeLabel  = "$Prefix$connector$($item.Name)"
                    Parent     = $ParentNode
                    Children   = $null
                    State      = [System.Windows.Forms.CheckState]::Unchecked
                    IsExpanded = $true
                    RowIndex   = -1
                }
                $nodes.Add($fileNode)
                if ($null -ne $ParentNode) { $ParentNode.Children.Add($fileNode) }

                $totalBytes += $item.Length
                $meta = Format-MetaPrefix -Bytes $item.Length -Modified $item.LastWriteTime -Created $item.CreationTime `
                    -IsFile $true -ShowSize $ShowSize -ShowMod $ShowMod -ShowCre $ShowCre

                $lines.Add("$meta$Prefix$connector$($item.Name)")
            }
        }
    } catch {}

    return [PSCustomObject]@{
        TotalBytes = $totalBytes
        Lines      = $lines
        Nodes      = $nodes
    }
}

# Helper to update checked file counts in the SEL column (blank if 0) and total counter label
function Update-CheckedCountsRecursive {
    param([object]$Node)
    if (-not $Node.IsDir) {
        if ($Node.RowIndex -ge 0 -and $Node.RowIndex -lt $grid.Rows.Count) {
            $grid.Rows[$Node.RowIndex].Cells["CheckedCount"].Value = ""
        }
        return $(if ($Node.State -eq [System.Windows.Forms.CheckState]::Checked) { 1 } else { 0 })
    }

    $count = 0
    if ($null -ne $Node.Children) {
        foreach ($child in $Node.Children) {
            $count += Update-CheckedCountsRecursive -Node $child
        }
    }
    if ($Node.RowIndex -ge 0 -and $Node.RowIndex -lt $grid.Rows.Count) {
        $grid.Rows[$Node.RowIndex].Cells["CheckedCount"].Value = if ($count -gt 0) { "$count" } else { "" }
    }
    return $count
}

function Update-CheckedCounts {
    if ($null -eq $script:rootNode) {
        $lblSelectedCount.Text = "Selected: 0 files"
        return
    }
    $total = Update-CheckedCountsRecursive -Node $script:rootNode
    $unit = if ($total -eq 1) { "file" } else { "files" }
    $lblSelectedCount.Text = "Selected: $total $unit"
}

# Helper to update row visibility recursively while preserving child fold states
function Update-DescendantVisibility {
    param(
        [object]$Node,
        [bool]$ParentVisible
    )
    if (-not $Node.IsDir -or $null -eq $Node.Children) { return }

    $childrenVisible = $ParentVisible -and $Node.IsExpanded
    foreach ($child in $Node.Children) {
        if ($child.RowIndex -ge 0 -and $child.RowIndex -lt $grid.Rows.Count) {
            $grid.Rows[$child.RowIndex].Visible = $childrenVisible
        }
        if ($child.IsDir) {
            Update-DescendantVisibility -Node $child -ParentVisible $childrenVisible
        }
    }
}

# Helper to sync the Fold All / Unfold All button label with subfolder state
function Update-FoldAllButtonText {
    if ($null -eq $script:mergeNodes -or $script:mergeNodes.Count -eq 0) {
        $btnFoldAll.Text = "Fold All"
        return
    }
    $hasExpandedSubfolder = $false
    foreach ($n in $script:mergeNodes) {
        if ($n.IsDir -and $null -ne $n.Parent -and $null -ne $n.Children -and $n.Children.Count -gt 0 -and $n.IsExpanded) {
            $hasExpandedSubfolder = $true
            break
        }
    }
    $btnFoldAll.Text = if ($hasExpandedSubfolder) { "Fold All" } else { "Unfold All" }
}

# Helper to fold or unfold all subfolders while keeping the root expanded
function Set-AllSubfoldersExpanded {
    param([bool]$Expand)
    if ($null -eq $script:rootNode) { return }

    $grid.SuspendLayout()
    foreach ($n in $script:mergeNodes) {
        if ($n.IsDir -and $null -ne $n.Parent -and $null -ne $n.Children -and $n.Children.Count -gt 0) {
            $n.IsExpanded = $Expand
            if ($n.RowIndex -ge 0 -and $n.RowIndex -lt $grid.Rows.Count) {
                $grid.Rows[$n.RowIndex].Cells["Fold"].Value = if ($Expand) { $script:GlyphExpanded } else { $script:GlyphCollapsed }
            }
        }
    }
    $script:rootNode.IsExpanded = $true
    if ($script:rootNode.RowIndex -ge 0 -and $script:rootNode.RowIndex -lt $grid.Rows.Count) {
        $grid.Rows[$script:rootNode.RowIndex].Cells["Fold"].Value = $script:GlyphExpanded
    }
    Update-DescendantVisibility -Node $script:rootNode -ParentVisible $true
    $grid.ResumeLayout()
    Update-FoldAllButtonText
}

# Helper to toggle a folder's expanded/collapsed state
function Set-FolderExpanded {
    param(
        [object]$Node,
        [bool]$Expand
    )
    if ($null -eq $Node -or -not $Node.IsDir -or $null -eq $Node.Children -or $Node.Children.Count -eq 0) {
        return
    }
    if ($Node.IsExpanded -eq $Expand) { return }

    $Node.IsExpanded = $Expand
    if ($Node.RowIndex -ge 0 -and $Node.RowIndex -lt $grid.Rows.Count) {
        $grid.Rows[$Node.RowIndex].Cells["Fold"].Value = if ($Expand) { $script:GlyphExpanded } else { $script:GlyphCollapsed }
    }

    $grid.SuspendLayout()
    Update-DescendantVisibility -Node $Node -ParentVisible $true
    $grid.ResumeLayout()
    Update-FoldAllButtonText
}

# Helper to check if a node or any descendant is a checked file
function Test-HasSelectedFile {
    param([object]$Node)
    if (-not $Node.IsDir) {
        return ($Node.State -eq [System.Windows.Forms.CheckState]::Checked)
    }
    if ($null -eq $Node.Children) { return $false }
    foreach ($c in $Node.Children) {
        if (Test-HasSelectedFile -Node $c) { return $true }
    }
    return $false
}

# Build ASCII tree of ONLY the merged (checked) files and their parent folders
function Build-SelectedTreeLines {
    param(
        [object]$FolderNode,
        [string]$Prefix = ""
    )
    $lines = New-Object System.Collections.Generic.List[string]
    if ($null -eq $FolderNode.Children) { return $lines }

    $visibleChildren = @($FolderNode.Children | Where-Object { Test-HasSelectedFile -Node $_ })
    $count = $visibleChildren.Count

    for ($i = 0; $i -lt $count; $i++) {
        $child = $visibleChildren[$i]
        $isLast = ($i -eq ($count - 1))
        $connector = if ($isLast) { "+-- " } else { "|-- " }

        if ($child.IsDir) {
            $lines.Add("$Prefix$connector$($child.Name)/")
            $nextPrefix = $Prefix + $(if ($isLast) { "    " } else { "|   " })
            $subLines = Build-SelectedTreeLines -FolderNode $child -Prefix $nextPrefix
            foreach ($sl in $subLines) { $lines.Add($sl) }
        } else {
            $lines.Add("$Prefix$connector$($child.Name)")
        }
    }
    return $lines
}

# Helper to recursively set state on node and all descendants
function Set-NodeStateRecursive {
    param(
        [object]$Node,
        [System.Windows.Forms.CheckState]$NewState
    )
    $Node.State = $NewState
    if ($Node.RowIndex -ge 0 -and $Node.RowIndex -lt $grid.Rows.Count) {
        $grid.Rows[$Node.RowIndex].Cells["Merge"].Value = $NewState
    }
    if ($Node.IsDir -and $null -ne $Node.Children) {
        foreach ($child in $Node.Children) {
            Set-NodeStateRecursive -Node $child -NewState $NewState
        }
    }
}

# Helper to recompute parent states upward (Checked / Unchecked / Indeterminate)
function Update-AncestorStates {
    param([object]$Node)
    $parent = $Node.Parent
    while ($null -ne $parent) {
        $childCount = $parent.Children.Count
        if ($childCount -eq 0) {
            $newParentState = [System.Windows.Forms.CheckState]::Unchecked
        } else {
            $checkedCount = 0
            $uncheckedCount = 0
            foreach ($c in $parent.Children) {
                if ($c.State -eq [System.Windows.Forms.CheckState]::Checked) {
                    $checkedCount++
                } elseif ($c.State -eq [System.Windows.Forms.CheckState]::Unchecked) {
                    $uncheckedCount++
                }
            }
            if ($checkedCount -eq $childCount) {
                $newParentState = [System.Windows.Forms.CheckState]::Checked
            } elseif ($uncheckedCount -eq $childCount) {
                $newParentState = [System.Windows.Forms.CheckState]::Unchecked
            } else {
                $newParentState = [System.Windows.Forms.CheckState]::Indeterminate
            }
        }

        $parent.State = $newParentState
        if ($parent.RowIndex -ge 0 -and $parent.RowIndex -lt $grid.Rows.Count) {
            $grid.Rows[$parent.RowIndex].Cells["Merge"].Value = $newParentState
        }
        $parent = $parent.Parent
    }
}

# Helper to toggle a row's checkbox strictly between Checked and Unchecked
function Invoke-RowCheckboxToggle {
    param([int]$RowIndex)
    if ($script:isUpdatingChecks -or $RowIndex -lt 0 -or $RowIndex -ge $script:mergeNodes.Count) { return }

    $node = $script:mergeNodes[$RowIndex]
    if ($null -eq $node) { return }

    $script:isUpdatingChecks = $true
    try {
        $nextState = if ($node.State -eq [System.Windows.Forms.CheckState]::Checked) {
            [System.Windows.Forms.CheckState]::Unchecked
        } else {
            [System.Windows.Forms.CheckState]::Checked
        }

        Set-NodeStateRecursive -Node $node -NewState $nextState
        Update-AncestorStates -Node $node
        Update-CheckedCounts
        $grid.Invalidate()
    } finally {
        $script:isUpdatingChecks = $false
    }
}

# Helper to split filename into [BaseName, Extension] safely
function Split-SmartFileName {
    param([string]$FileName)

    $compoundExts = @(
        ".tar.gz", ".tar.bz2", ".tar.xz", ".tar.zst",
        ".d.ts", ".d.mts", ".d.cts",
        ".test.ts", ".test.tsx", ".test.js", ".test.jsx",
        ".spec.ts", ".spec.tsx", ".spec.js", ".spec.jsx",
        ".stories.tsx", ".stories.ts", ".stories.jsx", ".stories.js",
        ".module.css", ".module.scss", ".module.sass", ".module.less",
        ".min.js", ".min.css", ".config.js", ".config.ts", ".config.mjs",
        ".cy.ts", ".cy.js", ".e2e.ts", ".e2e.js"
    )

    $lower = $FileName.ToLowerInvariant()
    foreach ($ce in $compoundExts) {
        if ($lower.EndsWith($ce) -and $FileName.Length -gt $ce.Length) {
            return @{
                Base = $FileName.Substring(0, $FileName.Length - $ce.Length)
                Ext  = $FileName.Substring($FileName.Length - $ce.Length)
            }
        }
    }

    $lastDot = $FileName.LastIndexOf('.')
    if ($lastDot -le 0) {
        return @{ Base = $FileName; Ext = "" }
    }
    return @{
        Base = $FileName.Substring(0, $lastDot)
        Ext  = $FileName.Substring($lastDot)
    }
}

# Helper to group filenames by exact extension: {a,b,c}.ext
function Format-GroupedFiles {
    param([object[]]$Files)
    if (-not $Files -or $Files.Count -eq 0) { return "" }

    $parsed = foreach ($f in $Files) {
        $split = Split-SmartFileName -FileName $f.Name
        $isUnsafe = ($f.Name -match '[,{}]')
        [PSCustomObject]@{
            FullName = $f.Name
            Base     = $split.Base
            Ext      = $split.Ext
            GroupKey = if ($isUnsafe -or [string]::IsNullOrEmpty($split.Ext)) { "" } else { $split.Ext }
        }
    }

    $parts = @()
    $grouped = $parsed | Group-Object GroupKey | Sort-Object Name

    foreach ($g in $grouped) {
        if ($g.Count -eq 1 -or [string]::IsNullOrEmpty($g.Name)) {
            foreach ($item in ($g.Group | Sort-Object FullName)) {
                $parts += $item.FullName
            }
        } else {
            $names = $g.Group | Sort-Object Base | ForEach-Object { $_.Base }
            $parts += ("{" + ($names -join ",") + "}" + $g.Name)
        }
    }

    return ($parts -join ",")
}

# Recursive Ultra-Compact (AI Token-Optimized) Tree Builder
function Build-CompactTreeLines {
    param(
        [string]$CurrentDir,
        [string]$FolderLabel,
        [int]$Depth,
        [bool]$ShowFiles,
        [string[]]$ExcludedNames
    )

    $lines = New-Object System.Collections.Generic.List[string]
    $indent = " " * $Depth

    try {
        $fileSummary = ""
        if ($ShowFiles) {
            $files = @(Get-ChildItem -LiteralPath $CurrentDir -File -Force -ErrorAction SilentlyContinue |
                     Where-Object { $_.Name -ne $SelfName } |
                     Sort-Object Name)
            $fileSummary = Format-GroupedFiles -Files $files
        }

        if ($FolderLabel -ne "") {
            if ($fileSummary -ne "") {
                $lines.Add("$indent$FolderLabel/ $fileSummary")
            } else {
                $lines.Add("$indent$FolderLabel/")
            }
            $nextDepth = $Depth + 1
        } else {
            if ($fileSummary -ne "") {
                $lines.Add("./ $fileSummary")
            }
            $nextDepth = $Depth
        }

        $dirs = @(Get-ChildItem -LiteralPath $CurrentDir -Directory -Force -ErrorAction SilentlyContinue |
                Where-Object { $ExcludedNames -notcontains $_.Name } |
                Sort-Object Name)

        foreach ($d in $dirs) {
            $subLines = Build-CompactTreeLines -CurrentDir $d.FullName -FolderLabel $d.Name `
                -Depth $nextDepth -ShowFiles $ShowFiles -ExcludedNames $ExcludedNames
            foreach ($sl in $subLines) {
                $lines.Add($sl)
            }
        }
    } catch {}

    return $lines
}

# Helper to build plain text tree string (used by TextBox & Copy Tree)
function Build-PlainTreeText {
    param($RootName, $RootItem, $TreeData, $ShowSize, $ShowMod, $ShowCre)
    $sb = New-Object System.Text.StringBuilder

    if ($ShowSize -or $ShowMod -or $ShowCre) {
        $hdrParts = @()
        if ($ShowSize) { $hdrParts += "SIZE".PadRight(10) }
        if ($ShowMod)  { $hdrParts += "LAST MODIFIED".PadRight(18) }
        if ($ShowCre)  { $hdrParts += "FIRST CREATED".PadRight(18) }
        $headerLine = ($hdrParts -join " | ") + " | TREE"
        [void]$sb.AppendLine($headerLine)
        [void]$sb.AppendLine(("-" * ($headerLine.Length + 10)))
    }

    $rootMeta = Format-MetaPrefix -Bytes $TreeData.TotalBytes -Modified $RootItem.LastWriteTime -Created $RootItem.CreationTime `
        -IsFile $false -ShowSize $ShowSize -ShowMod $ShowMod -ShowCre $ShowCre
    [void]$sb.AppendLine("$rootMeta$RootName/")

    foreach ($line in $TreeData.Lines) {
        [void]$sb.AppendLine($line)
    }
    return $sb.ToString()
}

# Update UI Action
$updateTree = {
    $isMerge   = $chkMerge.Checked
    $isCompact = $chkCompact.Checked

    $chkCompact.Enabled       = -not $isMerge
    $chkMerge.Enabled         = -not $isCompact
    $chkSize.Enabled          = -not $isCompact
    $chkModified.Enabled      = -not $isCompact
    $chkCreated.Enabled       = -not $isCompact
    $btnMerge.Visible         = $isMerge
    $btnFoldAll.Visible       = $isMerge
    $lblSelectedCount.Visible = $isMerge

    $excludes = $txtExclude.Text -split "," | ForEach-Object { $_.Trim() } | Where-Object { $_ -ne "" }

    if ($isCompact) {
        $grid.Visible = $false
        $txtTree.Visible = $true
        $txtTree.Text = "Generating tree..."
        $form.Refresh()

        $sb = New-Object System.Text.StringBuilder
        $compactLines = Build-CompactTreeLines -CurrentDir $RootPath -FolderLabel "" -Depth 0 `
            -ShowFiles $chkFiles.Checked -ExcludedNames $excludes
        foreach ($line in $compactLines) {
            [void]$sb.AppendLine($line)
        }
        $txtTree.Text = $sb.ToString()
        return
    }

    $rootItem = Get-Item -LiteralPath $RootPath -Force
    $rootName = Split-Path -Path $RootPath -Leaf
    if (-not $rootName) { $rootName = $RootPath }

    $sSize = $chkSize.Checked
    $sMod  = $chkModified.Checked
    $sCre  = $chkCreated.Checked

    $rootNode = [PSCustomObject]@{
        FullPath   = $RootPath
        Name       = $rootName
        IsDir      = $true
        Bytes      = [long]0
        Modified   = $rootItem.LastWriteTime
        Created    = $rootItem.CreationTime
        TreeLabel  = "$rootName/"
        Parent     = $null
        Children   = New-Object System.Collections.Generic.List[object]
        State      = [System.Windows.Forms.CheckState]::Unchecked
        IsExpanded = $true
        RowIndex   = -1
    }
    $script:rootNode = $rootNode

    $treeData = Build-TreeData -CurrentDir $RootPath -Prefix "" `
        -ShowFiles $chkFiles.Checked -ExcludedNames $excludes `
        -ShowSize $sSize -ShowMod $sMod -ShowCre $sCre `
        -ParentNode $rootNode
    $rootNode.Bytes = $treeData.TotalBytes

    # Always keep plain tree text updated so Copy Tree works in both views
    $txtTree.Text = Build-PlainTreeText -RootName $rootName -RootItem $rootItem `
        -TreeData $treeData -ShowSize $sSize -ShowMod $sMod -ShowCre $sCre

    if ($isMerge) {
        $txtTree.Visible = $false
        $grid.Visible = $true

        $colSize.Visible = $sSize
        $colMod.Visible  = $sMod
        $colCre.Visible  = $sCre

        $script:isUpdatingChecks = $true
        $grid.SuspendLayout()
        $grid.Rows.Clear()
        $script:mergeNodes.Clear()

        $allNodes = New-Object System.Collections.Generic.List[object]
        $allNodes.Add($rootNode)
        foreach ($n in $treeData.Nodes) { $allNodes.Add($n) }

        foreach ($node in $allNodes) {
            $foldGlyph = ""
            if ($node.IsDir -and $null -ne $node.Children -and $node.Children.Count -gt 0) {
                $foldGlyph = $script:GlyphExpanded
            }

            $sizeText = if ($node.IsDir) { Format-ByteSize -Bytes $node.Bytes } else { "  " + (Format-ByteSize -Bytes $node.Bytes) }
            $modText  = $node.Modified.ToString("yyyy-MM-dd HH:mm")
            $creText  = $node.Created.ToString("yyyy-MM-dd HH:mm")

            $idx = $grid.Rows.Add(
                $foldGlyph,
                [System.Windows.Forms.CheckState]::Unchecked,
                "",
                $sizeText,
                $modText,
                $creText,
                $node.TreeLabel
            )
            $node.RowIndex = $idx
            if ($node.IsDir) {
                $grid.Rows[$idx].DefaultCellStyle.Font = New-Object System.Drawing.Font("Consolas", 9.5, [System.Drawing.FontStyle]::Bold)
                $grid.Rows[$idx].DefaultCellStyle.BackColor = [System.Drawing.Color]::FromArgb(248, 250, 252)
            }
            $script:mergeNodes.Add($node)
        }

        $grid.ResumeLayout()
        $script:isUpdatingChecks = $false
        Update-CheckedCounts
        Update-FoldAllButtonText
    } else {
        $grid.Visible = $false
        $txtTree.Visible = $true
    }
}

# Handle manual clicks on Fold triangle and Checkbox columns
$grid.Add_CellClick({
    param($sender, $e)
    if ($e.RowIndex -lt 0) { return }
    $node = $script:mergeNodes[$e.RowIndex]
    if ($null -eq $node) { return }

    if ($e.ColumnIndex -eq $colFold.Index) {
        if ($node.IsDir -and $null -ne $node.Children -and $node.Children.Count -gt 0) {
            Set-FolderExpanded -Node $node -Expand (-not $node.IsExpanded)
        }
    } elseif ($e.ColumnIndex -eq $colCheck.Index) {
        Invoke-RowCheckboxToggle -RowIndex $e.RowIndex
    }
})

# Handle Fold All / Unfold All button click
$btnFoldAll.Add_Click({
    $shouldFold = ($btnFoldAll.Text -eq "Fold All")
    Set-AllSubfoldersExpanded -Expand (-not $shouldFold)
})

# Handle Spacebar (check/uncheck) and Left/Right Arrow (fold/unfold)
$grid.Add_KeyDown({
    param($sender, $e)
    if ($null -eq $grid.CurrentRow) { return }
    $rowIdx = $grid.CurrentRow.Index
    $node = $script:mergeNodes[$rowIdx]

    if ($e.KeyCode -eq [System.Windows.Forms.Keys]::Space) {
        $e.SuppressKeyPress = $true
        Invoke-RowCheckboxToggle -RowIndex $rowIdx
    } elseif ($e.KeyCode -eq [System.Windows.Forms.Keys]::Left -and $node.IsDir) {
        $e.SuppressKeyPress = $true
        Set-FolderExpanded -Node $node -Expand $false
    } elseif ($e.KeyCode -eq [System.Windows.Forms.Keys]::Right -and $node.IsDir) {
        $e.SuppressKeyPress = $true
        Set-FolderExpanded -Node $node -Expand $true
    }
})

# Change cursor to hand over clickable Fold triangles
$grid.Add_CellMouseEnter({
    param($sender, $e)
    if ($e.RowIndex -ge 0 -and $e.ColumnIndex -eq $colFold.Index) {
        $node = $script:mergeNodes[$e.RowIndex]
        if ($node.IsDir -and $null -ne $node.Children -and $node.Children.Count -gt 0) {
            $grid.Cursor = [System.Windows.Forms.Cursors]::Hand
            return
        }
    }
    $grid.Cursor = [System.Windows.Forms.Cursors]::Default
})

# Merge Selected Files into a single .txt file in the same directory
$btnMerge.Add_Click({
    $selectedFiles = @($script:mergeNodes | Where-Object {
        (-not $_.IsDir) -and ($_.State -eq [System.Windows.Forms.CheckState]::Checked)
    })

    if ($selectedFiles.Count -eq 0) {
        [System.Windows.Forms.MessageBox]::Show(
            "No files are checked for merging. Check one or more files (or a folder) first.",
            "Nothing Selected",
            [System.Windows.Forms.MessageBoxButtons]::OK,
            [System.Windows.Forms.MessageBoxIcon]::Information
        ) | Out-Null
        return
    }

    $timestamp = (Get-Date).ToString("yyyyMMdd_HHmmss")
    $outFileName = "merged_files_$timestamp.txt"
    $outPath = Join-Path -Path $RootPath -ChildPath $outFileName

    $rootNormalized = $RootPath.TrimEnd('\', '/')
    $dividerMajor = "=" * 80
    $dividerMinor = "-" * 80

    $sb = New-Object System.Text.StringBuilder
    [void]$sb.AppendLine($dividerMajor)
    [void]$sb.AppendLine("MERGED FILES EXPORT")
    [void]$sb.AppendLine("Directory : $RootPath")
    [void]$sb.AppendLine("Created   : $((Get-Date).ToString('yyyy-MM-dd HH:mm:ss'))")
    [void]$sb.AppendLine("File Count: $($selectedFiles.Count)")
    [void]$sb.AppendLine($dividerMajor)
    [void]$sb.AppendLine()

    # Merged Files Tree Header
    [void]$sb.AppendLine("MERGED FILES TREE:")
    [void]$sb.AppendLine($dividerMinor)
    if ($null -ne $script:rootNode) {
        [void]$sb.AppendLine("$($script:rootNode.Name)/")
        $selectedTreeLines = Build-SelectedTreeLines -FolderNode $script:rootNode -Prefix ""
        foreach ($tl in $selectedTreeLines) {
            [void]$sb.AppendLine($tl)
        }
    }
    [void]$sb.AppendLine($dividerMinor)
    [void]$sb.AppendLine()

    $mergedCount = 0
    $errorCount = 0

    foreach ($fileNode in $selectedFiles) {
        $relPath = $fileNode.FullPath
        if ($relPath.StartsWith($rootNormalized, [System.StringComparison]::OrdinalIgnoreCase)) {
            $relPath = $relPath.Substring($rootNormalized.Length).TrimStart('\', '/')
        }

        [void]$sb.AppendLine($dividerMajor)
        [void]$sb.AppendLine("FILE: $relPath")
        [void]$sb.AppendLine("PATH: $($fileNode.FullPath)")
        [void]$sb.AppendLine($dividerMinor)

        try {
            $content = [System.IO.File]::ReadAllText($fileNode.FullPath)
            [void]$sb.Append($content)
            if ($content.Length -gt 0 -and -not $content.EndsWith("`n")) {
                [void]$sb.AppendLine()
            }
            $mergedCount++
        } catch {
            [void]$sb.AppendLine("[ERROR READING FILE: $($_.Exception.Message)]")
            $errorCount++
        }

        [void]$sb.AppendLine($dividerMinor)
        [void]$sb.AppendLine("END OF FILE: $relPath")
        [void]$sb.AppendLine()
    }

    try {
        [System.IO.File]::WriteAllText($outPath, $sb.ToString(), [System.Text.Encoding]::UTF8)

        $msg = "Merged $mergedCount file(s) into:`n$outFileName"
        if ($errorCount -gt 0) { $msg += "`n($errorCount file(s) could not be read.)" }

        $btnMerge.Text = "Merged!"
        $timer = New-Object System.Windows.Forms.Timer
        $timer.Interval = 1800
        $timer.Add_Tick({
            $btnMerge.Text = "Merge Selected (.txt)"
            $this.Stop()
            $this.Dispose()
        })
        $timer.Start()

        [System.Windows.Forms.MessageBox]::Show(
            $msg,
            "Merge Complete",
            [System.Windows.Forms.MessageBoxButtons]::OK,
            [System.Windows.Forms.MessageBoxIcon]::Information
        ) | Out-Null
    } catch {
        [System.Windows.Forms.MessageBox]::Show(
            "Failed to write merged file:`n$($_.Exception.Message)",
            "Merge Error",
            [System.Windows.Forms.MessageBoxButtons]::OK,
            [System.Windows.Forms.MessageBoxIcon]::Error
        ) | Out-Null
    }
})

# Event Handlers
$chkFiles.Add_CheckedChanged($updateTree)
$chkSize.Add_CheckedChanged($updateTree)
$chkModified.Add_CheckedChanged($updateTree)
$chkCreated.Add_CheckedChanged($updateTree)
$chkCompact.Add_CheckedChanged($updateTree)
$chkMerge.Add_CheckedChanged($updateTree)
$btnRefresh.Add_Click($updateTree)

$txtExclude.Add_KeyDown({
    if ($_.KeyCode -eq [System.Windows.Forms.Keys]::Enter) {
        $_.SuppressKeyPress = $true
        & $updateTree
    }
})

$btnCopy.Add_Click({
    if (-not [string]::IsNullOrEmpty($txtTree.Text)) {
        [System.Windows.Forms.Clipboard]::SetText($txtTree.Text)
        $btnCopy.Text = "Copied!"
        $timer = New-Object System.Windows.Forms.Timer
        $timer.Interval = 1500
        $timer.Add_Tick({
            $btnCopy.Text = "Copy Tree"
            $this.Stop()
            $this.Dispose()
        })
        $timer.Start()
    }
})

# Initial Load & Show
$form.Add_Shown($updateTree)
$form.Activate()
[void]$form.ShowDialog()
