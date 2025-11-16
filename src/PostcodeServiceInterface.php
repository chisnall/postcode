<?php

namespace Chisnall\Postcode;

/**
 * Contract for postcode lookup and validation services.
 *
 * Provides a fluent interface for building postcode queries with support
 * for country and area filtering. Query methods return boolean or status
 * values, while builder methods return self for method chaining.
 *
 * @method string getPostcode()
 * @method string getArea()
 * @method string getApiEndpoint()
 * @method bool getApiCall()
 * @method null|string getApiError()
 * @method bool getRegexUsed()
 * @method bool getRegexForced()
 * @method array<int, string> getExcludeAreas()
 * @method array<int, string> getExcludeCountries()
 * @method int getStatus()
 * @method array<string, string> getResult()
 * @method null|string getError()
 */
interface PostcodeServiceInterface
{
    /**
     * Check if a postcode area is allowed for the current query.
     *
     * @param  string  $area  The area to check
     * @return bool True if the area is allowed, false otherwise
     */
    public function checkArea(string $area): bool;

    /**
     * Check if a specific country is allowed for the current query.
     *
     * @param  string  $country  The country name
     * @return bool True if the country is allowed, false otherwise
     */
    public function checkCountry(string $country): bool;

    /**
     * Add postcode areas to the exclude list.
     *
     * @param  string|array<int, string>  $exclude  Single postcode area or array of postcode areas to exclude
     * @return self For method chaining
     */
    public function excludeAreas(string|array $exclude): self;

    /**
     * Add postcode countries to the exclude list.
     *
     * @param  string|array<int, string>  $exclude  Single country or array of countries to exclude
     * @return self For method chaining
     */
    public function excludeCountries(string|array $exclude): self;

    /**
     * Fetch postcode data.
     *
     * @return self For method chaining
     */
    public function fetch(): self;

    /**
     * Remove areas from the exclude list.
     *
     * @param  string|array<int, string>  $include  Single postcode area or array of postcode areas to include
     * @return self For method chaining
     */
    public function includeAreas(string|array $include): self;

    /**
     * Remove countries from the exclude list.
     *
     * @param  string|array<int, string>  $include  Single country or array of countries to include
     * @return self For method chaining
     */
    public function includeCountries(string|array $include): self;

    /**
     * Check if postcode is valid.
     *
     * @param  string  $postcode  The postcode to look-up
     * @return self For method chaining
     */
    public function lookup(string $postcode): self;

    /**
     * Enable or disable regex pattern matching.
     *
     * @param  bool  $regexForced  Whether to use regex validation (default: true)
     * @return self For method chaining
     */
    public function forceRegex(bool $regexForced = true): self;

    /**
     * Return the postcode lookup result as an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
