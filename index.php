<?php
// Xdebug 関連の一時的なデバッグコードはコメントアウトしています。
// 必要な場合は下の行のコメントを外して使用してください。
// ini_set('xdebug.mode', 'debug');
// ini_set('xdebug.start_with_request', 'yes');
// echo "Xdebug test page<br>";
// var_dump($_SERVER['REMOTE_ADDR']);
// var_dump(extension_loaded('xdebug'));
// // デバッグ用クッキーの設定
// if (!isset($_COOKIE['XDEBUG_SESSION'])) {
//     setcookie('XDEBUG_SESSION', 'VSCODE', time() + 3600, '/');
// }
// // 強制ブレーク（xdebug_break）を使う場合はコメントを外してください
// if (function_exists('xdebug_break')) {
//     xdebug_break();
// }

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
        r.note
    FROM reservations r
    JOIN users u ON r.user_id = u.id
    JOIN rooms rm ON r.room_id = rm.id
    ORDER BY r.date ASC, r.start_time ASC
")->fetchAll();

// FullCalendar 用のイベントデータを整形
$events = [];
foreach ($reservations as $reservation) {
    $dateClean = preg_replace('/\s*[\(（][^\)）]*[\)）]\s*$/u', '', trim((string)$reservation['date']));
    $dateClean = str_replace('/', '-', $dateClean);
    $events[] = [
        'title' => $reservation['room_name'] . ' - ' . $reservation['user_name'],
        'start' => $dateClean . 'T' . $reservation['start_time'],
        'end' => $dateClean . 'T' . $reservation['end_time'],
        'extendedProps' => [
            'reservation_id' => $reservation['id'] // キャンセル時に使用できるようIDを含める
        ]
    ];
}
$eventsJson = json_encode($events);

// サーバー側での表示に使うヘルパー関数を追加
function formatDateWithWeekday($dateStr) {
    if (!$dateStr) return '';
    $s = trim((string)$dateStr);
    // 末尾の括弧内表記を削除（例: 2025/10/20(月) のような既存表記を除去）
    $s = preg_replace('/\s*[（(][^）)]*[）)]\s*$/u', '', $s);
    // 区切りをハイフンに正規化して strtotime でパース
    $normalized = str_replace(array('／','/'), '-', $s);
    $ts = strtotime($normalized);
    if ($ts === false) return $s;
    $youbi = array('日','月','火','水','木','金','土')[date('w', $ts)];
    $y = date('Y', $ts);
    $m = date('m', $ts);
    $d = date('d', $ts);
    $base = (strpos($s, '/') !== false) ? "{$y}/{$m}/{$d}" : "{$y}-{$m}-{$d}";
    return "{$base}({$youbi})";
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>会議室予約システム</title>
    <link rel="icon" href="./favicon.ico" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php
    // デバッグ用: $rooms の内容を表示
    //echo "<pre>Rooms: ";
    //print_r($rooms);
    //echo "</pre>";
    ?>
    <div class="container">
        <div class="form-section">
            <div class="form-section-header">
                <h2>6階室予約</h2>
                <div class="help-button-container">
                    <button type="button" id="helpButton" class="help-button">HELP</button>
                </div>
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
                    <div style="display: flex; align-items: center; gap: 4px; margin-bottom: 8px;">
                        <label for="user_id" style="margin-bottom: 0;">利用者:</label>
                        <button type="button" onclick="window.location.href='useradmin.php'" class="user-admin-button" title="ユーザー管理">
                            ユーザ管理
                        </button>
                    </div>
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
                        // idが1と2の部屋のみを表示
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
            </form>
            <div class="qr-code-section">
                <h4>スマホで予約</h4>
                <p>こちらのQRコードを読み取ると、スマートフォン専用の予約画面にアクセスできます。</p>
                <div class="qr-code-placeholder">
                    <a href="mobile.php">
                        <img src="mobUrlQrcode.png" alt="スマートフォン用予約ページQRコード">
                    </a>
                </div>
            </div>
        </div>

        <div class="list-section">
            <h2>予約一覧</h2>
            <div class="filter-row">
                <div class="filter-dropdown">
                    <select id="roomFilter" class="help-button">
                        <option value="all">全室</option>
                        <?php 
                        // idが1と2の部屋のみを表示
                        $filteredRooms = array_filter($rooms, function($room) {
                            return $room['id'] == 1 || $room['id'] == 2;
                        });
                        foreach ($filteredRooms as $room): ?>
                            <option value="<?= htmlspecialchars($room['id']) ?>"><?= htmlspecialchars($room['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-dropdown">
                    <select id="userFilter" class="help-button">
                        <option value="all">全ての利用者</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?= htmlspecialchars($user['id']) ?>"><?= htmlspecialchars($user['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-buttons">
                    <button type="button" id="filterToday" class="help-button">本日</button>
                    <button type="button" id="filterThisYear" class="help-button">今年</button>
                    <button type="button" id="filterAll" class="help-button">全て</button>
                </div>
            </div>
            <?php if (empty($reservations)): ?>
                <p>現在、予約はありません。</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th class="date-column">日付</th>
                            <th>開始</th>
                            <th>終了</th>
                            <th>利用者</th>
                            <th class="room-column">使用室</th>
                            <th>備考</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($reservations)): ?>
                            <?php foreach ($reservations as $reservation): ?>
                                <tr data-room-id="<?= htmlspecialchars($reservation['room_id'] ?? '') ?>">
                                    <td class="date-column"><?= htmlspecialchars(formatDateWithWeekday($reservation['date'])) ?></td>
                                    <td><?= htmlspecialchars($reservation['start_time']) ?></td>
                                    <td><?= htmlspecialchars($reservation['end_time']) ?></td>
                                    <td><?= htmlspecialchars($reservation['user_name']) ?></td>
                                    <td class="room-column"><?= htmlspecialchars($reservation['room_name']) ?></td>
                                    <td><?= htmlspecialchars($reservation['note'] ?? '') ?></td>
                                    <td>
                                        <form action="delete.php" method="POST" onsubmit="return confirm('この予約をキャンセルしますか？');">
                                            <input type="hidden" name="id" value="<?= htmlspecialchars($reservation['id']) ?>">
                                            <button type="submit" class="cancel-button">取消</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="7">現在、予約はありません。</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <div class="container">
        <div class="calendar-section">
            <h2>カレンダー</h2>
            <div id="calendar"></div>
        </div>
    </div>
    <!-- HELP Popup -->
    <div id="helpPopup" class="popup-overlay">
        <div class="popup-content">
            <span class="popup-close">&times;</span>
            <button type="button" class="help-button popup-close-button">閉じる</button>
            <div id="dynamicPopupMessage" style="display: none;">
                <h3></h3>
                <p></p>
            </div>
            <p>この会議室予約システムのご利用方法をご案内します。</p>
            <h4>予約方法:</h4>
            <p>左側のフォームに必要事項（日付、開始時間、終了時間、利用者、会議室、備考）を入力し、「予約する」ボタンをクリックしてください。</p>
            <h4>予約のキャンセル:</h4>
            <p>「予約一覧」またはカレンダー上のイベントから、キャンセルしたい予約の「取消」ボタンをクリックしてください。</p>
            <h4>ユーザー管理:</h4>
            <p>「利用者:」の右側にある「ユーザ管理」ボタンをクリックすると、ユーザー管理画面が開きます。新しいユーザーの追加や、不要になったユーザーの削除ができます。ただし、予約が紐付いているユーザーは削除できません。</p>
            <h4>カレンダーの操作:</h4>
            <p>カレンダーは月、週、日表示を切り替えることができます。左右の矢印で月を移動し、今日のボタンで今日の日付に戻ることができます。</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales/ja.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/ja.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('calendar');
            var calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'dayGridMonth',
                locale: 'ja',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                events: <?= $eventsJson ?>,
                eventDidMount: function(info) {
                    info.el.classList.add('fullcalendar-event');
                },
                // 必要に応じて、イベントクリック時の処理を追加
                // eventClick: function(info) {
                //     var reservationId = info.event.extendedProps.reservation_id;
                //     if (confirm('この予約をキャンセルしますか？')) {
                //         // JavaScriptでキャンセル処理を呼び出す例 (delete.phpへのPOSTリクエスト)
                //         var form = document.createElement('form');
                //         form.method = 'POST';
                //         form.action = 'delete.php';
                //         var input = document.createElement('input');
                //         input.type = 'hidden';
                //         input.name = 'id';
                //         input.value = reservationId;
                //         form.appendChild(input);
                //         document.body.appendChild(form);
                //         form.submit();
                //     }
                // }
            });
            calendar.render();

            // Flatpickrでdatepickerを初期化
            const dateInput = document.getElementById('date');
            if (dateInput) {
                const datePicker = flatpickr(dateInput, {
                    locale: "ja",
                    dateFormat: "Y-m-d",
                    defaultDate: "today",
                    minDate: "today",
                    allowInput: true,
                    clickOpens: true,
                    disableMobile: true,
                    onReady: function() {
                        console.log("Flatpickr initialized successfully");
                    },
                    onChange: function(selectedDates, dateStr, instance) {
                        console.log("Date changed:", dateStr);
                    }
                });

                // カスタムアイコンをクリック可能にする
                const dateIcon = document.querySelector('.date-icon');
                if (dateIcon) {
                    dateIcon.addEventListener('click', function() {
                        console.log("Date icon clicked");
                        datePicker.open();
                    });
                } else {
                    console.error("Date icon not found");
                }
            } else {
                console.error("Date input element not found");
            }

            // デフォルトの開始時間と終了時間を設定（例: 9:00-10:00）
            const startTimeEl = document.getElementById('start_time');
            const endTimeEl = document.getElementById('end_time');
            if (startTimeEl) startTimeEl.value = '09:00';
            if (endTimeEl) endTimeEl.value = '10:00';

            console.log('DOMContentLoaded: initializing filters and calendar');

            // 予約一覧のフィルタリングロジック
            const filterTodayButton = document.getElementById('filterToday');
            const filterThisYearButton = document.getElementById('filterThisYear');
            const filterAllButton = document.getElementById('filterAll');
            const roomFilterSelect = document.getElementById('roomFilter');
            const userFilterSelect = document.getElementById('userFilter'); // 新しい利用者フィルター
            let reservationTableBody = document.querySelector('.list-section tbody');
            if (!reservationTableBody) {
                // テーブルが存在しない場合は null をセットし、後続処理でガードする
                console.warn('reservationTableBody not found; table may not be present in DOM');
                reservationTableBody = null;
            }

            // フルカレンダーインスタンスをDOMContentLoadedスコープで利用できるようにする
            let calendarInstance = calendar; // FullCalendarのcalendar変数を参照

            async function fetchAndRenderReservations() {
                const activeFilterButton = document.querySelector('.filter-buttons button.active');
                let selectedYearFilter;

                if (activeFilterButton) {
                    const activeFilterButtonId = activeFilterButton.id;
                    if (activeFilterButtonId === 'filterToday') {
                        selectedYearFilter = 'today';
                    } else if (activeFilterButtonId === 'filterThisYear') {
                        selectedYearFilter = 'thisYear';
                    } else {
                        selectedYearFilter = 'all';
                    }
                } else {
                    selectedYearFilter = 'all'; // デフォルトは「全て」
                }
                const selectedRoomId = roomFilterSelect.value;
                const selectedUserId = userFilterSelect.value; // 利用者フィルターの値を取得

                const params = new URLSearchParams();
                params.append('year', selectedYearFilter);
                params.append('room_id', selectedRoomId);
                params.append('user_id', selectedUserId); // 利用者フィルターのパラメータを追加

                try {
                    const response = await fetch(`./fetch_reservations.php?${params.toString()}`);

                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }

                    const data = await response.json();

                    if (data.success) {
                        renderReservations(data.reservations);
                        updateFullCalendarEvents(data.reservations);
                    } else {
                        console.error('Error fetching reservations:', data.message);
                        if (reservationTableBody) reservationTableBody.innerHTML = '<tr><td colspan="7">予約の読み込み中にエラーが発生しました。</td></tr>';
                    }
                } catch (error) {
                    console.error('Network error (fetchAndRenderReservations):', error);
                    if (reservationTableBody) reservationTableBody.innerHTML = '<tr><td colspan="7">ネットワークエラーが発生しました。詳細はコンソールを確認してください。</td></tr>';
                }
            }

            function renderReservations(reservations) {
                if (reservationTableBody) reservationTableBody.innerHTML = ''; // テーブルをクリア

                const dynamicPopupMessage = document.getElementById('dynamicPopupMessage');
                const dynamicPopupTitle = dynamicPopupMessage.querySelector('h3');
                const dynamicPopupContent = dynamicPopupMessage.querySelector('p');

                // ポップアップを一旦非表示にする
                dynamicPopupMessage.style.display = 'none';
                closePopup(); // ポップアップを閉じる

                const filterTodayButton = document.getElementById('filterToday');
                const isTodayFilterActive = filterTodayButton && filterTodayButton.classList.contains('active');

                // 今日の日付を取得 (YYYY-MM-DD形式)
                const today = new Date();
                const todayDateString = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;

                if (reservations.length === 0) {
                    if (isTodayFilterActive) {
                        // 「本日」フィルターがアクティブで予約がない場合
                        dynamicPopupTitle.textContent = '本日の予約はありません';
                        dynamicPopupContent.textContent = '現在、今日の日付の予約は登録されていません。';
                        dynamicPopupMessage.style.display = 'block';
                        openPopup();
                    } else {
                        // それ以外のフィルターで予約がない場合
                        const noReservationRow = document.createElement('tr');
                        noReservationRow.innerHTML = '<td colspan="7">現在、条件に合う予約はありません。</td>';
                        if (reservationTableBody) reservationTableBody.appendChild(noReservationRow);
                    }
                    return;
                }

                reservations.forEach(reservation => {
                    const row = document.createElement('tr');
                    row.dataset.roomId = reservation.room_id;

                    let roomClass = '';
                    let roomStyle = '';
                    if (reservation.room_name === 'キャリコン室') {
                        roomClass = 'career-room';
                        roomStyle = 'style="color: darkgreen;"';
                    } else if (reservation.room_name === '事務室') {
                        roomClass = 'office-room';
                        roomStyle = 'style="color: brown;"';
                    }

                    // 予約の日付が今日の日付と一致するかチェックし、一致すれば行にインラインスタイルを追加
                    const reservationDateOnly = formatDateForCalendar(reservation.date);
                    if (reservationDateOnly === todayDateString) {
                        row.style.backgroundColor = '#e6f7ff'; // 薄い青色
                    }

                    row.innerHTML = `
                        <td class="date-column">${htmlspecialchars(formatDateWithWeekday(reservation.date))}</td>
                        <td>${htmlspecialchars(reservation.start_time)}</td>
                        <td>${htmlspecialchars(reservation.end_time)}</td>
                        <td>${htmlspecialchars(reservation.user_name)}</td>
                        <td class="room-column ${roomClass}" ${roomStyle}>${htmlspecialchars(reservation.room_name)}</td>
                        <td>${htmlspecialchars(reservation.note || '')}</td>
                        <td>
                            <form action="delete.php" method="POST" onsubmit="return confirm('この予約をキャンセルしますか？');">
                                <input type="hidden" name="id" value="${htmlspecialchars(reservation.id)}">
                                <button type="submit" class="cancel-button">取消</button>
                            </form>
                        </td>
                    `;
                    if (reservationTableBody) reservationTableBody.appendChild(row);
                });
            }

            function updateFullCalendarEvents(reservations) {
                const events = reservations.map(reservation => ({
                    title: `${reservation.room_name} - ${reservation.user_name}`,
                    start: `${formatDateForCalendar(reservation.date)}T${reservation.start_time}`,
                    end: `${formatDateForCalendar(reservation.date)}T${reservation.end_time}`,
                    extendedProps: {
                        reservation_id: reservation.id
                    }
                }));
                calendarInstance.setOption('events', events);
            }

            // htmlspecialchars関数をJavaScriptで定義
            function htmlspecialchars(str) {
                return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
            }

            // 表示用に日付末尾の空の括弧を除去
            /*
            function formatDateForDisplay(dateStr) {
                if (dateStr == null) return '';
                let s = String(dateStr).trim();
                // 空の括弧を全体から除去（半角・全角）
                s = s.replace(/[（(]\s*[）)]/g, '');
                // 曜日だけの括弧（例: (月) / （月））を全体から除去
                s = s.replace(/[（(]\s*[月火水木金土日]+\s*[）)]/g, '');
                // 末尾に残る任意内容の括弧を除去
                s = s.replace(/\s*[（(][^）)]*[）)]\s*$/u, '');
                return s.trim();
            }
            */

            // カレンダー用に日付を整形（末尾の空括弧を除去し、/ を - に）
            function formatDateForCalendar(dateStr) {
                if (dateStr == null) return '';
                let s = String(dateStr).trim();
                s = s.replace(/[（(]\s*[）)]/g, '');
                s = s.replace(/[（(]\s*[月火水木金土日]+\s*[）)]/g, '');
                s = s.replace(/\s*[（(][^）)]*[）)]\s*$/u, '');
                // 区切り統一
                s = s.replace(/[／/]/g, '-');
                return s.trim();
            }

            // 予約一覧用：必ず曜日を括弧付きで付与（例: 2025/10/20(月)）
            function formatDateWithWeekday(dateStr) {
                if (!dateStr) return '';
                let s = String(dateStr).trim();
                const usedSlash = s.includes('/');
                // 既存の括弧（空含む・曜日含む）を一旦末尾から除去
                s = s.replace(/\s*[（(][^）)]*[）)]\s*$/u, '').trim();
                // 区切りをハイフンに正規化して Date にパース
                const normalized = s.replace(/[／/]/g, '-');
                const d = new Date(normalized);
                if (isNaN(d.getTime())) {
                    return s; // パース不可なら元を返す
                }
                const youbi = '日月火水木金土'[d.getDay()];
                // 表示区切りは元の形式に合わせる
                const y = d.getFullYear();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                const base = usedSlash ? `${y}/${m}/${day}` : `${y}-${m}-${day}`;
                return `${base}(${youbi})`;
            }

            if (filterTodayButton) {
                filterTodayButton.addEventListener('click', function() {
                    filterTodayButton.classList.add('active');
                    if (filterThisYearButton) filterThisYearButton.classList.remove('active');
                    if (filterAllButton) filterAllButton.classList.remove('active');
                    // Fetch reservations for today
                    fetchAndRenderReservations();
                });
            } else {
                console.warn('filterTodayButton not found');
            }

            // Attach filter button handlers only if elements exist
            if (filterThisYearButton) {
                filterThisYearButton.addEventListener('click', function() {
                    filterThisYearButton.classList.add('active');
                    if (filterTodayButton) filterTodayButton.classList.remove('active');
                    if (filterAllButton) filterAllButton.classList.remove('active');
                    fetchAndRenderReservations();
                });
            } else {
                console.warn('filterThisYearButton not found');
            }

            if (filterAllButton) {
                filterAllButton.addEventListener('click', function() {
                    filterAllButton.classList.add('active');
                    if (filterThisYearButton) filterThisYearButton.classList.remove('active');
                    if (filterTodayButton) filterTodayButton.classList.remove('active');
                    fetchAndRenderReservations();
                });
            } else {
                console.warn('filterAllButton not found');
            }

            if (roomFilterSelect) roomFilterSelect.addEventListener('change', fetchAndRenderReservations);
            if (userFilterSelect) userFilterSelect.addEventListener('change', fetchAndRenderReservations); // 利用者フィルターのイベントリスナーを追加

            // 初期表示は「全て」の年、「全て」の部屋でフィルタリング
            fetchAndRenderReservations();

            // HELPボタンとポップアップのロジック
            const helpButton = document.getElementById('helpButton');
            const helpPopup = document.getElementById('helpPopup');
            const popupCloseButtons = document.querySelectorAll('.popup-close, .popup-close-button');

            // デバッグ用: HELPボタンが正しく取得できているか確認
            console.log('HELP Button:', helpButton);
            console.log('HELP Popup:', helpPopup);

            function openPopup() {
                console.log('Opening popup...');
                const dynamicMsg = document.getElementById('dynamicPopupMessage');
                const popupContent = helpPopup.querySelector('.popup-content');
                // If dynamic message is visible, hide the static help content so only the dynamic message shows
                if (dynamicMsg && dynamicMsg.style.display === 'block') {
                    Array.from(popupContent.children).forEach(ch => {
                        if (ch.id === 'dynamicPopupMessage' || ch.classList.contains('popup-close') || ch.classList.contains('popup-close-button')) return;
                        // store original display so we can restore on close
                        ch.dataset._origDisplay = ch.style.display || '';
                        ch.style.display = 'none';
                    });
                }
                helpPopup.classList.add('active');
            }

            function closePopup() {
                console.log('Closing popup...');
                const popupContent = helpPopup.querySelector('.popup-content');
                const dynamicMsg = document.getElementById('dynamicPopupMessage');
                // restore any elements we hid when opening dynamic message
                if (popupContent) {
                    Array.from(popupContent.children).forEach(ch => {
                        if (ch.dataset && ch.dataset._origDisplay !== undefined) {
                            ch.style.display = ch.dataset._origDisplay;
                            delete ch.dataset._origDisplay;
                        }
                    });
                }
                // hide dynamic message when closing
                if (dynamicMsg) dynamicMsg.style.display = 'none';
                helpPopup.classList.remove('active');
            }

            if (helpButton) {
                helpButton.addEventListener('click', function(e) {
                    console.log('HELP button clicked!');
                    e.preventDefault();
                    e.stopPropagation();
                    openPopup();
                });
                
                // 追加のデバッグ: ボタンがクリック可能かテスト
                helpButton.addEventListener('mousedown', function() {
                    console.log('HELP button mousedown detected');
                });
            } else {
                console.error('HELP button not found!');
            }

            popupCloseButtons.forEach(button => {
                button.addEventListener('click', closePopup);
            });

            // エスケープキーでポップアップを閉じる
            document.addEventListener('keydown', function(event) {
                if (event.key === 'Escape' && helpPopup.classList.contains('active')) {
                    closePopup();
                }
            });
        });
    </script>
</body>
</html>
