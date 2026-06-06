<?php
// config/db.php - PDO database connection (prepared statements)
// Settings for CAMPP (Caddy + MariaDB + PHP).
// CAMPP's MariaDB uses port 3307 (not 3306) - see the CAMPP app window.
// If DB login fails, check the MariaDB user/password in CAMPP > Settings.

const DB_HOST    = '127.0.0.1';
const DB_PORT    = '3307';   // CAMPP MariaDB
const DB_NAME    = 'hostel_srru';
const DB_USER    = 'root';
const DB_PASS    = '';       // set this if CAMPP configured a password
const DB_CHARSET = 'utf8mb4';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false, // real prepared statements (anti SQL injection)
        ]);
    }
    return $pdo;
}
