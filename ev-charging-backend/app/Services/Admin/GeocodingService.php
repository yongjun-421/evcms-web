<?php

namespace App\Services\Admin;

use App\Exceptions\GeocodingException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service for geocoding addresses using Google Maps Geocoding API
 */
class GeocodingService
{
    /**
     * Google Maps API Key
     *
     * @var string
     */
    protected string $apiKey;

    /**
     * Google Maps Geocoding API endpoint
     *
     * @var string
     */
    protected string $apiEndpoint = 'https://maps.googleapis.com/maps/api/geocode/json';

    /**
     * Initialize GeocodingService with API key from config
     */
    public function __construct()
    {
        $this->apiKey = config('services.google_maps.api_key');
        
        if (empty($this->apiKey)) {
            Log::warning('Google Maps API key is not configured');
        }
    }

    /**
     * Geocode an address to get latitude and longitude coordinates
     *
     * @param string $address The address to geocode
     * @return array Array with 'latitude' and 'longitude' keys
     * @throws GeocodingException If geocoding fails
     */
    public function geocodeAddress(string $address): array
    {
        // Validate API key is configured
        if (empty($this->apiKey)) {
            throw new GeocodingException('Google Maps API key is not configured');
        }

        // Validate address is not empty
        if (empty(trim($address))) {
            throw new GeocodingException('Address cannot be empty');
        }

        try {
            // Make request to Google Maps Geocoding API
            $response = Http::get($this->apiEndpoint, [
                'address' => $address,
                'key' => $this->apiKey,
            ]);

            // Check if request was successful
            if (!$response->successful()) {
                Log::error('Geocoding API request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new GeocodingException('Geocoding API request failed');
            }

            $data = $response->json();

            // Check API response status
            if ($data['status'] !== 'OK') {
                $errorMessage = $this->getErrorMessage($data['status']);
                Log::warning('Geocoding failed', [
                    'status' => $data['status'],
                    'address' => $address,
                ]);
                throw new GeocodingException($errorMessage);
            }

            // Check if results exist
            if (empty($data['results'])) {
                throw new GeocodingException('No results found for the provided address');
            }

            // Extract coordinates from first result
            $location = $data['results'][0]['geometry']['location'];
            
            return [
                'latitude' => $location['lat'],
                'longitude' => $location['lng'],
            ];

        } catch (GeocodingException $e) {
            // Re-throw geocoding exceptions
            throw $e;
        } catch (\Exception $e) {
            // Log and wrap other exceptions
            Log::error('Unexpected error during geocoding', [
                'error' => $e->getMessage(),
                'address' => $address,
            ]);
            throw new GeocodingException('An unexpected error occurred during geocoding: ' . $e->getMessage());
        }
    }

    /**
     * Get human-readable error message for Google Maps API status codes
     *
     * @param string $status API status code
     * @return string Human-readable error message
     */
    protected function getErrorMessage(string $status): string
    {
        return match ($status) {
            'ZERO_RESULTS' => 'No results found for the provided address. Please check the address and try again.',
            'OVER_QUERY_LIMIT' => 'Geocoding service is temporarily unavailable due to quota limits. Please try again later.',
            'REQUEST_DENIED' => 'Geocoding request was denied. Please check API key configuration.',
            'INVALID_REQUEST' => 'Invalid geocoding request. Please check the address format.',
            'UNKNOWN_ERROR' => 'An unknown error occurred with the geocoding service. Please try again.',
            default => 'Failed to geocode address. Status: ' . $status,
        };
    }
}
