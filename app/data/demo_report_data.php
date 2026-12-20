<?php

/**
 * Tik ataskaitos demonstravimo režimui skirti pavyzdžiai.
 * Jie niekada nerašomi į weather_data lentelę ir nėra tikra prognozė.
 */
function getDemoReportData($regionName, $startDate = null)
{
    // Datos priderinamos prie pasirinkto laikotarpio, kad demonstracinė
    // ataskaita neatrodytų kaip tikra, kito laikotarpio prognozė.
    $date = is_string($startDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)
        ? $startDate
        : '2026-06-01';

    return array(
        array('forecast_time' => $date . ' 09:00:00', 'wind_speed' => 9.5, 'wind_direction_deg' => 270, 'temperature' => 17.2),
        array('forecast_time' => $date . ' 12:00:00', 'wind_speed' => 13.0, 'wind_direction_deg' => 275, 'temperature' => 19.1),
        array('forecast_time' => $date . ' 15:00:00', 'wind_speed' => 16.4, 'wind_direction_deg' => 260, 'temperature' => 20.0),
        array('forecast_time' => $date . ' 18:00:00', 'wind_speed' => 7.2, 'wind_direction_deg' => 210, 'temperature' => 18.3),
        array('forecast_time' => $date . ' 21:00:00', 'wind_speed' => 11.1, 'wind_direction_deg' => 280, 'temperature' => 15.7),
    );
}
