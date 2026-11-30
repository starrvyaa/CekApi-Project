<?php
/**
 * GET /api/notifications.php - daftar notifikasi real-time (data sensor & kontrol alat IoT)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login_api();

try {
    $pdo   = db();
    $items = [];

    $fmt = static function ($v, string $suffix = ''): string {
        if ($v === null || $v === '') {
            return '-';
        }
        return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') . $suffix;
    };

    // 1. Notifikasi aktivitas kontrol perangkat (Buzzer, LED, Kipas) dari tabel riwayat
    try {
        $stAct = $pdo->query(
            "SELECT id, jenis_sensor, nilai, status, pesan, created_at
             FROM riwayat
             WHERE sumber = 'manual'
             ORDER BY id DESC
             LIMIT 15"
        );
        foreach ($stAct->fetchAll() as $a) {
            $jenis = strtolower(trim((string) $a['jenis_sensor']));
            $type  = 'control';
            if (str_contains($jenis, 'led')) {
                $type = 'led';
            } elseif (str_contains($jenis, 'kipas')) {
                $type = 'kipas';
            } elseif (str_contains($jenis, 'buzzer')) {
                $type = 'buzzer';
            }

            $items[] = [
                'id'    => 'act-' . (int) $a['id'],
                'ts'    => (int) strtotime((string) $a['created_at']),
                'time'  => fmt_waktu((string) $a['created_at']),
                'type'  => $type,
                'title' => (string) $a['pesan'],
                'desc'  => 'Kontrol ' . (string) $a['jenis_sensor'] . ' · Status ' . strtoupper((string) $a['nilai']),
                'url'   => base_url('pages/alat-iot.php'),
            ];
        }
    } catch (Throwable $e) {
        // Abaikan jika tabel riwayat belum ada
    }

    // 2. Notifikasi data sensor baru masuk & status sistem dari tabel data_sensor
    $stSensor = $pdo->query(
        'SELECT id_log, suhu, kelembaban, kadar_asap, kadar_gas, status_api, status_sistem, waktu_rekam
         FROM data_sensor
         ORDER BY id_log DESC
         LIMIT 15'
    );

    foreach ($stSensor->fetchAll() as $r) {
        $status  = strtolower(trim((string) $r['status_sistem']));
        $suhuStr = $fmt($r['suhu'], '°C');
        $asapStr = $fmt($r['kadar_asap']);
        $gasStr  = $fmt($r['kadar_gas'], '%');
        $isApi   = (int) $r['status_api'] === 1;

        if ($status === 'bahaya') {
            $type  = 'bahaya';
            $title = $isApi ? 'BAHAYA: Api Terdeteksi!' : 'Status Bahaya: Suhu ' . $suhuStr;
        } elseif ($status === 'waspada') {
            $type  = 'waspada';
            $title = 'Status Waspada: Suhu ' . $suhuStr;
        } else {
            $type  = 'sensor';
            $title = 'Data suhu baru diterima: ' . $suhuStr;
        }

        $desc = 'Asap ' . $asapStr . ' ppm · Gas ' . $gasStr . ' · Api ' . ($isApi ? 'TERDETEKSI' : 'Tidak Terdeteksi');

        $items[] = [
            'id'    => 'sensor-' . (int) $r['id_log'],
            'ts'    => (int) strtotime((string) $r['waktu_rekam']),
            'time'  => fmt_waktu((string) $r['waktu_rekam']),
            'type'  => $type,
            'title' => $title,
            'desc'  => $desc,
            'url'   => $status === 'aman' ? base_url('pages/history.php') : base_url('pages/dashboard.php'),
        ];
    }

    // Urutkan dari waktu terbaru
    usort($items, static fn (array $a, array $b): int => $b['ts'] <=> $a['ts']);
    $items = array_slice($items, 0, 20);

    json_response([
        'ok'          => true,
        'items'       => $items,
        'server_time' => time(),
    ]);
} catch (Throwable $e) {
    error_log('[cekapi] notifications.php: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Gagal memuat notifikasi'], 500);
}
