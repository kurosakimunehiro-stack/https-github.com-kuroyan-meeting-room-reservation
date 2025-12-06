<?php
require_once __DIR__ . '/db.php';

$errorMessage = $_GET['error'] ?? '';

// 利用者と会議室のデータを取得
$users = $pdo->query("SELECT * FROM users")->fetchAll();
$rooms = $pdo->query("SELECT * FROM rooms")->fetchAll();

// 予約データを取得
$reservations = $pdo->query("
    SELECT
        r.id,
        r.date,
        r.start_time,
        r.end_time,
        u.name AS user_name,
        rm.name AS room_name,
        rm.id AS room_id,
        r.note
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN rooms rm ON r.room_id = rm.id
    ORDER BY r.date DESC, r.start_time ASC
")->fetchAll();

// 予約を日付でグループ化し、過去の予約を除外
$today = date('Y-m-d');
$groupedReservations = [];
foreach ($reservations as $reservation) {
    $dateKey = preg_replace('/\s*\(.*/', '', $reservation['date']);
    $dateKey = str_replace('/', '-', $dateKey); // 比較のために日付形式を正規化

    if ($dateKey >= $today) {
        $groupedReservations[$dateKey][] = $reservation;
    }
}
// 日付の昇順（今日、明日、...）で表示するためにキーでソート
ksort($groupedReservations);

function formatDateWithWeekday($dateStr) {
    if (!$dateStr) return '';
    $s = trim((string)$dateStr);
    $s = preg_replace('/\s*[（(][^）)]*[）)]\s*$/u', '', $s);
    $normalized = str_replace(array('／','/'), '-', $s);
    $ts = strtotime($normalized);
    if ($ts === false) return $s;
    $youbi = array('日','月','火','水','木','金','土')[date('w', $ts)];
    $y = date('Y', $ts);
    $m = date('m', $ts);
    $d = date('d', $ts);
    // mobile.phpでは常に Y/m/d 形式で返す
    return sprintf("%d/%02d/%02d(%s)", $y, $m, $d, $youbi);
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>会議室予約システム（モバイル）</title>
    <link rel="icon" href="./favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="form-section">
            <div class="form-section-header">
                <h2>6階室予約</h2>
            </div>
            <?php if ($errorMessage): ?>
                <div class="error-message"><?= htmlspecialchars($errorMessage) ?></div>
            <?php endif; ?>
            <form action="insert.php" method="POST">
                <div class="form-group">
                    <label for="date">日付:</label>
                    <div class="date-input-wrapper">
                        <input type="text" id="date" name="date" placeholder="日付を選択" required>
                        <span class="date-icon">📅</span>
                    </div>
                </div>
                <div class="form-group">
                    <label for="start_time">開始時間:</label>
                    <input type="time" id="start_time" name="start_time" value="09:00" required>
                </div>
                <div class="form-group">
                    <label for="end_time">終了時間:</label>
                    <input type="time" id="end_time" name="end_time" value="10:00" required>
                </div>
                <div class="form-group">
                    <label for="user_id">利用者選択: <a href="useradmin.php?source=mobile" style="color: #4CAF50; text-decoration: none; font-weight: bold;">ユーザー管理</a></label>
                    <select id="user_id" name="user_id" required>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>使用室:</label>
                    <div class="radio-group">
                        <?php 
                        $filteredRooms = array_filter($rooms, function($room) {
                            return $room['id'] == 1 || $room['id'] == 2;
                        });
                        foreach ($filteredRooms as $room): ?>
                            <label class="radio-label">
                                <input type="radio" name="room_id" value="<?= htmlspecialchars($room['id']) ?>" required <?= $room['id'] == 1 ? 'checked' : '' ?>>
                                <?= htmlspecialchars($room['name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label for="note">備考:</label>
                    <textarea id="note" name="note" rows="3"></textarea>
                </div>
                <button type="submit">予約する</button>
                <input type="hidden" name="source" value="mobile">
            </form>
        </div>

        <div class="list-section">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; flex-wrap: nowrap;">
                <h2 style="margin: 0; flex-shrink: 0;">予約一覧</h2>
                <button type="button" id="toggleAll" class="accordion-control-button" style="flex-shrink: 0; background-color: #66bb6a;">全て開く</button>
            </div>
            <?php if (empty($groupedReservations)): ?>
                <p>現在、予約はありません。</p>
            <?php else: ?>
                <div class="accordion">
                    <?php foreach ($groupedReservations as $date => $dailyReservations): ?>
                        <?php
                        // その日の予約で使われている部屋名を取得し、重複を削除
                        $roomNames = array_unique(array_column($dailyReservations, 'room_name'));
                        // スタイルを適用するために部屋IDも取得
                        $roomClasses = array_unique(array_column($dailyReservations, 'room_id'));
                        ?>
                        <div class="accordion-item">
                            <button class="accordion-header">
                                <span class="accordion-date"><?= htmlspecialchars(formatDateWithWeekday($date)) ?></span>
                                <div class="header-right">
                                    <div class="header-rooms">
                                        <?php foreach($roomNames as $index => $name): ?>
                                            <span class="card-room room-<?= htmlspecialchars($roomClasses[$index]) ?>"><?= htmlspecialchars($name) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <i class="fas fa-chevron-down accordion-icon"></i>
                                </div>
                            </button>
                            <div class="accordion-content">
                                <?php foreach ($dailyReservations as $reservation): ?>
                                    <div class="reservation-card" data-room-id="<?= htmlspecialchars($reservation['room_id'] ?? '') ?>">
                                        <div class="card-body">
                                            <div class="card-main-info">
                                                <span class="card-room room-<?= htmlspecialchars($reservation['room_id']) ?>"><?= htmlspecialchars($reservation['room_name']) ?></span>
                                                <span class="card-time"><i class="far fa-clock"></i> <?= htmlspecialchars(substr($reservation['start_time'], 0, 5)) ?> - <?= htmlspecialchars(substr($reservation['end_time'], 0, 5)) ?></span>
                                            </div>
                                            <p class="card-user"><i class="far fa-user"></i> <?= htmlspecialchars($reservation['user_name']) ?></p>
                                            <?php if (!empty($reservation['note'])): ?>
                                                <p class="card-note"><i class="far fa-sticky-note"></i> <?= htmlspecialchars($reservation['note']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="card-footer">
                                            <form action="delete.php" method="POST" onsubmit="return confirm('この予約をキャンセルしますか？');">
                                                <input type="hidden" name="id" value="<?= htmlspecialchars($reservation['id']) ?>">
                                                <input type="hidden" name="source" value="mobile">
                                                <button type="submit" class="cancel-button">取消</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/ja.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Flatpickr
            const dateInput = document.getElementById('date');
            if (dateInput) {
                const datePicker = flatpickr(dateInput, {
                    locale: flatpickr.l10ns.ja,
                    dateFormat: "Y-m-d",
                    defaultDate: "today",
                    minDate: "today",
                    allowInput: true,
                    clickOpens: true,
                });
                
                const dateIcon = document.querySelector('.date-icon');
                if (dateIcon) {
                    dateIcon.addEventListener('click', () => datePicker.open());
                }
            }

            // Accordion
            const accordionHeaders = document.querySelectorAll('.accordion-header');
            const today = new Date();
            const todayString = `${today.getFullYear()}/${String(today.getMonth() + 1).padStart(2, '0')}/${String(today.getDate()).padStart(2, '0')}`;

            accordionHeaders.forEach(header => {
                header.addEventListener('click', function() {
                    const item = this.parentElement;
                    item.classList.toggle('active');
                    const content = this.nextElementSibling;
                    if (content.style.maxHeight) {
                        content.style.maxHeight = null;
                    } else {
                        content.style.maxHeight = content.scrollHeight + "px";
                    }
                });

                // 今日の日付のアコーディオンをデフォルトで開く
                const dateSpan = header.querySelector('.accordion-date');
                if (dateSpan && dateSpan.textContent.startsWith(todayString)) {
                    // 遅延実行して、初期レンダリング後の高さを正しく取得
                    setTimeout(() => header.click(), 100);
                }
            });

            // 全て開く/閉じるトグルボタン
            const toggleAllButton = document.getElementById('toggleAll');
            if (toggleAllButton) {
                toggleAllButton.addEventListener('click', function() {
                    // 現在開いているアコーディオンの数をカウント
                    const activeCount = document.querySelectorAll('.accordion-item.active').length;
                    const totalCount = accordionHeaders.length;
                    
                    // 半分以上開いていれば「全て閉じる」、そうでなければ「全て開く」
                    const shouldExpand = activeCount < totalCount / 2;
                    
                    if (shouldExpand) {
                        // 全て開く
                        accordionHeaders.forEach(header => {
                            const item = header.parentElement;
                            const content = header.nextElementSibling;
                            if (!item.classList.contains('active')) {
                                item.classList.add('active');
                                content.style.maxHeight = content.scrollHeight + "px";
                            }
                        });
                        toggleAllButton.textContent = '全て閉じる';
                        toggleAllButton.style.backgroundColor = '#6c757d'; // 灰色
                    } else {
                        // 全て閉じる
                        accordionHeaders.forEach(header => {
                            const item = header.parentElement;
                            const content = header.nextElementSibling;
                            if (item.classList.contains('active')) {
                                item.classList.remove('active');
                                content.style.maxHeight = null;
                            }
                        });
                        toggleAllButton.textContent = '全て開く';
                        toggleAllButton.style.backgroundColor = '#66bb6a'; // 明るい緑色
                    }
                });
            }
        });
    </script>
</body>
</html>
