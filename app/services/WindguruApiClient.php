<?php

/**
 * Saugiai pateikiama Windguru API klaida.
 * Techninės cURL ir autentifikavimo detalės į naršyklę neperduodamos.
 */
class WindguruApiException extends RuntimeException
{
    private $httpStatus;
    private $apiErrorCode;

    public function __construct($message, $httpStatus, $apiErrorCode)
    {
        parent::__construct($message);
        $this->httpStatus = (int) $httpStatus;
        $this->apiErrorCode = $apiErrorCode;
    }

    public function getHttpStatus()
    {
        return $this->httpStatus;
    }

    public function getApiErrorCode()
    {
        return $this->apiErrorCode;
    }
}

/**
 * Minimalus oficialios Windguru Developer API klientas.
 *
 * Naudojamas /v1/forecast/point kelias: vietovės Windguru identifikatorius
 * nereikalingas, nes prognozė užklausiama pagal saugomas koordinates.
 */
class WindguruApiClient
{
    const API_BASE_URL = 'https://api.windguru.cz';

    private $apiKey;

    public function __construct($apiKey)
    {
        if (!is_string($apiKey) || trim($apiKey) === '') {
            throw new InvalidArgumentException('Windguru API raktas nenustatytas.');
        }

        $this->apiKey = trim($apiKey);
    }

    /**
     * Grąžina vienos koordinatės testinę prognozę ir pirmą jos duomenų eilutę.
     * API dokumentacijoje nurodoma, kad taško koordinatės apvalinamos iki 0,01°.
     */
    public function getPointForecast($latitude, $longitude)
    {
        $latitude = $this->normalizeCoordinate($latitude, -90, 90);
        $longitude = $this->normalizeCoordinate($longitude, -180, 180);

        $query = array(
            'lat' => number_format($latitude, 2, '.', ''),
            'lon' => number_format($longitude, 2, '.', ''),
            'hours' => 12,
            'vars' => 'WINDSPD,WINDDIR,TMP',
            'tz' => 'Europe/Vilnius',
        );

        $url = self::API_BASE_URL . '/v1/forecast/point?' . http_build_query(
            $query,
            '',
            '&',
            PHP_QUERY_RFC3986
        );

        $response = $this->request($url);
        $data = json_decode($response['body'], true);

        if ($response['status'] < 200 || $response['status'] >= 300) {
            $apiErrorCode = is_array($data) ? $this->getApiErrorCode($data) : null;

            throw new WindguruApiException(
                $this->getSafeErrorMessage($response['status'], $apiErrorCode),
                $response['status'],
                $apiErrorCode
            );
        }

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new WindguruApiException(
                'Windguru API grąžino netinkamą JSON atsakymą.',
                $response['status'],
                null
            );
        }

        if (!isset($data['forecasts']) || !is_array($data['forecasts'])) {
            throw new WindguruApiException(
                'Windguru API atsakyme nerasti prognozės duomenys.',
                $response['status'],
                null
            );
        }

        return array(
            'data' => $data,
            'sample' => $this->extractFirstForecastSample($data),
        );
    }

    private function request($url)
    {
        if (!function_exists('curl_init')) {
            throw new WindguruApiException(
                'Serveryje neįjungtas PHP cURL plėtinys.',
                0,
                null
            );
        }

        $handle = curl_init($url);

        if ($handle === false) {
            throw new WindguruApiException(
                'Nepavyko paruošti užklausos į Windguru API.',
                0,
                null
            );
        }

        curl_setopt_array($handle, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'Authorization: Bearer ' . $this->apiKey,
                'User-Agent: PortalasBuriuotojams/1.0',
            ),
        ));

        $body = curl_exec($handle);
        $curlError = curl_error($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        curl_close($handle);

        if ($body === false) {
            throw new WindguruApiException(
                'Nepavyko prisijungti prie Windguru API. Patikrinkite interneto ryšį ir bandykite vėliau.',
                $status,
                null
            );
        }

        if ($curlError !== '') {
            throw new WindguruApiException(
                'Windguru API užklausa nepavyko. Bandykite dar kartą vėliau.',
                $status,
                null
            );
        }

        return array(
            'status' => $status,
            'body' => $body,
        );
    }

    private function normalizeCoordinate($value, $minimum, $maximum)
    {
        if (!is_numeric($value)) {
            throw new InvalidArgumentException('Neteisingos vietovės koordinatės.');
        }

        $value = round((float) $value, 2);

        if ($value < $minimum || $value > $maximum) {
            throw new InvalidArgumentException('Vietovės koordinatės nepatenka į leistiną intervalą.');
        }

        return $value;
    }

    private function getApiErrorCode($data)
    {
        if (
            isset($data['error']) &&
            is_array($data['error']) &&
            isset($data['error']['code']) &&
            is_string($data['error']['code'])
        ) {
            return $data['error']['code'];
        }

        return null;
    }

    private function getSafeErrorMessage($httpStatus, $apiErrorCode)
    {
        if ($httpStatus === 401) {
            return 'Windguru API raktas nepriimtas. Patikrinkite vietinį konfigūracijos failą.';
        }

        if ($httpStatus === 403) {
            return 'Šiai užklausai nepakanka API plano teisių arba pasiektas vietovių plano limitas.';
        }

        if ($httpStatus === 422 || $apiErrorCode === 'out_of_coverage') {
            return 'Pasirinktai vietovei Windguru modelis šiuo metu neturi prognozės duomenų.';
        }

        if ($httpStatus === 429 || $apiErrorCode === 'rate_limited' || $apiErrorCode === 'quota_exceeded') {
            return 'Viršytas Windguru API užklausų limitas. Palaukite ir bandykite vėliau.';
        }

        if ($httpStatus === 503 || $apiErrorCode === 'test_data_unavailable' || $apiErrorCode === 'overloaded') {
            return 'Windguru API šiuo metu laikinai nepasiekiama. Bandykite vėliau.';
        }

        return 'Windguru API užklausa nepavyko. Bandykite vėliau.';
    }

    private function extractFirstForecastSample($data)
    {
        foreach ($data['forecasts'] as $forecast) {
            if (!is_array($forecast)) {
                continue;
            }

            $time = $this->getForecastValue($forecast, 'time', 0);
            $windSpeed = $this->getForecastValue($forecast, 'WINDSPD', 0);
            $windDirection = $this->getForecastValue($forecast, 'WINDDIR', 0);
            $temperature = $this->getForecastValue($forecast, 'TMP', 0);

            if ($time !== null || $windSpeed !== null || $windDirection !== null || $temperature !== null) {
                return array(
                    'model' => isset($forecast['model_name']) ? $forecast['model_name'] : null,
                    'forecast_time' => $time,
                    'wind_speed' => $windSpeed,
                    'wind_direction' => $windDirection,
                    'temperature' => $temperature,
                    'wind_unit' => isset($data['units']['wind']) ? $data['units']['wind'] : '',
                    'temperature_unit' => isset($data['units']['temp']) ? $data['units']['temp'] : '',
                );
            }
        }

        return null;
    }

    private function getForecastValue($forecast, $key, $index)
    {
        if (!isset($forecast[$key]) || !is_array($forecast[$key]) || !array_key_exists($index, $forecast[$key])) {
            return null;
        }

        return $forecast[$key][$index];
    }
}
