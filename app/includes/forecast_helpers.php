<?php

require_once __DIR__ . '/report_helpers.php';

function portalNowUtc()
{
    return gmdate('Y-m-d H:i:s');
}

function forecastUtcTimestamp($forecastTime)
{
    $timestamp = strtotime((string) $forecastTime . ' UTC');
    return $timestamp === false ? null : $timestamp;
}

function isValidForecastRecord($forecast)
{
    $windSpeed = isset($forecast['wind_speed']) ? $forecast['wind_speed'] : null;
    if ($windSpeed === null || !is_numeric($windSpeed) || (float) $windSpeed < 0 || (float) $windSpeed > 999.99) {
        return false;
    }

    $direction = isset($forecast['wind_direction_deg']) ? $forecast['wind_direction_deg'] : null;
    if ($direction !== null && $direction !== '' && (!is_numeric($direction) || (float) $direction < 0 || (float) $direction > 360)) {
        return false;
    }

    return forecastUtcTimestamp(isset($forecast['forecast_time']) ? $forecast['forecast_time'] : null) !== null;
}

function isForecastDataStale($forecast, $maxAgeSeconds = 21600)
{
    if (!isset($forecast['collected_at']) || $forecast['collected_at'] === null) {
        return true;
    }

    $collectedAt = forecastUtcTimestamp($forecast['collected_at']);
    if ($collectedAt === null) {
        return true;
    }

    return (time() - $collectedAt) > $maxAgeSeconds;
}

function findExactOrNearestFutureForecast($forecasts, $nowUtc)
{
    $nowTimestamp = forecastUtcTimestamp($nowUtc);
    $nearest = null;
    $nearestDifference = PHP_INT_MAX;

    foreach ($forecasts as $forecast) {
        if (!isValidForecastRecord($forecast)) {
            continue;
        }

        $forecastTimestamp = forecastUtcTimestamp($forecast['forecast_time']);
        if ($forecastTimestamp === null || $forecastTimestamp < $nowTimestamp) {
            continue;
        }

        if (gmdate('Y-m-d H:i', $forecastTimestamp) === gmdate('Y-m-d H:i', $nowTimestamp)) {
            return array($forecast, true);
        }

        $difference = abs($forecastTimestamp - $nowTimestamp);
        if ($difference < $nearestDifference) {
            $nearest = $forecast;
            $nearestDifference = $difference;
        }
    }

    return array($nearest, false);
}

function findForecastNearestTarget($forecasts, $targetUtc, $nowUtc)
{
    $nowTimestamp = forecastUtcTimestamp($nowUtc);
    $targetTimestamp = forecastUtcTimestamp($targetUtc);
    if ($nowTimestamp === null || $targetTimestamp === null) {
        return null;
    }

    $future = array();
    foreach ($forecasts as $forecast) {
        if (!isValidForecastRecord($forecast)) {
            continue;
        }
        $timestamp = forecastUtcTimestamp($forecast['forecast_time']);
        if ($timestamp !== null && $timestamp >= $nowTimestamp) {
            $future[] = array('forecast' => $forecast, 'timestamp' => $timestamp);
        }
    }

    if (count($future) === 0) {
        return null;
    }

    usort($future, function ($a, $b) {
        return $a['timestamp'] <=> $b['timestamp'];
    });

    $gaps = array();
    for ($index = 1; $index < count($future); $index++) {
        $gap = $future[$index]['timestamp'] - $future[$index - 1]['timestamp'];
        if ($gap > 0) {
            $gaps[] = $gap;
        }
    }
    sort($gaps);
    if (count($gaps) > 0) {
        $middle = (int) floor(count($gaps) / 2);
        $cadence = count($gaps) % 2 === 1
            ? $gaps[$middle]
            : (int) (($gaps[$middle - 1] + $gaps[$middle]) / 2);
    } else {
        $cadence = 3600;
    }

    $allowedDifference = (int) round($cadence * 1.5);
    $best = null;
    $bestDifference = PHP_INT_MAX;
    foreach ($future as $item) {
        $difference = abs($item['timestamp'] - $targetTimestamp);
        if ($difference <= $allowedDifference && $difference < $bestDifference) {
            $best = $item['forecast'];
            $bestDifference = $difference;
        }
    }

    return $best;
}
