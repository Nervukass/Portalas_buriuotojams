<?php
/**
 * MySQL prisijungimo nustatymai.
 *
 * Aplinkos kintamuosius galima nustatyti Apache konfigūracijoje arba operacinėje
 * sistemoje. Jei jie nenustatyti, naudojamos vietinio XAMPP tipo diegimo reikšmės.
 */

function getDatabaseConnection()
{
    date_default_timezone_set('Europe/Vilnius');
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $host = getenv('PORTAL_DB_HOST') ?: '127.0.0.1';
    $port = getenv('PORTAL_DB_PORT') ?: '3306';
    $database = getenv('PORTAL_DB_NAME') ?: 'portalas_buriuotojams';
    $username = getenv('PORTAL_DB_USER') ?: 'root';
    $password = getenv('PORTAL_DB_PASSWORD');

    if ($password === false) {
        $password = '';
    }

    $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $database . ';charset=utf8mb4';

    try {
        $connection = new PDO($dsn, $username, $password, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ));
        // weather_data forecast_time and collected_at are stored as UTC.
        $connection->exec("SET time_zone = '+00:00'");
    } catch (PDOException $exception) {
        throw new RuntimeException('Nepavyko prisijungti prie duomenų bazės.');
    }

    return $connection;
}
