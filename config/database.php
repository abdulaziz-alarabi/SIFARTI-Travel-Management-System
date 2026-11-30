<?php
/**
 * PDO connection (singleton). All queries in the project use prepared statements.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        cfg('db_host'),
        (int) cfg('db_port'),
        cfg('db_name')
    );

    try {
        $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        http_response_code(500);
        // Never print credentials or the DSN.
        $msg = cfg('debug') ? $ex->getMessage() : 'تعذّر الاتصال بقاعدة البيانات. تأكد من تشغيل MySQL واستيراد ملفات database/.';
        echo '<!DOCTYPE html><html lang="ar" dir="rtl"><meta charset="utf-8"><body style="font-family:sans-serif;padding:2rem">';
        echo '<h2>خطأ في الاتصال</h2><p>' . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . '</p></body></html>';
        exit;
    }
    return $pdo;
}
