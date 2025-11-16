<?php

namespace Chisnall\Postcode\Services;

use Chisnall\Postcode\PostcodeServiceInterface;

abstract class PostcodeService implements PostcodeServiceInterface
{
    /**
     * The postcode to look-up.
     *
     * @var string
     */
    protected string $postcode;

    /**
     * The area extracted from the postcode.
     *
     * @var string|null
     */
    protected ?string $area;

    /**
     * The API endpoint URL for postcode validation.
     *
     * @var string
     */
    protected string $apiEndpoint;

    /**
     * Whether an API call has been made.
     *
     * @var bool
     */
    protected bool $apiCall = false;

    /**
     * Error message from the last API call, if any.
     *
     * @var string|null
     */
    protected ?string $apiError = null;

    /**
     * Whether regex pattern matching was used for look-up.
     *
     * @var bool
     */
    protected bool $regexUsed = false;

    /**
     * Whether regex pattern matching is forced for look-up.
     *
     * @var bool
     */
    protected bool $regexForced;

    /**
     * List of areas to exclude from results.
     *
     * @var array<int, string>
     */
    protected array $excludeAreas = [];

    /**
     * List of countries to exclude from results.
     *
     * @var array<int, string>
     */
    protected array $excludeCountries = [];

    /**
     * HTTP status code from the look-up.
     *
     * @var int
     */
    protected int $status;

    /**
     * The result data from the look-up.
     *
     * @var array<string, mixed>|null
     */
    protected ?array $result = null;

    /**
     * Error message from the look-up, if any.
     *
     * @var string|null
     */
    protected ?string $error = null;

    public function __construct()
    {
        // Set defaults from config
        $this->apiEndpoint = trim(config('postcode.api_endpoint'), '/');
        $this->regexForced = config('postcode.regex_force');

        // Get excluded areas and countries from config and convert to arrays
        $excludeAreasConfig = config('postcode.exclude_areas');
        $excludeCountriesConfig = config('postcode.exclude_countries');
        $excludeAreas = $excludeAreasConfig ? explode(',', $excludeAreasConfig) : [];
        $excludeCountries = $excludeCountriesConfig ? explode(',', $excludeCountriesConfig) : [];

        // Set excluded areas and countries
        $this->excludeAreas($excludeAreas);
        $this->excludeCountries($excludeCountries);
    }

    /**
     * Magic method for method overloading - creates dynamic getter methods
     *
     * @param  string  $method
     * @param  array<int, mixed>  $arguments
     * @return mixed
     *
     * @throws \Exception
     */
    public function __call($method, $arguments)
    {
        // Check if the method starts with 'get'
        if (str_starts_with($method, 'get')) {
            // Extract the property name from the method name
            // e.g., 'getCode' becomes 'code'
            $property = lcfirst(substr($method, 3));

            // Check if the property exists
            if (property_exists($this, $property)) {
                return $this->$property;
            }

            throw new \Exception("Property '$property' does not exist");
        }

        throw new \Exception("Method '$method' does not exist");
    }

    public function checkArea(string $area): bool
    {
        // Check if area is excluded
        if (in_array($area, $this->excludeAreas)) {
            // Set properties and return
            $this->status = 403;
            $this->error = 'Postcode is excluded by area';

            return false;
        }

        return true;
    }

    public function checkCountry(string $country): bool
    {
        // Check if country is excluded
        if (in_array(strtolower($country), $this->excludeCountries)) {
            // Set properties and return
            $this->status = 403;
            $this->error = 'Postcode is excluded by country';

            return false;
        }

        return true;
    }

    public function excludeAreas(string|array $exclude): self
    {
        // Convert to array if string is provided
        if (is_string($exclude)) {
            $exclude = [$exclude];
        }

        // Process excludes
        foreach ($exclude as $item) {
            // Convert to lowercase and trim whitespace
            $item = strtolower(trim($item));

            // Check if area is already excluded
            if (! in_array($item, $this->excludeAreas)) {
                // Add area to exclude list
                $this->excludeAreas[] = $item;
            }
        }

        // Sort excludes alphabetically
        sort($this->excludeAreas);

        return $this;
    }

    public function excludeCountries(string|array $exclude): self
    {
        // Convert to array if string is provided
        if (is_string($exclude)) {
            $exclude = [$exclude];
        }

        // Process excludes
        foreach ($exclude as $item) {
            // Convert to lowercase and trim whitespace
            $item = strtolower(trim($item));

            // Check if country is already excluded
            if (! in_array($item, $this->excludeCountries)) {
                // Add country to exclude list
                $this->excludeCountries[] = $item;
            }
        }

        // Sort excludes alphabetically
        sort($this->excludeCountries);

        return $this;
    }

    public function includeAreas(string|array $include): self
    {
        // Convert to array if string is provided
        if (is_string($include)) {
            $include = [$include];
        }

        // Process includes
        foreach ($include as $item) {
            // Check if area is in the excluded list
            if (($key = array_search(strtolower($item), $this->excludeAreas)) !== false) {
                // Remove area
                unset($this->excludeAreas[$key]);
            }
        }

        // Sort excludes alphabetically
        sort($this->excludeAreas);

        return $this;
    }

    public function includeCountries(string|array $include): self
    {
        // Convert to array if string is provided
        if (is_string($include)) {
            $include = [$include];
        }

        // Process includes
        foreach ($include as $item) {
            // Check if country is in the excluded list
            if (($key = array_search(strtolower($item), $this->excludeCountries)) !== false) {
                // Remove country
                unset($this->excludeCountries[$key]);
            }
        }

        // Sort excludes alphabetically
        sort($this->excludeCountries);

        return $this;
    }

    public function lookup(string $postcode): PostcodeServiceInterface
    {
        // Convert to lowercase and remove spaces
        $this->postcode = strtolower(str_replace(' ', '', $postcode));

        // Extract area from postcode
        $this->area = preg_match('/^[a-z]+/i', $this->postcode, $matches)
            ? strtolower($matches[0])
            : null;

        // Run fetch in the child class and return
        return $this->fetch();
    }

    public function forceRegex(bool $regexForced = true): self
    {
        // Set regex
        $this->regexForced = $regexForced;

        return $this;
    }

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
