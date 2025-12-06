<?php
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = $_POST['name'] ?? '';
    $id = $_POST['id'] ?? '';
    $source = $_POST['source'] ?? 'index'; // どこから来たかを保持

    // リダイレクト先（ユーザー管理専用）
    $redirectLocation = 'useradmin.php?source=' . urlencode($source);

    try {
        switch ($action) {
            case 'add_user':
                if (empty($name)) {
                    $redirectLocation .= '&error=' . urlencode('利用者名が空です。');
                    break;
                }
                $stmt = $pdo->prepare("INSERT INTO users (name) VALUES (?)");
                $stmt->execute([$name]);
                $redirectLocation .= '&success=' . urlencode('利用者を追加しました。');
                break;

            case 'delete_user':
                if (empty($id) || !is_numeric($id)) {
                    $redirectLocation .= '&error=' . urlencode('無効な利用者IDです。');
                    break;
                }
                // 関連する予約が存在するかチェック
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE user_id = ?");
                $stmt->execute([$id]);
                if ($stmt->fetchColumn() > 0) {
                    $redirectLocation .= '&error=' . urlencode('この利用者には予約が紐付いているため削除できません。');
                    break;
                }

                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $redirectLocation .= '&success=' . urlencode('利用者を削除しました。');
                break;

            default:
                $redirectLocation .= '&error=' . urlencode('無効なアクションです。');
                break;
        }
    } catch (PDOException $e) {
        // UNIQUE制約違反などのエラーハンドリング
        if (strpos($e->getMessage(), 'UNIQUE constraint failed') !== false) {
            $redirectLocation .= '&error=' . urlencode('その名前は既に存在します。');
        } else {
            $redirectLocation .= '&error=' . urlencode('データベースエラー: ' . $e->getMessage());
        }
    }

    header("Location: " . $redirectLocation);
    exit;
} else {
    // POST以外のリクエストはユーザー管理画面へリダイレクト
    header("Location: useradmin.php");
    exit;
}
