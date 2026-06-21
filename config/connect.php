<?php
$DB_HOST = '127.0.0.1';
$DB_USER = 'admin';
$DB_PASS = 'admin';
$DB_NAME = 'alinapp';

if (!defined('ALINAPP_THEME_BUFFER')) {
    define('ALINAPP_THEME_BUFFER', true);
    ob_start();
    register_shutdown_function(static function (): void {
        $output = ob_get_clean();
        if ($output === false) {
            return;
        }

        if (strpos($output, 'js/app.js') === false && strpos($output, '</body>') !== false) {
            $output = str_replace(
                '</body>',
                '<script src="/alinapp/js/app.js"></script>' . "\n</body>",
                $output
            );
        }

        echo $output;
    });
}

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    die('Ошибка подключения к БД: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');
?>