<?php

require_once __DIR__ . '/OpenMeteoApiClient.php';

/** Nuskaito Open-Meteo prognozes ir saugiai atnaujina weather_data lentelę. */
class ForecastUpdateService
{
    private $database;
    private $client;

    public function __construct(PDO $database, OpenMeteoApiClient $client = null)
    {
        $this->database = $database;
        $this->client = $client === null ? new OpenMeteoApiClient() : $client;
    }

    public function updateActiveRegions()
    {
        $regions = $this->database->query('SELECT id, name, latitude, longitude FROM regions WHERE is_active = 1 ORDER BY id ASC')->fetchAll();
        $result = array('regions_updated' => 0, 'forecasts_saved' => 0, 'errors' => array());
        $save = $this->database->prepare(
            'INSERT INTO weather_data (region_id, forecast_time, collected_at, wind_speed, wind_direction_deg, temperature, wind_gusts)
             VALUES (:region_id, :forecast_time, UTC_TIMESTAMP(), :wind_speed, :wind_direction_deg, :temperature, :wind_gusts)
             ON DUPLICATE KEY UPDATE collected_at = UTC_TIMESTAMP(), wind_speed = VALUES(wind_speed),
                 wind_direction_deg = VALUES(wind_direction_deg), temperature = VALUES(temperature), wind_gusts = VALUES(wind_gusts)'
        );
        foreach ($regions as $region) {
            try {
                $rows = $this->client->getHourlyForecast($region['latitude'], $region['longitude']);
                $this->database->beginTransaction();
                foreach ($rows as $row) {
                    $save->execute(array(
                        ':region_id' => $region['id'], ':forecast_time' => $row['forecast_time'],
                        ':wind_speed' => $row['wind_speed'], ':wind_direction_deg' => $row['wind_direction_deg'],
                        ':temperature' => $row['temperature'], ':wind_gusts' => $row['wind_gusts'],
                    ));
                    $result['forecasts_saved']++;
                }
                $this->database->commit();
                $result['regions_updated']++;
            } catch (Throwable $exception) {
                if ($this->database->inTransaction()) { $this->database->rollBack(); }
                $result['errors'][] = $region['name'] . ': ' . $exception->getMessage();
            }
        }
        return $result;
    }
}
