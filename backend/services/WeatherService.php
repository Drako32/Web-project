<?php

require_once __DIR__ . '/ApiException.php';

class WeatherService
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function getCurrentWeather(string $city): array
    {
        $city = trim($city);
        if ($city === '' || strlen($city) > 120) {
            throw new ApiException('A city query between 1 and 120 characters is required.', 400);
        }

        $apiKey = trim((string)($this->config['weather_api_key'] ?? ''));
        if ($apiKey === '') {
            throw new ApiException('Weather service is not configured. Add the API key to backend/config/config.php.', 503);
        }
        if (!function_exists('curl_init')) {
            throw new ApiException('The PHP cURL extension is required for the weather service.', 503);
        }

        $url = 'https://api.weatherapi.com/v1/current.json?' . http_build_query([
            'key' => $apiKey,
            'q' => $city,
            'aqi' => 'no'
        ]);

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => ['Accept: application/json']
        ]);

        $body = curl_exec($curl);
        $curlError = curl_error($curl);
        $curlNumber = curl_errno($curl);
        $httpStatus = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($body === false) {
            error_log('Weather API request failed: ' . $curlError);
            if ($curlNumber === CURLE_OPERATION_TIMEDOUT) {
                throw new ApiException('Weather provider request timed out.', 504);
            }
            throw new ApiException('Weather provider is temporarily unavailable.', 502);
        }

        $result = json_decode($body, true);
        if ($httpStatus === 400 || $httpStatus === 404) {
            throw new ApiException('The requested city could not be found by the weather provider.', 404);
        }
        if ($httpStatus === 401 || $httpStatus === 403) {
            error_log('Weather API rejected the configured API key.');
            throw new ApiException('Weather provider authentication failed. Check the configured API key.', 502);
        }
        if ($httpStatus < 200 || $httpStatus >= 300 || !is_array($result)) {
            error_log('Unexpected Weather API response. HTTP status: ' . $httpStatus);
            throw new ApiException('Weather provider returned an unexpected response.', 502);
        }

        return [
            'location' => $result['location']['name'] ?? $city,
            'country' => $result['location']['country'] ?? null,
            'local_time' => $result['location']['localtime'] ?? null,
            'temperature_c' => $result['current']['temp_c'] ?? null,
            'feels_like_c' => $result['current']['feelslike_c'] ?? null,
            'condition' => $result['current']['condition']['text'] ?? null,
            'humidity' => $result['current']['humidity'] ?? null,
            'wind_kph' => $result['current']['wind_kph'] ?? null,
            'last_updated' => $result['current']['last_updated'] ?? null
        ];
    }
}
