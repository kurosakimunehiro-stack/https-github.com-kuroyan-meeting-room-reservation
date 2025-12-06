<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$currentYear = date('Y');
$filterYear = $_GET['year'] ?? 'all'; // 'thisYear', 'today', 'past' or 'all'
$filterRoomId = $_GET['room_id'] ?? 'all'; // Room ID or 'all'
$filterUserId = $_GET['user_id'] ?? 'all'; // User ID or 'all'
$showHistory = isset($_GET['history']) && $_GET['history'] === 'true'; // 履歴表示フラグ

$sql = "
    SELECT
        r.id,
        r.date,
        r.start_time,
        r.end_time,
        u.name AS user_name,
        rm.name AS room_name,
        r.note,
        r.room_id
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN rooms rm ON r.room_id = rm.id
";

$conditions = [];
$params = [];

$currentDate = date('Y-m-d'); // 今日の日付を取得 (YYYY-MM-DD)

if ($showHistory) {
    // 履歴表示の場合は本日以前の予約を表示 (キャンセル済みも含む)
    $conditions[] = "REPLACE(SUBSTR(r.date, 1, 10), '/', '-') < :current_date_history";
    $params[':current_date_history'] = $currentDate;
} else {
    // デフォルトでは本日以降の予約のみ表示
    $conditions[] = "REPLACE(SUBSTR(r.date, 1, 10), '/', '-') >= :current_date_default";
    $params[':current_date_default'] = $currentDate;
}

if ($filterYear === 'today') {
    // r.date の形式が 'YYYY/MM/DD(曜日)' の場合に対応するため、スラッシュをハイフンに置換してから比較
    $conditions[] = "REPLACE(SUBSTR(r.date, 1, 10), '/', '-') = :today_date";
    $params[':today_date'] = $currentDate;
    error_log("Filtering by today. Current Date: {$currentDate}, SQL Condition: " . "REPLACE(SUBSTR(r.date, 1, 10), '/', '-') = '{$currentDate}'");

    // デバッグ用: 実際の r.date の形式を確認するために、全件取得してログ出力
    try {
        $debugStmt = $pdo->query("SELECT date FROM reservations LIMIT 5"); // 最初の5件だけ取得
        $debugDates = $debugStmt->fetchAll(PDO::FETCH_COLUMN);
        error_log("Sample r.date values from DB: " . implode(", ", $debugDates));
    } catch (PDOException $de) {
        error_log("Debug date fetch error: " . $de->getMessage());
    }
} elseif ($filterYear === 'thisYear') {
    $conditions[] = "SUBSTR(r.date, 1, 4) = :current_year";
    $params[':current_year'] = $currentYear;
}

if ($filterRoomId !== 'all') {
    $conditions[] = "r.room_id = :room_id";
    $params[':room_id'] = $filterRoomId;
}

if ($filterUserId !== 'all') {
    $conditions[] = "r.user_id = :user_id";
    $params[':user_id'] = $filterUserId;
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY r.date ASC, r.start_time ASC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 日付末尾の括弧（空または内容あり）を除去してから返す
    foreach ($reservations as &$res) {
        if (isset($res['date'])) {
            $d = trim((string)$res['date']);
            // 空の括弧を全体から除去
            $d = preg_replace('/[（(]\s*[）)]/u', '', $d);
            // 曜日だけの括弧（例: (月) / （月））を全体から除去
            $d = preg_replace('/[（(]\s*[月火水木金土日]+\s*[）)]/u', '', $d);
            // 行末に残る任意内容の括弧を除去
            $d = preg_replace('/\s*[（(][^）)]*[）)]\s*$/u', '', $d);
            // 区切りを - に統一（全角スラッシュも含む）
            $d = preg_replace('/[\/／]/u', '-', $d);
            $res['date'] = trim($d);
        }
    }
    unset($res);

    echo json_encode(['success' => true, 'reservations' => $reservations]);
} catch (PDOException $e) {
    error_log('fetch_reservations PDOException: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'データベースエラーが発生しました。詳細はサーバーログを確認してください。']);
}

?>
