<?php

function windDirectionFromDegrees($degrees)
{
    if ($degrees === null || !is_numeric($degrees)) {
        return null;
    }

    $directions = array('N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW');
    $index = (int) floor((((float) $degrees + 22.5) % 360) / 45);

    return $directions[$index];
}

function buildReportRows($records, $preference)
{
    $rows = array();
    $totalWindHours = 0.0;
    $totalDirectionHours = 0.0;
    $totalMatchingHours = 0.0;
    $temperatures = array();
    $recordCount = count($records);

    for ($index = 0; $index < $recordCount; $index++) {
        $record = $records[$index];
        $durationHours = 0.0;

        $durationHours = 1.0; // Open-Meteo pateikia valandinius įrašus.
        if ($index + 1 < $recordCount) {
            $currentTime = strtotime($record['forecast_time'] . ' UTC');
            $nextTime = strtotime($records[$index + 1]['forecast_time'] . ' UTC');
            if ($currentTime !== false && $nextTime !== false && $nextTime > $currentTime) {
                $durationHours = min(1.0, ($nextTime - $currentTime) / 3600);
            }
        }

        $windMatches = (float) $record['wind_speed'] >= (float) $preference['min_wind_speed'];

        if ($preference['max_wind_speed'] !== null && $preference['max_wind_speed'] !== '') {
            $windMatches = $windMatches && (float) $record['wind_speed'] <= (float) $preference['max_wind_speed'];
        }

        $direction = windDirectionFromDegrees($record['wind_direction_deg']);
        $directionMatches = $preference['wind_direction'] === null || $preference['wind_direction'] === '' || $direction === $preference['wind_direction'];

        if ($windMatches) {
            $totalWindHours += $durationHours;
        }

        if ($directionMatches) {
            $totalDirectionHours += $durationHours;
        }

        if ($windMatches && $directionMatches) {
            $totalMatchingHours += $durationHours;
        }

        if ($record['temperature'] !== null && is_numeric($record['temperature'])) {
            $temperatures[] = (float) $record['temperature'];
        }

        $record['duration_hours'] = $durationHours;
        $record['direction_label'] = $direction;
        $record['wind_matches'] = $windMatches;
        $record['direction_matches'] = $directionMatches;
        $rows[] = $record;
    }

    return array(
        'rows' => $rows,
        'wind_hours' => $totalWindHours,
        'direction_hours' => $totalDirectionHours,
        'matching_hours' => $totalMatchingHours,
        'temperature_min' => count($temperatures) > 0 ? min($temperatures) : null,
        'temperature_max' => count($temperatures) > 0 ? max($temperatures) : null,
        'temperature_avg' => count($temperatures) > 0 ? array_sum($temperatures) / count($temperatures) : null,
    );
}

function formatUtcForVilnius($utcTime)
{
    try {
        $date = new DateTime($utcTime, new DateTimeZone('UTC'));
        $date->setTimezone(new DateTimeZone('Europe/Vilnius'));
        return $date->format('Y-m-d H:i');
    } catch (Exception $exception) {
        return $utcTime;
    }
}
