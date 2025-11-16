<?php

namespace Chisnall\Postcode\Services;

use Chisnall\Postcode\PostcodeServiceInterface;
use Illuminate\Support\Facades\Http;
use Throwable;

class PostcodeApiService extends PostcodeService
{
    public function fetch(?string $apiError = null): PostcodeServiceInterface
    {
        // Check for force regex or use regex
        if ($this->regexForced || $this->regexUsed) {
            // Use regex service
            $service = new PostcodeRegexService;
            $service->excludeAreas = $this->excludeAreas;
            $service->excludeCountries = $this->excludeCountries;

            // Save API error
            $service->apiError = $apiError;

            // Save regex forced
            $service->regexForced = $this->regexForced;

            // Lookup postcode
            $service->lookup($this->postcode);

            return $service;
        }

        // Try API call
        try {
            // Do request
            $request = Http::get($this->apiEndpoint.'/'.$this->postcode);

            // Get JSON
            $result = $request->json();

            // Set properties
            $this->apiCall = true;
            $this->status = $result['status'];

            // Check for error
            if (array_key_exists('error', $result)) {
                // Check for invalid postcode
                if (str_contains(strtolower($result['error']), 'invalid')) {
                    $this->status = 422;
                }

                // Set error
                $this->error = $result['error'];

                return $this;
            }

            // Check for result
            if (array_key_exists('result', $result)) {
                // Set result
                $this->result = [
                    'postcode' => $result['result']['postcode'],
                    'admin_district' => $result['result']['admin_district'],
                    'country' => $result['result']['country'],
                ];

                // Get country
                $country = $result['result']['country'];

                // Check if country is allowed
                if (! $this->checkCountry($country)) {
                    return $this;
                }

                // Check if area is allowed
                $this->checkArea($this->area);
            }
        } catch (Throwable $exception) {
            // Check for stray request exception when running tests
            if (get_class($exception) == 'Illuminate\Http\Client\StrayRequestException') {
                throw $exception; // @codeCoverageIgnore
            }

            // Check if fallback is enabled
            if (config('postcode.regex_fallback')) {
                // Force regex
                $this->regexUsed = true;

                // Fallback to regex service, passing error message
                return $this->fetch($exception->getMessage());
            } else {
                // Update properties
                $this->apiError = $exception->getMessage();
                $this->status = 503;
                $this->error = 'Service is unavailable';
            }
        }

        return $this;
    }
}
