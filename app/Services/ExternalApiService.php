<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Resilient external API integration for Geocoding (OpenStreetMap Nominatim)
 * and Weather conditions (Open-Meteo / optional OpenWeatherMap).
 *
 * Note: Weather data provides situational awareness only and is not used as AI delay prediction.
 */
class ExternalApiService
{
    /**
     * Geocode a place/port query using OpenStreetMap Nominatim.
     *
     * @return array{ok: bool, source: string, data: array|null, error: string|null}
     */
    public function geocode(string $query): array
    {
        $timeout = (int) config('cargotrace.external_api_timeout_seconds', 5);
        $baseUrl = rtrim((string) config('services.nominatim.base_url'), '/');
        $userAgent = (string) config('services.nominatim.user_agent');

        try {
            $response = Http::connectTimeout(2)
                ->timeout($timeout)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders(['User-Agent' => $userAgent])
                ->get("{$baseUrl}/search", [
                    'q' => $query,
                    'format' => 'json',
                    'limit' => 5,
                ]);

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'source' => 'nominatim',
                    'data' => null,
                    'error' => "Geocoding service returned HTTP {$response->status()}.",
                ];
            }

            $results = $response->json();
            if (! is_array($results) || empty($results)) {
                return [
                    'ok' => false,
                    'source' => 'nominatim',
                    'data' => null,
                    'error' => 'No geocoding coordinates found for the given query.',
                ];
            }

            $mapped = array_map(static fn (array $item): array => [
                'display_name' => $item['display_name'] ?? $query,
                'latitude' => isset($item['lat']) ? (float) $item['lat'] : null,
                'longitude' => isset($item['lon']) ? (float) $item['lon'] : null,
            ], $results);

            return [
                'ok' => true,
                'source' => 'nominatim',
                'data' => $mapped,
                'error' => null,
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'source' => 'nominatim',
                'data' => null,
                'error' => 'Geocoding request timed out or network unavailable.',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'source' => 'nominatim',
                'data' => null,
                'error' => 'Unable to process geocoding response.',
            ];
        }
    }

    /**
     * Fetch current weather conditions for coordinates using OpenWeatherMap (if key set) or Open-Meteo.
     *
     * @return array{ok: bool, source: string, data: array|null, error: string|null}
     */
    public function getWeather(float $latitude, float $longitude): array
    {
        $openWeatherKey = config('services.openweather.api_key');

        if (! empty($openWeatherKey)) {
            return $this->fetchOpenWeather($latitude, $longitude, (string) $openWeatherKey);
        }

        return $this->fetchOpenMeteo($latitude, $longitude);
    }

    private function fetchOpenMeteo(float $latitude, float $longitude): array
    {
        $timeout = (int) config('cargotrace.external_api_timeout_seconds', 5);
        $baseUrl = (string) config('services.open_meteo.base_url');

        try {
            $response = Http::connectTimeout(2)
                ->timeout($timeout)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->get($baseUrl, [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'current' => 'temperature_2m,wind_speed_10m,weather_code',
            ]);

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'source' => 'open-meteo',
                    'data' => null,
                    'error' => "Weather service returned HTTP {$response->status()}.",
                ];
            }

            $current = $response->json('current');
            if (! is_array($current)) {
                return [
                    'ok' => false,
                    'source' => 'open-meteo',
                    'data' => null,
                    'error' => 'Weather service returned an empty payload.',
                ];
            }

            $code = (int) ($current['weather_code'] ?? -1);

            return [
                'ok' => true,
                'source' => 'open-meteo',
                'data' => [
                    'temperature_c' => $current['temperature_2m'] ?? null,
                    'wind_speed_kmh' => $current['wind_speed_10m'] ?? null,
                    'weather_code' => $code,
                    'condition' => $this->describeWmoCode($code),
                    'observed_at' => $current['time'] ?? now()->toIso8601String(),
                    'disclaimer' => 'Informational current weather only; does not represent AI delay prediction.',
                ],
                'error' => null,
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'source' => 'open-meteo',
                'data' => null,
                'error' => 'Weather request timed out or network unavailable.',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'source' => 'open-meteo',
                'data' => null,
                'error' => 'Unable to process weather response.',
            ];
        }
    }

    private function fetchOpenWeather(float $latitude, float $longitude, string $apiKey): array
    {
        $timeout = (int) config('cargotrace.external_api_timeout_seconds', 5);
        $baseUrl = (string) config('services.openweather.base_url');

        try {
            $response = Http::connectTimeout(2)
                ->timeout($timeout)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->get($baseUrl, [
                'lat' => $latitude,
                'lon' => $longitude,
                'appid' => $apiKey,
                'units' => 'metric',
            ]);

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'source' => 'openweathermap',
                    'data' => null,
                    'error' => "OpenWeather returned HTTP {$response->status()}.",
                ];
            }

            $json = $response->json();
            if (! is_array($json) || ! isset($json['main'])) {
                return [
                    'ok' => false,
                    'source' => 'openweathermap',
                    'data' => null,
                    'error' => 'OpenWeather returned empty weather data.',
                ];
            }

            return [
                'ok' => true,
                'source' => 'openweathermap',
                'data' => [
                    'temperature_c' => $json['main']['temp'] ?? null,
                    'wind_speed_kmh' => isset($json['wind']['speed']) ? round($json['wind']['speed'] * 3.6, 1) : null,
                    'condition' => $json['weather'][0]['description'] ?? 'Unknown',
                    'observed_at' => now()->toIso8601String(),
                    'disclaimer' => 'Informational current weather only; does not represent AI delay prediction.',
                ],
                'error' => null,
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'source' => 'openweathermap',
                'data' => null,
                'error' => 'OpenWeather request timed out or network unavailable.',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'source' => 'openweathermap',
                'data' => null,
                'error' => 'Unable to process OpenWeather response.',
            ];
        }
    }

    private function describeWmoCode(int $code): string
    {
        return match (true) {
            $code === 0 => 'Clear sky',
            in_array($code, [1, 2, 3], true) => 'Partly cloudy / Overcast',
            in_array($code, [45, 48], true) => 'Fog',
            in_array($code, [51, 53, 55, 61, 63, 65], true) => 'Rain',
            in_array($code, [80, 81, 82], true) => 'Rain showers',
            in_array($code, [95, 96, 99], true) => 'Thunderstorm',
            default => 'Variable conditions',
        };
    }
}
