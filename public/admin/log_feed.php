<?php
/** Umpan JSON log aktivitas terbaru untuk pembaruan otomatis dashboard Bendahara. */
require_once __DIR__ . '/../../app/config.php';
require_once __DIR__ . '/../../app/db.php';
require_once __DIR__ . '/../../app/helpers.php';
require_once __DIR__ . '/../../app/auth.php';
require_once __DIR__ . '/../../app/layout_admin.php';

initSession();
requireRoleOrForbid('bendahara');

$logs = getDbConnection()->query("SELECT aktivitas, waktu FROM log_aktivitas ORDER BY waktu DESC, id DESC LIMIT 8")->fetchAll();
$out = [];
foreach ($logs as $i => $l) {
    $out[] = [
        'aktivitas' => $l['aktivitas'],
        'waktu'     => admTgl($l['waktu']),
        'baru'      => ($i === 0 && strtotime($l['waktu']) > time() - 86400),
    ];
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($out, JSON_UNESCAPED_UNICODE);