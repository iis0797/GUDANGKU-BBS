<?php
declare(strict_types=1);
// Database khusus demonstrasi/staging; jangan gunakan database produksi.
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'gudangku_staging';
const DB_USER = 'root';
const DB_PASS = '';
const DEMO_MODE = true;
date_default_timezone_set('Asia/Jakarta');
session_start();
function db(): PDO {
    static $db;
    if (!$db) $db = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    return $db;
}
function loggedIn(): bool { return isset($_SESSION['petugas']); }
function e(string $s): string {return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');}
