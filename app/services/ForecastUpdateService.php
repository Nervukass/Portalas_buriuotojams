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
                $existingCountStatement = $this->database->prepare(
                    'SELECT COUNT(*) FROM weather_data WHERE region_id = :region_id'
                );
                $existingCountStatement->execute(array(':region_id' => $region['id']));
                $isInitialRegionFill = (int) $existingCountStatement->fetchColumn() === 0;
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
                if (!$isInitialRegionFill) {
                    $this->createNotificationsForRegion($region['id']);
                }
                $result['regions_updated']++;
            } catch (Throwable $exception) {
                if ($this->database->inTransaction()) { $this->database->rollBack(); }
                $result['errors'][] = $region['name'] . ': ' . $exception->getMessage();
            }
        }
        return $result;
    }

    private function createNotificationsForRegion($regionId)
    {
        $preferencesStatement = $this->database->prepare(
            'SELECT id, user_id, min_wind_speed, max_wind_speed, wind_direction
             FROM user_preferences
             WHERE region_id = :region_id AND is_active = 1'
        );
        $preferencesStatement->execute(array(':region_id' => $regionId));
        $preferences = $preferencesStatement->fetchAll();
        if (count($preferences) === 0) {
            return;
        }

        $regionStatement = $this->database->prepare('SELECT name FROM regions WHERE id = :id LIMIT 1');
        $regionStatement->execute(array(':id' => $regionId));
        $region = $regionStatement->fetch();
        if ($region === false) {
            return;
        }

        $weatherStatement = $this->database->prepare(
            'SELECT id, forecast_time, wind_speed, wind_direction_deg, temperature
             FROM weather_data
             WHERE region_id = :region_id AND forecast_time >= :now_utc
             ORDER BY forecast_time ASC'
        );
        $weatherStatement->execute(array(
            ':region_id' => $regionId,
            ':now_utc' => gmdate('Y-m-d H:i:s'),
        ));
        $forecasts = $weatherStatement->fetchAll();
        if (count($forecasts) === 0) {
            return;
        }

        $insertStatement = $this->database->prepare(
            'INSERT IGNORE INTO notifications
             (user_id, preference_id, weather_data_id, title, message, status, is_read, sent_at, created_at, source_key)
             VALUES
             (:user_id, :preference_id, :weather_data_id, :title, :message, \'sent\', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP(), :source_key)'
        );

        foreach ($preferences as $preference) {
            $episodes = $this->matchingEpisodes($forecasts, $preference);
            foreach ($episodes as $episode) {
                $start = $episode[0];
                $end = $episode[count($episode) - 1];
                $sourceKey = hash('sha256', (int) $preference['id'] . ':' . $start['forecast_time']);
                $startLocal = $this->formatVilniusTime($start['forecast_time']);
                $endLocal = $this->formatVilniusTime($end['forecast_time']);
                $title = 'Atsirado tinkamos vėjo sąlygos ' . $region['name'] . '!';

                $message = 'Jūsų pasirinktoje vietovėje prognozuojamos pageidaujamos vėjo sąlygos.' . PHP_EOL . PHP_EOL
                    . 'Regionas: ' . $region['name'] . '.' . PHP_EOL
                    . 'Prognozės pradžia: ' . $startLocal . '.' . PHP_EOL
                    . 'Vėjo stiprumas: ' . number_format((float) $start['wind_speed'], 1, ',', '.') . ' mazgų.';
                if ($start['wind_direction_deg'] !== null) {
                    $message .= PHP_EOL . 'Vėjo kryptis: ' . $this->directionText((int) $start['wind_direction_deg']) . '.';
                }
                if ($start['temperature'] !== null) {
                    $message .= PHP_EOL . 'Oro temperatūra: ' . number_format((float) $start['temperature'], 1, ',', '.') . ' °C.';
                }
                $message .= PHP_EOL . 'Prognozuojamas tinkamų sąlygų laikotarpis tęsiasi iki ' . $endLocal . '.';

                $insertStatement->execute(array(
                    ':user_id' => (int) $preference['user_id'],
                    ':preference_id' => (int) $preference['id'],
                    ':weather_data_id' => (int) $start['id'],
                    ':title' => $title,
                    ':message' => $message,
                    ':source_key' => $sourceKey,
                ));
            }
        }
    }

    private function matchingEpisodes(array $forecasts, array $preference)
    {
        $timestamps = array();
        foreach ($forecasts as $forecast) {
            $timestamp = strtotime($forecast['forecast_time'] . ' UTC');
            if ($timestamp !== false) {
                $timestamps[] = $timestamp;
            }
        }

        $gaps = array();
        for ($index = 1; $index < count($timestamps); $index++) {
            $gap = $timestamps[$index] - $timestamps[$index - 1];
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
        $allowedGap = (int) ($cadence * 1.5);

        $episodes = array();
        $current = array();
        $previousMatchingTimestamp = null;
        foreach ($forecasts as $forecast) {
            $timestamp = strtotime($forecast['forecast_time'] . ' UTC');
            if ($timestamp === false) {
                continue;
            }

            if (!$this->forecastMatchesPreference($forecast, $preference)) {
                if (count($current) > 0) {
                    $episodes[] = $current;
                    $current = array();
                }
                $previousMatchingTimestamp = null;
                continue;
            }

            if (count($current) > 0
                && $previousMatchingTimestamp !== null
                && ($timestamp - $previousMatchingTimestamp) > $allowedGap) {
                $episodes[] = $current;
                $current = array();
            }
            $current[] = $forecast;
            $previousMatchingTimestamp = $timestamp;
        }
        if (count($current) > 0) {
            $episodes[] = $current;
        }

        return $episodes;
    }

    private function formatVilniusTime($utcTime)
    {
        $date = new DateTime($utcTime, new DateTimeZone('UTC'));
        $date->setTimezone(new DateTimeZone('Europe/Vilnius'));
        return $date->format('Y-m-d H:i');
    }

    private function forecastMatchesPreference(array $weather, array $preference)
    {
        $speed = (float) $weather['wind_speed'];
        if ($speed < (float) $preference['min_wind_speed']) {
            return false;
        }
        if ($preference['max_wind_speed'] !== null && $speed > (float) $preference['max_wind_speed']) {
            return false;
        }
        if ($preference['wind_direction'] === null || $preference['wind_direction'] === '') {
            return true;
        }
        if ($weather['wind_direction_deg'] === null) {
            return false;
        }

        return $this->directionSector((int) $weather['wind_direction_deg'])
            === $this->directionSectorFromCode($preference['wind_direction']);
    }

    private function directionSectorFromCode($code)
    {
        $codes = array('N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW');
        $index = array_search($code, $codes, true);
        return $index === false ? -1 : (int) $index;
    }

    private function directionSector($degrees)
    {
        return (int) floor((((int) $degrees % 360) + 22.5) / 45) % 8;
    }

    private function directionText($degrees)
    {
        if ($degrees === null) {
            return 'nežinomos krypties';
        }
        $codes = array('šiaurės', 'šiaurės rytų', 'rytų', 'pietryčių', 'pietų', 'pietvakarių', 'vakarų', 'šiaurės vakarų');
        return $codes[$this->directionSector((int) $degrees)];
    }

    private function preferenceDescription(array $preference)
    {
        $description = 'minimalus vėjo stiprumas ' . number_format((float) $preference['min_wind_speed'], 1, ',', '.') . ' mazgų';
        if ($preference['max_wind_speed'] !== null) {
            $description .= '–' . number_format((float) $preference['max_wind_speed'], 1, ',', '.') . ' mazgų';
        }
        if ($preference['wind_direction'] !== null && $preference['wind_direction'] !== '') {
            $description .= ', kryptis ' . $preference['wind_direction'];
        }
        return $description;
    }
}
