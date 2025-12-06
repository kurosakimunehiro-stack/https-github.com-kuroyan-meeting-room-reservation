<?php

class Database
{
    private $pdo;
    private $dbFile = __DIR__ . '/reserveRoom.db';

    public function __construct()
    {
        try {
            $this->pdo = new PDO("sqlite:" . $this->dbFile);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->pdo->exec("PRAGMA foreign_keys = ON;"); // 外部キー制約を有効にする
            $this->initializeDatabase();
            error_log("Database connection successful."); // 成功ログ
        } catch (PDOException $e) {
            error_log("Database connection error: " . $e->getMessage()); // エラーログ
            die("データベース接続エラー: " . $e->getMessage());
        }
    }

    public function getPdo()
    {
        return $this->pdo;
    }

    private function initializeDatabase()
    {
        // rooms テーブル作成
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS rooms (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE
            )
        ");

        // users テーブル作成
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL UNIQUE
            )
        ");

        // reservations テーブル作成
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS reservations (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                date TEXT NOT NULL,
                start_time TEXT NOT NULL,
                end_time TEXT NOT NULL,
                user_id INTEGER NOT NULL,
                room_id INTEGER NOT NULL,
                note TEXT,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(date, room_id, start_time, end_time),
                FOREIGN KEY (user_id) REFERENCES users(id),
                FOREIGN KEY (room_id) REFERENCES rooms(id)
            )
        ");

        /*
        // reservations テーブルに status カラムを追加（存在しない場合のみ）
        $this->pdo->exec("
            ALTER TABLE reservations ADD COLUMN status TEXT DEFAULT 'active';
        ");
        */
        
        // 初期データの挿入 (存在しない場合のみ)
        $this->insertInitialData();
    }

    private function insertInitialData()
    {
        // Users
        $users = ['松田', '森','笘谷','井上','藤原','佐々木','吉永','その他'];

        foreach ($users as $userName) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM users WHERE name = ?");
            $stmt->execute([$userName]);
            if ($stmt->fetchColumn() == 0) {
                $stmt = $this->pdo->prepare("INSERT INTO users (name) VALUES (?)");
                $stmt->execute([$userName]);
            }
        }

        // Rooms
        $rooms = ['キャリコン部屋', '事務室'];
        foreach ($rooms as $roomName) {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM rooms WHERE name = ?");
            $stmt->execute([$roomName]);
            if ($stmt->fetchColumn() == 0) {
                $stmt = $this->pdo->prepare("INSERT INTO rooms (name) VALUES (?)");
                $stmt->execute([$roomName]);
            }
        }
    }
}

// グローバルでPDOオブジェクトを利用できるようにする
$database = new Database();
$pdo = $database->getPdo();

?>
