<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['Admin', 'Staff']);

$rows = db()->query(
    "SELECT d.dorm_name, d.gender,
            COUNT(r.room_id)            AS rooms,
            COALESCE(SUM(r.capacity),0) AS beds,
            COALESCE(SUM(r.occupied),0) AS occ
     FROM dorms d LEFT JOIN rooms r ON r.dorm_id = d.dorm_id
     GROUP BY d.dorm_id, d.dorm_name, d.gender
     ORDER BY d.dorm_name"
)->fetchAll();

// ส่งออกเป็น CSV (เปิดด้วย Excel ได้) + BOM กันภาษาไทยเพี้ยน
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="hostel_report_' . date('Ymd') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM
fputcsv($out, ['หอพัก', 'เพศ', 'จำนวนห้อง', 'เตียงทั้งหมด', 'เข้าพัก', 'ว่าง']);
$tBeds = $tOcc = 0;
foreach ($rows as $r) {
    fputcsv($out, [
        $r['dorm_name'],
        $r['gender'] === 'M' ? 'ชาย' : 'หญิง',
        $r['rooms'], $r['beds'], $r['occ'], $r['beds'] - $r['occ'],
    ]);
    $tBeds += $r['beds'];
    $tOcc  += $r['occ'];
}
fputcsv($out, ['รวม', '', '', $tBeds, $tOcc, $tBeds - $tOcc]);
fclose($out);
