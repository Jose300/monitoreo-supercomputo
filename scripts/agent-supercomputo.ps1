# Agente ligero de monitoreo para Supercomputos (Windows PowerShell)
# Ejecutar como Administrador en cada PC (LOVELACE, HAYFORD, TURING, HUMBOLDT):
# powershell -ExecutionPolicy Bypass -File .\agent-supercomputo.ps1

param(
    [int]$Port = 9100
)

$listener = New-Object System.Net.HttpListener
$listener.Prefixes.Add("http://+:$Port/")
$listener.Start()
Write-Host "Agente Supercomputo escuchando en puerto $Port..." -ForegroundColor Green

while ($listener.IsListening) {
    $context = $listener.GetContext()
    $request = $context.Request
    $response = $context.Response

    if ($request.Url.AbsolutePath -eq "/metrics") {
        # Discos
        $disks = Get-CimInstance Win32_LogicalDisk -Filter "DriveType=3" | ForEach-Object {
            $total = [math]::Round($_.Size / 1GB, 2)
            $free = [math]::Round($_.FreeSpace / 1GB, 2)
            $used = [math]::Round($total - $free, 2)
            $pct = if ($total -gt 0) { [math]::Round(($used / $total) * 100, 1) } else { 0 }
            @{
                drive = $_.DeviceID
                label = if ($_.VolumeName) { $_.VolumeName } else { "Disco Local" }
                total_gb = $total
                used_gb = $used
                free_gb = $free
                percent = $pct
                health = "Saludable"
                temp_c = $null
            }
        }

        # RAM
        $os = Get-CimInstance Win32_OperatingSystem
        $ramTotal = [math]::Round($os.TotalVisibleMemorySize / 1MB, 2)
        $ramFree = [math]::Round($os.FreePhysicalMemory / 1MB, 2)
        $ramUsed = [math]::Round($ramTotal - $ramFree, 2)

        # Top 10 procesos por RAM
        $processes = Get-Process | Sort-Object WorkingSet64 -Descending | Select-Object -First 10 | ForEach-Object {
            @{
                pid = $_.Id
                name = $_.ProcessName
                cpu = [math]::Round($_.CPU, 1)
                ram_mb = [math]::Round($_.WorkingSet64 / 1MB, 0)
                user = "Windows"
            }
        }

        # Usuarios activos
        $users = @()
        $quser = quser 2>$null
        if ($quser) {
            $quser | Select-Object -Skip 1 | ForEach-Object {
                $parts = ($_ -replace '\s{2,}', '|').Split('|')
                if ($parts.Count -ge 5) {
                    $users += @{
                        username = $parts[0].Trim('> ')
                        session = $parts[1]
                        state = $parts[3]
                        idle_time = $parts[4]
                    }
                } elseif ($parts.Count -eq 4) {
                    $users += @{
                        username = $parts[0].Trim('> ')
                        session = "Desconectado"
                        state = $parts[2]
                        idle_time = $parts[3]
                    }
                }
            }
        }

        $physicalDisksCount = @(Get-CimInstance Win32_DiskDrive).Count

        # Hardware: CPU, GPU y Tipo RAM
        $cpu = Get-CimInstance Win32_Processor | Select-Object -First 1
        $cpuInfo = if ($cpu) { "$($cpu.Name.Trim()) ($($cpu.NumberOfCores) núcleos)" } else { $null }

        $gpu = Get-CimInstance Win32_VideoController | Where-Object { $_.Name -notmatch "Basic|Microsoft" } | Select-Object -First 1
        if (-not $gpu) { $gpu = Get-CimInstance Win32_VideoController | Select-Object -First 1 }
        $gpuInfo = if ($gpu) {
            $vramGb = if ($gpu.AdapterRAM -gt 0) { [math]::Round($gpu.AdapterRAM / 1GB, 0) } else { 0 }
            if ($vramGb -gt 0) { "$($gpu.Name.Trim()) ($vramGb GB)" } else { $gpu.Name.Trim() }
        } else { $null }

        $mem = Get-CimInstance Win32_PhysicalMemory | Select-Object -First 1
        $ramType = switch ($mem.SMBIOSMemoryType) {
            24 { "DDR3" }
            26 { "DDR4" }
            34 { "DDR5" }
            default { $null }
        }

        $payload = @{
            physical_disks_count = $physicalDisksCount
            cpu_info = $cpuInfo
            gpu_info = $gpuInfo
            ram_type = $ramType
            disks = @($disks)
            ram_total_gb = $ramTotal
            ram_used_gb = $ramUsed
            processes = @($processes)
            active_users = @($users)
        } | ConvertTo-Json -Depth 4

        $buffer = [System.Text.Encoding]::UTF8.GetBytes($payload)
        $response.ContentType = "application/json"
        $response.ContentLength64 = $buffer.Length
        $response.OutputStream.Write($buffer, 0, $buffer.Length)
    } else {
        $response.StatusCode = 404
    }
    $response.Close()
}
