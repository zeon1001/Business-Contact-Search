<?php
header('Content-Type: application/json');

try {
    // === CPU Usage ===
    // Read /proc/stat twice with 200ms gap to compute delta
    $stat1 = file('/proc/stat');
    usleep(200000);
    $stat2 = file('/proc/stat');

    $cpu1 = parseCpuLine($stat1[0]);
    $cpu2 = parseCpuLine($stat2[0]);

    $idle_delta = $cpu2['idle'] - $cpu1['idle'];
    $total_delta = $cpu2['total'] - $cpu1['total'];
    $cpu_percent = ($total_delta > 0)
        ? round(100 * (1 - $idle_delta / $total_delta), 1)
        : 0;

    $cores = (int) trim(shell_exec('nproc 2>/dev/null')) ?: 1;

    // === RAM Usage ===
    $meminfo = file('/proc/meminfo');
    $mem = parseMeminfo($meminfo);
    $ram_total = ($mem['MemTotal'] ?? 0) * 1024;
    $ram_available = ($mem['MemAvailable'] ?? $ram_total) * 1024;
    $ram_used = $ram_total - $ram_available;
    $ram_percent = ($ram_total > 0)
        ? round(($ram_used / $ram_total) * 100, 1)
        : 0;

    // === Disk I/O ===
    $diskstats = file('/proc/diskstats');
    $bytes_read = 0;
    $bytes_written = 0;
    foreach ($diskstats as $line) {
        $parts = preg_split('/\s+/', trim($line));
        if (count($parts) < 10) continue;
        $device = $parts[2];
        // Only aggregate physical disks (not partitions)
        if (preg_match('/^(sd[a-z]+|nvme\d+n\d+|vd[a-z]+|xvd[a-z]+)$/', $device)) {
            $bytes_read += (int)$parts[5] * 512;
            $bytes_written += (int)$parts[9] * 512;
        }
    }

    echo json_encode([
        'success' => true,
        'cpu' => [
            'percent' => $cpu_percent,
            'cores' => $cores,
        ],
        'ram' => [
            'total' => $ram_total,
            'used' => $ram_used,
            'available' => $ram_available,
            'percent' => $ram_percent,
        ],
        'disk' => [
            'bytes_read' => $bytes_read,
            'bytes_written' => $bytes_written,
        ],
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function parseCpuLine($line) {
    $parts = preg_split('/\s+/', trim($line));
    // parts: cpu user nice system idle iowait irq softirq steal
    $vals = array_map('intval', array_slice($parts, 1));
    $idle = ($vals[3] ?? 0) + ($vals[4] ?? 0); // idle + iowait
    $total = array_sum($vals);
    return ['idle' => $idle, 'total' => $total];
}

function parseMeminfo($lines) {
    $result = [];
    foreach ($lines as $line) {
        if (preg_match('/^(\w+):\s+(\d+)/', $line, $m)) {
            $result[$m[1]] = (int) $m[2];
        }
    }
    return $result;
}
