<?php
require_once __DIR__ . '/db.php';

$errorMessage = $_GET['error'] ?? '';
$successMessage = $_GET['success'] ?? '';
$source = $_GET['source'] ?? 'index'; // どこから来たかを判定

// ユーザーのデータを取得
$users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();

// 戻り先のURLを決定
$backUrl = ($source === 'mobile') ? 'mobile.php' : 'index.php';

?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ユーザー管理</title>
    <link rel="icon" href="./favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="style.css">
    <style>
        .useradmin-container {
            max-width: 800px;
            margin: 20px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
        }
        
        .useradmin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #e0e0e0;
            padding-bottom: 15px;
        }
        
        .useradmin-header h1 {
            margin: 0;
            border: none;
            padding: 0;
        }
        
        .back-link {
            background-color: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 6px;
            text-decoration: none;
            transition: background-color 0.3s ease;
        }
        
        .back-link:hover {
            background-color: #5a6268;
        }
        
        .message-success {
            background-color: #e6ffed;
            color: #1a7e37;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            border: 1px solid #c3e6cb;
            font-weight: bold;
        }
        
        .add-user-section {
            background-color: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        
        .add-user-section h2 {
            margin-top: 0;
            color: #2c3e50;
            font-size: 18px;
            border: none;
            padding: 0;
            margin-bottom: 15px;
        }
        
        .user-list-section h2 {
            color: #2c3e50;
            font-size: 18px;
            margin-bottom: 15px;
            border: none;
            padding: 0;
        }
        
        .user-table {
            width: 100%;
            border-collapse: collapse;
            background-color: #fff;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .user-table th,
        .user-table td {
            border: 1px solid #eee;
            padding: 12px 15px;
            text-align: left;
        }
        
        .user-table th {
            background-color: #e9ecef;
            color: #495057;
            font-weight: 600;
        }
        
        .user-table tr:nth-child(even) {
            background-color: #f8f8f8;
        }
        
        .user-table tr:hover {
            background-color: #f0f0f0;
        }
        
        .delete-button {
            background-color: #dc3545;
            color: white;
            padding: 6px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        
        .delete-button:hover {
            background-color: #c82333;
        }
        
        .add-user-form {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .add-user-form .form-group {
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .add-user-form .form-group label {
            margin-bottom: 0;
            white-space: nowrap;
        }
        
        .add-user-form .form-group input {
            width: 150px;
            padding: 8px 12px;
            font-size: 15px;
            height: auto;
            box-sizing: border-box;
        }
        
        .add-user-form button {
            margin-top: 0;
            white-space: nowrap;
            background-color: #4CAF50;
            padding: 10px 20px;
            font-size: 15px;
            height: auto;
            box-sizing: border-box;
            width: 100%;
        }
        
        .add-user-form button:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>
    <div class="useradmin-container">
        <div class="useradmin-header">
            <h1>ユーザー管理</h1>
            <a href="<?= htmlspecialchars($backUrl) ?>" class="back-link">← 予約画面に戻る</a>
        </div>

        <?php if ($errorMessage): ?>
            <div class="error-message"><?= htmlspecialchars($errorMessage) ?></div>
        <?php endif; ?>
        <?php if ($successMessage): ?>
            <div class="message-success"><?= htmlspecialchars($successMessage) ?></div>
        <?php endif; ?>

        <div class="add-user-section">
            <h2>新しいユーザーを追加</h2>
            <form action="manage.php" method="POST" class="add-user-form">
                <input type="hidden" name="action" value="add_user">
                <input type="hidden" name="redirect" value="useradmin">
                <input type="hidden" name="source" value="<?= htmlspecialchars($source) ?>">
                <div class="form-group">
                    <label for="new_user_name">ユーザー名:</label>
                    <input type="text" id="new_user_name" name="name" placeholder="例: 田中" required>
                </div>
                <button type="submit">追加</button>
            </form>
        </div>

        <div class="user-list-section">
            <h2>登録済みユーザー一覧</h2>
            <?php if (empty($users)): ?>
                <p>登録されているユーザーはいません。</p>
            <?php else: ?>
                <table class="user-table">
                    <thead>
                        <tr>
                            <th style="width: 80px;">ID</th>
                            <th>名前</th>
                            <th style="width: 100px;">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['id']) ?></td>
                                <td><?= htmlspecialchars($user['name']) ?></td>
                                <td>
                                    <form action="manage.php" method="POST" style="display:inline;" onsubmit="return confirm('<?= htmlspecialchars($user['name']) ?> を削除しますか？\n\n※予約が紐付いている場合は削除できません。');">
                                        <input type="hidden" name="action" value="delete_user">
                                        <input type="hidden" name="id" value="<?= htmlspecialchars($user['id']) ?>">
                                        <input type="hidden" name="redirect" value="useradmin">
                                        <input type="hidden" name="source" value="<?= htmlspecialchars($source) ?>">
                                        <button type="submit" class="delete-button">削除</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
