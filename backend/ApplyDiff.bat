@echo off
setlocal
set "BAT_SELF=%~f0"
set "ORIG_ARG=%~1"
set "DIFF_ARG=%~2"

powershell -STA -NoProfile -ExecutionPolicy Bypass -Command ^
  "$m = '###' + 'PS_CODE' + '###'; $c = [IO.File]::ReadAllText($env:BAT_SELF); $code = ($c -split $m, 2)[1]; & ([scriptblock]::Create($code)) $env:ORIG_ARG $env:DIFF_ARG"

set "RC=%errorlevel%"
if not "%RC%"=="0" (
    echo.
    pause
)
exit /b %RC%

###PS_CODE###
param([string]$OrigPath, [string]$DiffPath)

Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

function Fail([string]$msg) {
    Write-Host ""
    Write-Host "[ERROR] $msg" -ForegroundColor Red
    exit 1
}

# 1. Pick original file if not passed as arg
if ([string]::IsNullOrWhiteSpace($OrigPath)) {
    $dlg = New-Object System.Windows.Forms.OpenFileDialog
    $dlg.Title = 'Select the ORIGINAL file'
    if ($dlg.ShowDialog() -ne 'OK') {
        Write-Host 'Cancelled: No original file selected.'
        exit 0
    }
    $OrigPath = $dlg.FileName
}
if (-not (Test-Path -LiteralPath $OrigPath -PathType Leaf)) {
    Fail "Original file not found: $OrigPath"
}

$OrigFileName = [IO.Path]::GetFileName($OrigPath)

# 2. Get diff text (from file arg or popup GUI)
if ([string]::IsNullOrWhiteSpace($DiffPath)) {
    $form = New-Object System.Windows.Forms.Form
    $form.Text = 'Apply Diff (Standalone)'
    $form.Size = New-Object System.Drawing.Size(760, 520)
    $form.MinimumSize = New-Object System.Drawing.Size(560, 360)
    $form.StartPosition = 'CenterScreen'

    $btnOpen = New-Object System.Windows.Forms.Button
    $btnOpen.Text = 'Open Diff File...'
    $btnOpen.Location = New-Object System.Drawing.Point(12, 12)
    $btnOpen.Size = New-Object System.Drawing.Size(130, 32)

    $btnPaste = New-Object System.Windows.Forms.Button
    $btnPaste.Text = 'Paste Diff'
    $btnPaste.Location = New-Object System.Drawing.Point(150, 12)
    $btnPaste.Size = New-Object System.Drawing.Size(100, 32)

    $btnCopyPrompt = New-Object System.Windows.Forms.Button
    $btnCopyPrompt.Text = 'Copy AI Prompt'
    $btnCopyPrompt.Location = New-Object System.Drawing.Point(258, 12)
    $btnCopyPrompt.Size = New-Object System.Drawing.Size(120, 32)

    $lblStatus = New-Object System.Windows.Forms.Label
    $lblStatus.Text = 'Open a file, paste a diff, or copy the AI prompt.'
    $lblStatus.Location = New-Object System.Drawing.Point(390, 20)
    $lblStatus.Size = New-Object System.Drawing.Size(342, 20)
    $lblStatus.Anchor = 'Top, Left, Right'
    $lblStatus.ForeColor = [System.Drawing.Color]::DimGray

    $txt = New-Object System.Windows.Forms.TextBox
    $txt.Multiline = $true
    $txt.ScrollBars = 'Both'
    $txt.WordWrap = $false
    $txt.AcceptsTab = $true
    $txt.Font = New-Object System.Drawing.Font('Consolas', 10)
    $txt.Location = New-Object System.Drawing.Point(12, 54)
    $txt.Size = New-Object System.Drawing.Size(720, 370)
    $txt.Anchor = 'Top, Bottom, Left, Right'

    $btnApply = New-Object System.Windows.Forms.Button
    $btnApply.Text = 'Apply Diff'
    $btnApply.Location = New-Object System.Drawing.Point(536, 434)
    $btnApply.Size = New-Object System.Drawing.Size(95, 32)
    $btnApply.Anchor = 'Bottom, Right'

    $btnCancel = New-Object System.Windows.Forms.Button
    $btnCancel.Text = 'Cancel'
    $btnCancel.Location = New-Object System.Drawing.Point(637, 434)
    $btnCancel.Size = New-Object System.Drawing.Size(95, 32)
    $btnCancel.Anchor = 'Bottom, Right'
    $btnCancel.DialogResult = [System.Windows.Forms.DialogResult]::Cancel

    $btnOpen.Add_Click({
        $od = New-Object System.Windows.Forms.OpenFileDialog
        $od.Title = 'Select DIFF / PATCH file'
        $od.Filter = 'Diff/Patch files (*.diff;*.patch;*.txt)|*.diff;*.patch;*.txt|All files (*.*)|*.*'
        if ($od.ShowDialog() -eq 'OK') {
            $txt.Text = [IO.File]::ReadAllText($od.FileName)
            $lblStatus.Text = 'Loaded: ' + [IO.Path]::GetFileName($od.FileName)
        }
    })

    $btnPaste.Add_Click({
        if ([System.Windows.Forms.Clipboard]::ContainsText()) {
            $txt.Text = [System.Windows.Forms.Clipboard]::GetText()
            $lblStatus.Text = 'Pasted from clipboard.'
        } else {
            [System.Windows.Forms.MessageBox]::Show('Clipboard does not contain text.', 'Paste Diff', 'OK', 'Information') | Out-Null
        }
    })

    $btnCopyPrompt.Add_Click({
        $prompt = @"
Output your changes ONLY as a single standard unified diff inside a ``````diff code block for the file "$OrigFileName" so my patch tool can apply it cleanly:
- Include headers: --- a/$OrigFileName and +++ b/$OrigFileName
- Use standard hunk headers: @@ -oldStart,oldCount +newStart,newCount @@
- Include 3 unchanged context lines before and after each change, each prefixed with a single space (" ").
- Prefix removed lines with "-" and added lines with "+".
- Keep blank context lines as a single space (" "), not completely empty.
- Never omit or abbreviate code with "..." or comments like "// unchanged".
- Preserve exact indentation, characters, and line order from the original file.
- Double-check line numbers and hunk counts against the original file.
- Output only one diff covering all edits to "$OrigFileName" (no multiple patches for the same file).
"@
        [System.Windows.Forms.Clipboard]::SetText($prompt)
        $lblStatus.Text = 'AI prompt copied to clipboard!'
    })

    $script:diffText = $null
    $btnApply.Add_Click({
        if ([string]::IsNullOrWhiteSpace($txt.Text)) {
            [System.Windows.Forms.MessageBox]::Show('Please open or paste a diff first.', 'No Diff Input', 'OK', 'Warning') | Out-Null
            return
        }
        $script:diffText = $txt.Text
        $form.DialogResult = [System.Windows.Forms.DialogResult]::OK
        $form.Close()
    })

    $form.CancelButton = $btnCancel
    $form.Controls.AddRange(@($btnOpen, $btnPaste, $btnCopyPrompt, $lblStatus, $txt, $btnApply, $btnCancel))
    if ($form.ShowDialog() -ne [System.Windows.Forms.DialogResult]::OK) {
        Write-Host 'Cancelled: No diff provided.'
        exit 0
    }
    $diffRaw = $script:diffText
} else {
    if (-not (Test-Path -LiteralPath $DiffPath -PathType Leaf)) {
        Fail "Diff file not found: $DiffPath"
    }
    $diffRaw = [IO.File]::ReadAllText($DiffPath)
}

# 3. Parse unified diff into hunks (ignores wrong line counts)
$diffLines = ($diffRaw -replace "`r`n", "`n" -replace "`r", "`n") -split "`n"
$hunks = New-Object System.Collections.Generic.List[object]
$current = $null

for ($i = 0; $i -lt $diffLines.Count; $i++) {
    $line = $diffLines[$i]
    if ($line -match '^@@\s+-(\d+)(?:,\d+)?\s+\+\d+(?:,\d+)?\s+@@') {
        $current = [PSCustomObject]@{
            StartLine = [int]$matches[1]
            OldLines  = New-Object System.Collections.Generic.List[string]
            NewLines  = New-Object System.Collections.Generic.List[string]
        }
        $hunks.Add($current)
        continue
    }
    if ($null -eq $current) { continue }
    if ($line -match '^(---|(\+\+\+)|diff --git|index )') {
        $current = $null
        continue
    }
    if ($line.StartsWith('\')) { continue } # "\ No newline at end of file"

    if ($line.StartsWith('-')) {
        $current.OldLines.Add($line.Substring(1))
    } elseif ($line.StartsWith('+')) {
        $current.NewLines.Add($line.Substring(1))
    } elseif ($line.StartsWith(' ')) {
        $txtLine = $line.Substring(1)
        $current.OldLines.Add($txtLine)
        $current.NewLines.Add($txtLine)
    } elseif ($line -eq '') {
        # Treat blank line inside a hunk as a context blank line (unless trailing EOF)
        if ($i -lt $diffLines.Count - 1) {
            $current.OldLines.Add('')
            $current.NewLines.Add('')
        }
    }
}

if ($hunks.Count -eq 0) {
    Fail 'No valid unified diff hunks (@@ -x,y +a,b @@) found in the input.'
}

# 4. Read original file and detect line endings
$origRaw = [IO.File]::ReadAllText($OrigPath)
$eol = if ($origRaw.Contains("`r`n")) { "`r`n" } else { "`n" }
$fileLines = New-Object System.Collections.Generic.List[string]
$fileLines.AddRange([string[]](($origRaw -replace "`r`n", "`n" -replace "`r", "`n") -split "`n"))

function LinesMatch([string]$a, [string]$b, [bool]$ignoreWs) {
    if ($ignoreWs) {
        return ($a.Trim() -eq $b.Trim())
    }
    return ($a -eq $b)
}

function FindHunkIndex([object]$lines, [object]$oldLines, [int]$expectedIdx) {
    if ($oldLines.Count -eq 0) { return [Math]::Max(0, [Math]::Min($expectedIdx, $lines.Count)) }
    $maxStart = $lines.Count - $oldLines.Count
    if ($maxStart -lt 0) { return -1 }

    # Try exact match first, then whitespace-trimmed match, searching outward from expected line
    foreach ($ignoreWs in @($false, $true)) {
        $clamp = [Math]::Max(0, [Math]::Min($expectedIdx, $maxStart))
        if ((0..($oldLines.Count - 1) | Where-Object { -not (LinesMatch $lines[$clamp + $_] $oldLines[$_] $ignoreWs) }).Count -eq 0) {
            return $clamp
        }
        $candidates = New-Object System.Collections.Generic.List[int]
        for ($s = 0; $s -le $maxStart; $s++) {
            $ok = $true
            for ($k = 0; $k -lt $oldLines.Count; $k++) {
                if (-not (LinesMatch $lines[$s + $k] $oldLines[$k] $ignoreWs)) {
                    $ok = $false
                    break
                }
            }
            if ($ok) { $candidates.Add($s) }
        }
        if ($candidates.Count -gt 0) {
            return ($candidates | Sort-Object { [Math]::Abs($_ - $expectedIdx) } | Select-Object -First 1)
        }
    }
    return -1
}

# 5. Apply hunks with running offset
$offset = 0
for ($h = 0; $h -lt $hunks.Count; $h++) {
    $hk = $hunks[$h]
    $expected = ($hk.StartLine - 1) + $offset
    $idx = FindHunkIndex $fileLines $hk.OldLines $expected
    if ($idx -lt 0) {
        $preview = if ($hk.OldLines.Count -gt 0) { $hk.OldLines[0] } else { '(empty)' }
        Fail "Hunk #$($h + 1) (near line $($hk.StartLine)) did not match the original file.`nFirst unmatched line: $preview"
    }
    $fileLines.RemoveRange($idx, $hk.OldLines.Count)
    $fileLines.InsertRange($idx, $hk.NewLines)
    $offset += ($hk.NewLines.Count - $hk.OldLines.Count)
}

# 6. Backup original and write patched file
$dir  = [IO.Path]::GetDirectoryName($OrigPath)
$name = [IO.Path]::GetFileNameWithoutExtension($OrigPath)
$ext  = [IO.Path]::GetExtension($OrigPath)
$backup = Join-Path $dir "$name.bak$ext"
$count = 2
while (Test-Path -LiteralPath $backup) {
    $backup = Join-Path $dir "$name.bak_$count$ext"
    $count++
}

Copy-Item -LiteralPath $OrigPath -Destination $backup -Force
$output = $fileLines -join $eol
[IO.File]::WriteAllText($OrigPath, $output, (New-Object Text.UTF8Encoding($false)))

Write-Host ""
Write-Host "[SUCCESS] File updated! ($($hunks.Count) hunk(s) applied)" -ForegroundColor Green
Write-Host "  Original saved as : $backup"
Write-Host "  Updated file      : $OrigPath"
Write-Host ""
Read-Host "Press Enter to exit" | Out-Null
