<?php
// Copyright (c) 2026 Ivan Dmytrenko (https://github.com/dmitrenkoivan/nbu-uonia-php)
// SPDX-License-Identifier: Apache-2.0

/**
 * EN: Fetch and display the Ukrainian Overnight Index Average (UONIA) live from the
 *     National Bank of Ukraine API (bank.gov.ua/NBU_uonia?id_api=UONIA_UnsecLoansDepo)
 *     without saving data to any database or local file.
 *     Compatible with PHP 5.6 through PHP 8.4 (CLI, Web, and library include).
 *
 *     About UONIA:
 *     UONIA (Ukrainian Overnight Index Average) is the official UAH risk-free overnight
 *     benchmark interest rate calculated by the NBU from actual unsecured interbank
 *     overnight lending/deposit transactions (analogous to ESTR in EUR or SOFR in USD).
 *     It is used for floating-rate credit agreements, treasury pricing, and derivatives.
 *
 * UA: Отримання та відображення Українського індексу міжбанківських ставок овернайт (UONIA)
 *     напряму з API НБУ (bank.gov.ua/NBU_uonia?id_api=UONIA_UnsecLoansDepo)
 *     без збереження даних у базу або локальний файл.
 *     Сумісний з PHP від 5.6 до 8.4 (CLI, Веб та підключення як бібліотека).
 *
 *     Про продукт UONIA:
 *     UONIA — офіційний індикатор вартості гривневих ресурсів овернайт на міжбанківському
 *     незабезпеченому ринку (аналог ESTR для EUR або SOFR для USD), який розраховує НБУ
 *     за фактичними угодами кредитування/депозитів. Застосовується у кредитах із плаваючою
 *     ставкою, казначейських розрахунках та похідних фінансових інструментах.
 */

define('NBU_UONIA_BASE_URL', 'https://bank.gov.ua/NBU_uonia');
define('NBU_UONIA_DEFAULT_ID', 'UONIA_UnsecLoansDepo');

/**
 * EN: Build the NBU UONIA API URL for the latest rate or a YYYYMMDD date range.
 * UA: Формує URL API НБУ UONIA для останньої ставки або діапазону дат YYYYMMDD.
 *
 * @param string $startYyyymmdd Optional start date 'YYYYMMDD'
 * @param string $endYyyymmdd   Optional end date 'YYYYMMDD'
 * @param string $idApi         API indicator ID (default: UONIA_UnsecLoansDepo)
 * @return string
 * @throws Exception
 */
function uonia_build_url($startYyyymmdd = '', $endYyyymmdd = '', $idApi = NBU_UONIA_DEFAULT_ID)
{
    $params = array(
        'id_api=' . rawurlencode($idApi)
    );
    if ($startYyyymmdd !== '') {
        if (!preg_match('/^\d{8}$/', $startYyyymmdd)) {
            throw new Exception('Invalid start date (expected YYYYMMDD): ' . $startYyyymmdd);
        }
        $params[] = 'start=' . $startYyyymmdd;
    }
    if ($endYyyymmdd !== '') {
        if (!preg_match('/^\d{8}$/', $endYyyymmdd)) {
            throw new Exception('Invalid end date (expected YYYYMMDD): ' . $endYyyymmdd);
        }
        $params[] = 'end=' . $endYyyymmdd;
    }
    $params[] = 'json';
    return NBU_UONIA_BASE_URL . '?' . implode('&', $params);
}

/**
 * EN: Perform an HTTP GET request using cURL or file_get_contents() fallback.
 * UA: Виконує HTTP GET-запит через cURL або file_get_contents().
 *
 * @param string $url
 * @param int    $timeout
 * @return string
 * @throws Exception
 */
function uonia_http_get($url, $timeout)
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, (int)$timeout);
        curl_setopt($ch, CURLOPT_USERAGENT, 'nbu-uonia-php/0.1');
        $body = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $code >= 400) {
            throw new Exception('HTTP request failed: ' . ($err ? $err : 'status ' . $code));
        }
        return $body;
    }

    $ctx = stream_context_create(array(
        'http' => array(
            'method' => 'GET',
            'timeout' => (int)$timeout,
            'header' => "User-Agent: nbu-uonia-php/0.1\r\n"
        )
    ));
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        throw new Exception('HTTP request failed via file_get_contents');
    }
    return $body;
}

/**
 * EN: Fetch UONIA rate records live from bank.gov.ua (no database or file caching).
 *     Each record contains: dt (DD.MM.YYYY), id_api, value (% p.a.), special ('N' or flag).
 * UA: Завантажує записи UONIA напряму з bank.gov.ua (без бази даних і без кешу у файлах).
 *     Кожен запис містить: dt (ДД.ММ.РРРР), id_api, value (% річних), special ('N' або ознака).
 *
 * @param string $startYyyymmdd
 * @param string $endYyyymmdd
 * @param int    $timeout
 * @return array
 * @throws Exception
 */
function uonia_fetch_rates($startYyyymmdd = '', $endYyyymmdd = '', $timeout = 15)
{
    $url = uonia_build_url($startYyyymmdd, $endYyyymmdd, NBU_UONIA_DEFAULT_ID);
    $body = uonia_http_get($url, $timeout);
    $data = json_decode($body, true);
    if (!is_array($data)) {
        throw new Exception('Invalid JSON returned by NBU UONIA API');
    }
    return $data;
}

/**
 * EN: Escape text safely for HTML output.
 * UA: Безпечно екранує текст для виводу в HTML.
 *
 * @param mixed $text
 * @return string
 */
function uonia_esc($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

/**
 * EN: CLI entry point (--start=YYYYMMDD, --end=YYYYMMDD, --json).
 * UA: Точка входу CLI (--start=YYYYMMDD, --end=YYYYMMDD, --json).
 *
 * @param array $argv
 * @return int
 */
function uonia_run_cli($argv)
{
    $start = '';
    $end = '';
    $asJson = false;

    $args = array_slice($argv, 1);
    $n = count($args);
    for ($i = 0; $i < $n; $i++) {
        $arg = $args[$i];
        if (strpos($arg, '--start=') === 0) {
            $start = substr($arg, 8);
        } elseif ($arg === '--start' && $i + 1 < $n) {
            $start = $args[++$i];
        } elseif (strpos($arg, '--end=') === 0) {
            $end = substr($arg, 6);
        } elseif ($arg === '--end' && $i + 1 < $n) {
            $end = $args[++$i];
        } elseif ($arg === '--json') {
            $asJson = true;
        }
    }

    try {
        $rates = uonia_fetch_rates($start, $end, 15);
    } catch (Exception $e) {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
        return 1;
    }

    if ($asJson) {
        echo json_encode($rates) . "\n";
        return 0;
    }

    if (count($rates) === 0) {
        echo "No UONIA records returned.\n";
        return 1;
    }

    echo "NBU UONIA (Ukrainian Overnight Index Average — Unsecured Loans/Deposits):\n";
    foreach ($rates as $r) {
        $dt = isset($r['dt']) ? $r['dt'] : '-';
        $val = isset($r['value']) ? (float)$r['value'] : 0.0;
        $sp = isset($r['special']) ? $r['special'] : '-';
        echo sprintf("  %s | %7.4f%% p.a. | special: %s\n", $dt, $val, $sp);
    }
    return 0;
}

/**
 * EN: Web/HTTP entry point (?start=YYYYMMDD&end=YYYYMMDD&format=json).
 * UA: Веб-точка входу (?start=YYYYMMDD&end=YYYYMMDD&format=json).
 */
function uonia_run_web()
{
    $start = isset($_GET['start']) ? trim($_GET['start']) : '';
    $end = isset($_GET['end']) ? trim($_GET['end']) : '';
    $error = '';
    $rates = array();

    try {
        $rates = uonia_fetch_rates($start, $end, 15);
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    if (isset($_GET['format']) && $_GET['format'] === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($error !== '' ? array('error' => $error) : $rates);
        return;
    }

    header('Content-Type: text/html; charset=utf-8');
    echo "<!doctype html><html><head><meta charset=\"utf-8\"><title>NBU UONIA (PHP)</title></head><body>\n";
    echo "<h2>NBU UONIA — Український індекс міжбанківських ставок овернайт</h2>\n";
    if ($error !== '') {
        echo '<p style="color:red">Error / Помилка: ' . uonia_esc($error) . "</p></body></html>";
        return;
    }
    echo "<table border=\"1\" cellpadding=\"6\" cellspacing=\"0\"><tr><th>Date / Дата</th><th>Indicator</th><th>Rate (% p.a.)</th><th>Special</th></tr>\n";
    foreach ($rates as $r) {
        echo '<tr><td>' . uonia_esc(isset($r['dt']) ? $r['dt'] : '') . '</td>'
            . '<td>' . uonia_esc(isset($r['id_api']) ? $r['id_api'] : '') . '</td>'
            . '<td align="right"><b>' . number_format((float)(isset($r['value']) ? $r['value'] : 0), 4, '.', '') . '%</b></td>'
            . '<td align="center">' . uonia_esc(isset($r['special']) ? $r['special'] : '') . "</td></tr>\n";
    }
    echo "</table></body></html>\n";
}

// Run CLI or Web handler only when invoked directly (safe to require_once as a library).
if (php_sapi_name() === 'cli' && isset($argv) && isset($argv[0]) && realpath($argv[0]) === realpath(__FILE__)) {
    exit(uonia_run_cli($argv));
} elseif (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    uonia_run_web();
}
