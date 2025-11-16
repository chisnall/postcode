<?php

namespace Chisnall\Postcode\Services;

use Chisnall\Postcode\PostcodeServiceInterface;

class PostcodeRegexService extends PostcodeService
{
    public function fetch(): PostcodeServiceInterface
    {
        // Set regex property
        $this->regexUsed = true;

        // Regex patterns discussed here:
        // https://stackoverflow.com/questions/164979/regex-for-matching-uk-postcodes/164994
        // See: 1. Fixing the UK Government's Regex
        if (preg_match('/^[A-Z]{1,2}\d[A-Z\d]? ?\d[A-Z]{2}$/i', $this->postcode)) {
            // Format postcode
            $formattedPostcode = strtoupper($this->postcode);
            $formattedPostcode = substr($formattedPostcode, 0, -3).' '.substr($formattedPostcode, -3);

            // Get country from config
            $country = config('postcode.areas')[strtoupper($this->area)] ?? 'Unknown';

            // Set status
            $this->status = 200;

            // Set result
            $this->result = [
                'postcode' => $formattedPostcode,
                'admin_district' => 'Unknown',
                'country' => $country,
            ];

            // Check if country is allowed
            if (! $this->checkCountry($country)) {
                return $this;
            }

            // Check if area is allowed
            $this->checkArea($this->area);
        } else {
            // Set status and error
            $this->status = 422;
            $this->error = 'Invalid postcode';
        }

        return $this;
    }
}
