<?php

/** Saugi Open-Meteo Weather Forecast API klaida, tinkama parodyti naudotojui. */
class OpenMeteoApiException extends RuntimeException
{
}

/** Oficialios Open-Meteo Weather Forecast API klientas. */
class OpenMeteoApiClient
{
    const API_URL = 'https://api.open-meteo.com/v1/forecast';

    public function getHourlyForecast($latitude, $longitude)
    {
        $latitude = $this->normalizeCoordinate($latitude, -90, 90);
        $longitude = $this->normalizeCoordinate($longitude, -180, 180);
        $query = array(
            'latitude' => number_format($latitude, 6, '.', ''),
            'longitude' => number_format($longitude, 6, '.', ''),
            'hourly' => 'temperature_2m,wind_speed_10m,wind_direction_10m,wind_gusts_10m',
            'wind_speed_unit' => 'kn',
            'temperature_unit' => 'celsius',
            'timezone' => 'UTC',
            'forecast_days' => 7,
        );
        $url = self::API_URL . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        $body = $this->request($url);
        $data = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new OpenMeteoApiException('Open-Meteo API grąžino netinkamą JSON atsakymą.');
        }
        if (isset($data['error']) && $data['error']) {
            throw new OpenMeteoApiException('Open-Meteo API negalėjo pateikti pasirinktos vietovės prognozės.');
        }
        if (!isset($data['hourly']) || !is_array($data['hourly'])) {
            throw new OpenMeteoApiException('Open-Meteo API atsakyme nerasti valandiniai prognozių duomenys.');
        }

        return $this->extractHourlyRows($data['hourly']);
    }

    private function request($url)
    {
        if (!function_exists('curl_init')) {
            throw new OpenMeteoApiException('Serveryje neįjungtas PHP cURL plėtinys.');
        }
        $handle = curl_init($url);
        if ($handle === false) {
            throw new OpenMeteoApiException('Nepavyko paruošti Open-Meteo API užklausos.');
        }
        curl_setopt_array($handle, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => array('Accept: application/json', 'User-Agent: PortalasBuriuotojams/1.0'),
        ));
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($body === false) {
            throw new OpenMeteoApiException('Nepavyko prisijungti prie Open-Meteo API. Bandykite vėliau.');
        }
        if ($status === 429) {
            throw new OpenMeteoApiException('Viršytas Open-Meteo API užklausų limitas. Bandykite vėliau.');
        }
        if ($status < 200 || $status >= 300) {
            throw new OpenMeteoApiException('Open-Meteo API užklausa nepavyko. Bandykite vėliau.');
        }
        return $body;
    }

    private function extractHourlyRows($hourly)
    {
        if (!isset($hourly['time']) || !is_array($hourly['time'])) {
            throw new OpenMeteoApiException('Open-Meteo API atsakyme nėra prognozių laiko masyvo.');
        }
        $rows = array();
        foreach ($hourly['time'] as $index => $time) {
            $forecastTime = $this->parseUtcTime($time);
            $windSpeed = $this->valueAt($hourly, 'wind_speed_10m', $index);
            if ($forecastTime === null || !is_numeric($windSpeed)) {
                continue;
            }
            $direction = $this->valueAt($hourly, 'wind_direction_10m', $index);
            $temperature = $this->valueAt($hourly, 'temperature_2m', $index);
            $gusts = $this->valueAt($hourly, 'wind_gusts_10m', $index);
            $rows[] = array(
                'forecast_time' => $forecastTime,
                'wind_speed' => (float) $windSpeed,
                'wind_direction_deg' => is_numeric($direction) ? ((int) round((float) $direction) % 360) : null,
                'temperature' => is_numeric($temperature) ? (float) $temperature : null,
                'wind_gusts' => is_numeric($gusts) ? (float) $gusts : null,
            );
        }
        if (count($rows) === 0) {
            throw new OpenMeteoApiException('Open-Meteo API negrąžino išsaugotinų prognozės įrašų.');
        }
        return $rows;
    }

    private function valueAt($values, $key, $index)
    {
        return isset($values[$key]) && is_array($values[$key]) && array_key_exists($index, $values[$key])
            ? $values[$key][$index] : null;
    }

    private function parseUtcTime($value)
    {
        if (!is_string($value)) {
            return null;
        }
        $time = DateTime::createFromFormat('!Y-m-d\\TH:i', $value, new DateTimeZone('UTC'));
        return $time !== false && $time->format('Y-m-d\\TH:i') === $value ? $time->format('Y-m-d H:i:s') : null;
    }

    private function normalizeCoordinate($value, $minimum, $maximum)
    {
        if (!is_numeric($value) || (float) $value < $minimum || (float) $value > $maximum) {
            throw new InvalidArgumentException('Neteisingos vietovės koordinatės.');
        }
        return (float) $value;
    }
}
