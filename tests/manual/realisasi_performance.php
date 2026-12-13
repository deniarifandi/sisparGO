<?php
// Read-only regression/benchmark. Pass a saved pre-change Potensi.php as argv[1].
if (PHP_SAPI !== 'cli' || empty($argv[1])) exit("Usage: php tests/manual/realisasi_performance.php <baseline-controller.php>\n");
ob_start();
define('FCPATH', dirname(__DIR__, 2) . '/public/');
define('ENVIRONMENT', 'development');
require FCPATH . '../app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
\CodeIgniter\Boot::bootConsole($paths);
$source = file_get_contents($argv[1]);
$source = preg_replace('/^\xEF\xBB\xBF/', '', $source);
$source = str_replace('class Potensi extends', 'class PotensiBaseline extends', $source);
eval(substr($source, strpos($source, '<?php') + 5));
$request = new \CodeIgniter\HTTP\IncomingRequest(new \Config\App(), new \CodeIgniter\HTTP\URI('http://localhost/'), null, new \CodeIgniter\HTTP\UserAgent());
\Config\Services::injectMock('request', $request);
$before = new \App\Controllers\PotensiBaseline();
$after = new \App\Controllers\Potensi();
foreach ([$before, $after] as $controller) $controller->initController($request, service('response'), service('logger'));
function equivalent($a, $b): bool {
    if (is_array($a) && is_array($b)) {
        if (array_keys($a) !== array_keys($b)) return false;
        foreach ($a as $key => $value) if (!equivalent($value, $b[$key])) return false;
        return true;
    }
    if (is_numeric($a) && is_numeric($b)) return abs((float) $a - (float) $b) < 0.00001;
    return $a === $b;
}
$base = ['draw' => 1, 'start' => 0, 'length' => -1, 'bulan' => 10, 'tahun' => 2026, 'order' => [['column' => 1, 'dir' => 'asc']]];
$cases = [
    'all rows and summary' => [],
    'search, numeric sort and pagination' => ['length' => 25, 'start' => 25, 'search' => ['value' => '15088'], 'order' => [['column' => 8, 'dir' => 'desc'], ['column' => 0, 'dir' => 'asc']]],
    'month and type filters' => ['bulan' => 7, 'jenis' => 'TKP'],
    'empty filter' => ['filter_id' => 'no-such-va'],
];
foreach (($argv[2] ?? '') === '--fixtures-only' ? [] : $cases as $label => $overrides) {
    $results = []; $times = [];
    foreach ([$before, $after] as $controller) {
        $request->setGlobal('post', array_replace($base, $overrides));
        $start = microtime(true);
        $result = json_decode($controller->datatagihan()->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $times[] = round(microtime(true) - $start, 3);
        // Equal sort values have no prescribed database order.
        usort($result['data'], static fn($a, $b) => strcmp(json_encode($a), json_encode($b)));
        $results[] = $result;
    }
    if (!equivalent($results[0], $results[1])) throw new \RuntimeException('Mismatch: ' . $label);
    fwrite(STDOUT, 'PASS ' . $label . ' ' . json_encode($times) . " seconds (baseline, optimized)\n");
}

// Shadow history only on this connection: permanent business data is untouched.
$db = db_connect();
$va = $db->table('va_owner vo')->select('vo.va_owner_va')
    ->join('dishub_titpargrup g', 'g.titpargrup_id = vo.va_owner_titpargrupid')
    ->join('dishub_titpar t', 't.titpar_id = g.titpargrup_titparid')
    ->where('vo.deleted_at', null)->where('t.titpar_status', 3)->get(1)->getRow()->va_owner_va;
$schema = $db->query('SHOW CREATE TABLE potensi_riwayat')->getRowArray()['Create Table'];
$db->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $schema));
try {
    foreach ([
        ['2023-12-15', '2024-01-09', ['bulanan' => 123456.78]],
        ['2024-01-10', '2024-02-19', ['mingguan' => 12345.67]],
        ['2024-02-20', '2024-02-29', ['senin' => 100, 'selasa' => 200, 'rabu' => 300, 'kamis' => 400, 'jumat' => 500, 'sabtu' => 600, 'minggu' => 700]],
        ['2024-03-01', null, ['bulanan' => 765432.10]],
    ] as [$start, $end, $rates]) {
        $db->table('potensi_riwayat')->insert(array_merge($rates, ['potensi_va' => $va, 'berlaku_mulai' => $start, 'berlaku_sampai' => $end]));
    }
    foreach ([1, 2, 3, 12] as $month) {
        $results = [];
        foreach ([$before, $after] as $controller) {
            $request->setGlobal('post', array_replace($base, ['tahun' => 2024, 'bulan' => $month, 'filter_id' => $va]));
            $results[] = json_decode($controller->datatagihan()->getBody(), true, 512, JSON_THROW_ON_ERROR);
        }
        if (!equivalent($results[0], $results[1])) { fwrite(STDOUT, json_encode([$results[0]['summary'], $results[1]['summary']])); throw new \RuntimeException('Proration mismatch for month ' . $month); }
        fwrite(STDOUT, "PASS history proration, leap year month {$month}\n");
    }
} finally {
    $db->query('DROP TEMPORARY TABLE potensi_riwayat');
}
