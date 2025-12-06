<?php
try {
    // データベースファイル 'test.db' に接続します。ファイルがなければ新規作成されます。
    $db = new SQLite3('test.db');

    // データベース接続成功のメッセージ
    echo "データベース 'test.db' に正常に接続しました。\n";

    // address テーブルを作成するSQL文
    // IF NOT EXISTS をつけることで、既にテーブルが存在する場合にエラーになるのを防ぎます。
    $createTableQuery = "
    CREATE TABLE IF NOT EXISTS address (
        id INTEGER,
        name VARCHAR(64),
        tel CHAR(20)
    )";

    // SQLを実行してテーブルを作成
    if ($db->exec($createTableQuery)) {
        echo "テーブル 'address' を作成しました。\n";
    } else {
        throw new Exception("テーブルの作成に失敗しました。");
    }

    // データを挿入するSQL文
    $insertQueries = [
        "INSERT INTO address (id, name, tel) VALUES (1, '斎藤', '03-234-5656')",
        "INSERT INTO address (id, name, tel) VALUES (2, '山田', '043-345-6789')"
    ];

    // 各INSERT文を実行
    foreach ($insertQueries as $query) {
        if ($db->exec($query)) {
            echo "データの挿入に成功しました: " . $query . "\n";
        } else {
            throw new Exception("データの挿入に失敗しました: " . $query);
        }
    }

} catch (Exception $e) {
    // エラーが発生した場合のメッセージ
    echo "エラー: " . $e->getMessage() . "\n";
} finally {
    // データベース接続を閉じる
    if (isset($db)) {
        $db->close();
        echo "データベース接続を閉じました。\n";
    }
}
?>
