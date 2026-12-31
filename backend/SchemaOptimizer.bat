@echo off
setlocal
title Schema CSV Optimizer for AI

:: Check if a file was dragged onto the .bat, otherwise open a file picker
set "INPUT_CSV=%~1"

powershell -NoProfile -ExecutionPolicy Bypass -Command ^
    "$inFile = '%INPUT_CSV%';" ^
    "Add-Type -AssemblyName System.Windows.Forms;" ^
    "if (-not $inFile -or -not (Test-Path $inFile)) {" ^
    "    $dlg = New-Object System.Windows.Forms.OpenFileDialog;" ^
    "    $dlg.Filter = 'CSV Files (*.csv)|*.csv|All Files (*.*)|*.*';" ^
    "    $dlg.Title = 'Select phpMyAdmin Schema CSV';" ^
    "    if ($dlg.ShowDialog() -eq 'OK') { $inFile = $dlg.FileName } else { exit }" ^
    "}" ^
    "$rows = Import-Csv -Path $inFile;" ^
    "$out = New-Object System.Collections.Generic.List[string];" ^
    "$grouped = $rows | Group-Object -Property table;" ^
    "foreach ($tbl in $grouped) {" ^
    "    $out.Add('[' + $tbl.Name + ']');" ^
    "    foreach ($r in $tbl.Group) {" ^
    "        $type = $r.type;" ^
    "        if ($r.null -eq 'YES') { $type += '?' }" ^
    "        $tags = @();" ^
    "        if ($r.key -eq 'PRI') { $tags += 'PK' }" ^
    "        elseif ($r.key -eq 'UNI') { $tags += 'UQ' }" ^
    "        elseif ($r.key -eq 'MUL' -and ($r.fk_ref -eq 'NULL' -or -not $r.fk_ref)) { $tags += 'IDX' }" ^
    "        if ($r.extra -match 'auto_increment') { $tags += 'AI' }" ^
    "        elseif ($r.extra -and $r.extra -ne 'NULL') { $tags += $r.extra }" ^
    "        if ($r.default -and $r.default -ne 'NULL') { $tags += '=' + $r.default }" ^
    "        $line = '  ' + $r.col + ': ' + $type;" ^
    "        if ($tags.Count -gt 0) { $line += ' [' + ($tags -join ',') + ']' }" ^
    "        if ($r.fk_ref -and $r.fk_ref -ne 'NULL') {" ^
    "            $fk = ' -> ' + $r.fk_ref;" ^
    "            $rules = @();" ^
    "            if ($r.on_delete -and $r.on_delete -notin @('NULL','NO ACTION')) { $rules += 'DEL:' + $r.on_delete }" ^
    "            if ($r.on_update -and $r.on_update -notin @('NULL','NO ACTION')) { $rules += 'UPD:' + $r.on_update }" ^
    "            if ($rules.Count -gt 0) { $fk += ' (' + ($rules -join ',') + ')' }" ^
    "            $line += $fk;" ^
    "        }" ^
    "        $out.Add($line);" ^
    "    }" ^
    "}" ^
    "$resultText = $out -join [Environment]::NewLine;" ^
    "$outFile = [System.IO.Path]::ChangeExtension($inFile, $null).TrimEnd('.') + '_optimized.txt';" ^
    "[System.IO.File]::WriteAllText($outFile, $resultText, [System.Text.Encoding]::UTF8);" ^
    "Set-Clipboard -Value $resultText;" ^
    "$origSize = (Get-Item $inFile).Length;" ^
    "$newSize = [System.Text.Encoding]::UTF8.GetByteCount($resultText);" ^
    "$saved = [math]::Round((1 - ($newSize / $origSize)) * 100, 1);" ^
    "[void][System.Windows.Forms.MessageBox]::Show(\"Size reduced by $saved%% ($origSize to $newSize bytes).`nSaved to: $outFile`nOptimized schema copied to clipboard!\", 'Schema Optimizer');"

endlocal
