<?php
require_once __DIR__ . '/db.php';

// POSTリクエストからsourceを取得し、リダイレクト先を決定
$source = $_POST['source'] ?? 'index';
$redirect_url = ($source === 'mobile') ? 'mobile.php' : 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';
    $userId = $_POST['user_id'] ?? '';
    $roomId = $_POST['room_id'] ?? '';
    $note = $_POST['note'] ?? '';

    // 入力値のバリデーション (簡易版)
    if (empty($date) || empty($startTime) || empty($endTime) || empty($userId) || empty($roomId)) {
        header("Location: " . $redirect_url . "?error=" . urlencode("日付、開始時間、終了時間、利用者、会議室は必須です。"));
        exit;
    }

    // 時間の順序チェック
    if ($startTime >= $endTime) {
        header("Location: " . $redirect_url . "?error=" . urlencode("開始時間は終了時間より前である必要があります。"));
        exit;
    }

    try {
        // 重複予約のチェック
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM reservations
            WHERE date = ? AND room_id = ?
            AND (
                (start_time < ? AND end_time > ?)
                OR
                (start_time < ? AND end_time > ?)
                OR
                (start_time >= ? AND end_time <= ?)
            )
        ");
        $stmt->execute([$date, $roomId, $endTime, $startTime, $startTime, $endTime, $startTime, $endTime]);

        if ($stmt->fetchColumn() > 0) {
            header("Location: " . $redirect_url . "?error=" . urlencode("この時間帯でこの会議室は既に予約されています。"));
            exit;
        }

        // 予約の登録
        $stmt = $pdo->prepare("INSERT INTO reservations (date, start_time, end_time, user_id, room_id, note) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$date, $startTime, $endTime, $userId, $roomId, $note]);

        header("Location: " . $redirect_url);
        exit;

    } catch (PDOException $e) {
        // 例外発生時はエラーメッセージを表示
        header("Location: " . $redirect_url . "?error=" . urlencode("データベースエラー: " . $e->getMessage()));
        exit;
    }
} else {
    // POST以外のリクエストはデフォルトのindex.phpへ
    header("Location: index.php");
    exit;
}
?>