<?php

namespace Chisnall\Postcode\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method self excludeAreas(string|array<int, string> $exclude)
 * @method self excludeCountries(string|array<int, string> $exclude)
 * @method self fetch()
 * @method self includeAreas(string|array<int, string> $exclude)
 * @method self includeCountries(string|array<int, string> $exclude)
 * @method self lookup(string $postcode)
 * @method self forceRegex(?bool $regexForced = true)
 * @method bool checkCountry(string $country)
 * @method bool checkArea(string $area)
 * @method array<string, mixed> toArray()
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
 *
 * @see \Chisnall\Postcode\PostcodeService
 */
class Postcode extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * Note: This facade creates a new instance on every method call
     * rather than using Laravel's default singleton behaviour.
     *
     * @return string
     */
    protected static function getFacadeAccessor(): string
    {
        return 'postcode';
    }

    /**
     * Handle dynamic static method calls to the facade.
     *
     * This method bypasses Laravel's default facade singleton caching by creating a fresh
     * instance from the service container on every call. This ensures that each facade
     * method call receives a new instance rather than reusing a cached one.
     *
     * @param  string  $method  The name of the method being called statically
     * @param  array<int, mixed>  $args  The arguments passed to the method
     * @return mixed The result of the method call on the fresh instance
     */
    public static function __callStatic($method, $args)
    {
        $instance = app()->make(static::getFacadeAccessor());

        return $instance->$method(...$args);
    }
}
