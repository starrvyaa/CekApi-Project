<?php
/**
 * GET /api/search.php?q=... - pencarian lintas semua halaman (Dashboard, Alat IoT, History)
 */
require_once __DIR__ . '/../includes/auth.php';
require_login_api();

$q = trim((string) ($_GET['q'] ?? ''));
if ($q === '') {
    json_response(['ok' => true, 'q' => '', 'total' => 0, 'items' => []]);
}

$qLower = strtolower($q);
$items  = [];

// 1. Katalog fitur/bagian di semua halaman
$sections = [
    ['page' => 'Dashboard', 'title' => 'Pusat Pemantauan & Kartu Indikator', 'desc' => 'Ringkasan status suhu, api, asap, dan gas real-time', 'url' => base_url('pages/dashboard.php'), 'kw' => 'dashboard pusat pemantauan kartu indikator status'],
    ['page' => 'Dashboard', 'title' => 'Sensor Suhu (°C)', 'desc' => 'Kartu indikator suhu ruangan dapur', 'url' => base_url('pages/dashboard.php?q=' . urlencode($q) . '#card-suhu'), 'kw' => 'suhu temperatur derajat celcius panas'],
    ['page' => 'Dashboard', 'title' => 'Sensor Api', 'desc' => 'Kartu indikator deteksi cahaya api', 'url' => base_url('pages/dashboard.php?q=' . urlencode($q) . '#card-api'), 'kw' => 'api flame terdeteksi kebakaran'],
    ['page' => 'Dashboard', 'title' => 'Sensor Asap (ppm)', 'desc' => 'Kartu indikator kadar asap di udara', 'url' => base_url('pages/dashboard.php?q=' . urlencode($q) . '#card-asap'), 'kw' => 'asap ppm mq2'],
    ['page' => 'Dashboard', 'title' => 'Sensor Gas (%)', 'desc' => 'Kartu indikator kadar gas LPG', 'url' => base_url('pages/dashboard.php?q=' . urlencode($q) . '#card-gas'), 'kw' => 'gas lpg persen bocor'],
    ['page' => 'Dashboard', 'title' => 'Grafik Pemantauan', 'desc' => 'Grafik sensor suhu, api, asap, dan gas', 'url' => base_url('pages/dashboard.php#ttl-grafik'), 'kw' => 'grafik chart pemantauan kurva'],
    ['page' => 'Dashboard', 'title' => 'Log Insiden Aktif', 'desc' => 'Daftar kejadian waspada dan bahaya terbaru', 'url' => base_url('pages/dashboard.php?q=' . urlencode($q) . '#ttl-log'), 'kw' => 'log insiden aktif peringatan waspada bahaya'],
    ['page' => 'Alat IoT', 'title' => 'Panel Control Perangkat', 'desc' => 'Kontrol Buzzer, LED, dan Kipas secara manual', 'url' => base_url('pages/alat-iot.php'), 'kw' => 'alat iot panel control perangkat kontrol'],
    ['page' => 'Alat IoT', 'title' => 'Kontrol Buzzer', 'desc' => 'Sakelar ON/OFF alarm buzzer perangkat', 'url' => base_url('pages/alat-iot.php?q=' . urlencode($q) . '#lbl-buzzer'), 'kw' => 'buzzer alarm bunyi suara'],
    ['page' => 'Alat IoT', 'title' => 'Kontrol LED', 'desc' => 'Sakelar ON/OFF lampu indikator LED', 'url' => base_url('pages/alat-iot.php?q=' . urlencode($q) . '#lbl-led'), 'kw' => 'led lampu indikator'],
    ['page' => 'Alat IoT', 'title' => 'Kontrol Kipas', 'desc' => 'Sakelar ON/OFF kipas sirkulasi relay', 'url' => base_url('pages/alat-iot.php?q=' . urlencode($q) . '#lbl-kipas'), 'kw' => 'kipas fan relay sirkulasi'],
    ['page' => 'Alat IoT', 'title' => 'Peringatan Hari Ini', 'desc' => 'Total peringatan yang tercatat hari ini', 'url' => base_url('pages/alat-iot.php#ttl-akt'), 'kw' => 'peringatan hari ini aktivitas alert'],
    ['page' => 'Alat IoT', 'title' => 'Catatan Aktivitas', 'desc' => 'Riwayat aktivitas kontrol perangkat IoT', 'url' => base_url('pages/alat-iot.php?q=' . urlencode($q) . '#actList'), 'kw' => 'catatan aktivitas riwayat kontrol'],
    ['page' => 'History', 'title' => 'Riwayat Data Sensor & Aktivitas', 'desc' => 'Tabel lengkap rekaman data sensor dan export PDF', 'url' => base_url('pages/history.php'), 'kw' => 'history riwayat data sensor tabel download pdf export'],
];

foreach ($sections as $sec) {
    if (
        str_contains(strtolower($sec['title'] . ' ' . $sec['desc'] . ' ' . $sec['kw'] . ' ' . $sec['page']), $qLower)
    ) {
        $items[] = [
            'page'  => $sec['page'],
            'title' => $sec['title'],
            'desc'  => $sec['desc'],
            'badge' => $sec['page'],
            'kind'  => 'page',
            'url'   => $sec['url'],
        ];
    }
}
$items = array_slice($items, 0, 4);

try {
    $pdo = db();

    // 2. Cari Catatan Aktivitas di halaman Alat IoT (tabel riwayat)
    try {
        $likeAct = '%' . addcslashes($q, '%_\\') . '%';
        $stAct   = $pdo->prepare(
            "SELECT pesan, created_at
             FROM riwayat
             WHERE sumber = 'manual'
               AND (pesan LIKE ? OR DATE_FORMAT(created_at, '%d-%m-%Y %H:%i:%s') LIKE ?)
             ORDER BY id DESC
             LIMIT 3"
        );
        $stAct->execute([$likeAct, $likeAct]);
        foreach ($stAct->fetchAll() as $a) {
            $items[] = [
                'page'  => 'Alat IoT',
                'title' => (string) $a['pesan'],
                'desc'  => 'Catatan Aktivitas · ' . fmt_waktu($a['created_at']),
                'badge' => 'Alat IoT',
                'kind'  => 'alat',
                'url'   => base_url('pages/alat-iot.php?q=' . urlencode($q) . '#actList'),
            ];
        }
    } catch (Throwable $e) {
        // Abaikan jika tabel riwayat belum tersedia
    }

    // 3. Cari Data Sensor di halaman History (tabel data_sensor)
    $search = data_sensor_search_clause($q);
    $where  = $search['clause'] !== '' ? ' WHERE ' . $search['clause'] : '';

    $countSt = $pdo->prepare('SELECT COUNT(*) FROM data_sensor' . $where);
    $countSt->execute($search['params']);
    $historyTotal = (int) $countSt->fetchColumn();

    $sql = 'SELECT suhu, kelembaban, kadar_asap, kadar_gas, status_api, status_sistem, waktu_rekam
            FROM data_sensor' . $where . '
            ORDER BY waktu_rekam DESC, id_log DESC
            LIMIT 5';
    $st = $pdo->prepare($sql);
    $st->execute($search['params']);
    $rows = $st->fetchAll();

    $fmt = static function ($v, string $suffix = ''): string {
        if ($v === null || $v === '') {
            return '-';
        }
        return rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') . $suffix;
    };

    $historyUrl = base_url('pages/history.php?q=' . urlencode($q));
    foreach ($rows as $r) {
        $status = strtoupper(trim((string) $r['status_sistem']));
        $apiTxt = (int) $r['status_api'] === 1 ? 'TERDETEKSI' : 'TIDAK TERDETEKSI';
        $items[] = [
            'page'   => 'History',
            'title'  => fmt_waktu($r['waktu_rekam']),
            'desc'   => 'Suhu ' . $fmt($r['suhu'], '°C') . ' · Asap ' . $fmt($r['kadar_asap']) . ' · Gas ' . $fmt($r['kadar_gas'], '%') . ' · Api ' . $apiTxt,
            'badge'  => $status,
            'kind'   => 'history',
            'status' => strtolower($status),
            'url'    => $historyUrl,
        ];
    }

    json_response([
        'ok'           => true,
        'q'            => $q,
        'historyTotal' => $historyTotal,
        'historyUrl'   => $historyUrl,
        'total'        => count($items),
        'items'        => $items,
    ]);
} catch (Throwable $e) {
    error_log('[cekapi] search.php: ' . $e->getMessage());
    json_response(['ok' => false, 'error' => 'Gagal melakukan pencarian'], 500);
}
