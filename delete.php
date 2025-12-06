<?php
require_once __DIR__ . '/db.php';

// スクリプトの早い段階でリダイレクト先を決定する
$redirect_url = 'index.php'; // デフォルト
if (isset($_POST['source']) && $_POST['source'] === 'mobile') {
    $redirect_url = 'mobile.php';
}

// POSTリクエストでなければ、即座にリダイレクト
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // POSTでない場合、sourceは不明なのでデフォルト(index.php)へ
    header("Location: index.php");
    exit;
}

$id = $_POST['id'] ?? '';

// IDのバリデーション
if (empty($id) || !is_numeric($id)) {
    header("Location: " . $redirect_url . "?error=" . urlencode("無効な予約IDです。"));
    exit;
}

try {
    // reservations テーブルから該当行を削除
    $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
    $stmt->execute([$id]);

    // 成功時はエラーメッセージなしでリダイレクト
    header("Location: " . $redirect_url);
    exit;

} catch (PDOException $e) {
    // 内部エラー内容はログに出力
    error_log('delete.php PDOException: ' . $e->getMessage());
    // ユーザー向けには一般的なメッセージを返す
    header("Location: " . $redirect_url . "?error=" . urlencode("データベースエラーが発生しました。"));
    exit;
}
?>
