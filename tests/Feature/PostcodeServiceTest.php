<?php

use Chisnall\Postcode\Facades\Postcode;

beforeEach(function () {
    // Set the config to default
    Config::set('postcode.api_endpoint', 'https://api.postcodes.io/postcodes');
    Config::set('postcode.regex_force', false);
    Config::set('postcode.regex_fallback', true);
    Config::set('postcode.exclude_areas', 'ZE');
    Config::set('postcode.exclude_countries', 'Channel Islands');

    $this->postcode = 'SK14 5LR';
    $this->area = 'SK';
    $this->adminDistrict = 'Tameside';
    $this->country = 'England';
});

test('Constructor', function () {
    $excludeAreasConfig = strtolower(config('postcode.exclude_areas'));
    $excludeCountriesConfig = strtolower(config('postcode.exclude_countries'));
    $excludeAreas = $excludeAreasConfig ? explode(',', $excludeAreasConfig) : [];
    $excludeCountries = $excludeCountriesConfig ? explode(',', $excludeCountriesConfig) : [];

    $result = Postcode::lookup($this->postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getApiEndpoint())->toBe(config('postcode.api_endpoint'))
        ->and($result->getRegexForced())->toBe(config('postcode.regex_force'))
        ->and($result->getExcludeAreas())->toBe($excludeAreas)
        ->and($result->getExcludeCountries())->toBe($excludeCountries);
});

test('Call method - method exists', function () {
    $result = Postcode::lookup($this->postcode);

    $expectPostcode = strtolower(str_replace(' ', '', $this->postcode));

    expect($result->getPostcode())->toBe($expectPostcode);
});

test('Call method - property does not exist', function () {
    try {
        $result = Postcode::lookup($this->postcode)->getMissing();
    } catch (Exception $exception) {

        expect($exception->getMessage())->toBe("Property 'missing' does not exist");
    }
});

test('Call method - method does not exist', function () {
    try {
        $result = Postcode::lookup($this->postcode)->missing();
    } catch (Exception $exception) {

        expect($exception->getMessage())->toBe("Method 'missing' does not exist");
    }
});

test('checkArea() - area excluded', function () {
    $result = Postcode::excludeAreas('sk')->lookup($this->postcode);

    expect($result->getStatus())->toBe(403)
        ->and($result->getError())->toBe('Postcode is excluded by area');
});

test('checkArea() - area not excluded', function () {
    $result = Postcode::lookup($this->postcode);

    expect($result->getStatus())->toBe(200);
});

test('checkCountry() - country excluded', function () {
    $result = Postcode::excludeCountries('england')->lookup($this->postcode);

    expect($result->getStatus())->toBe(403)
        ->and($result->getError())->toBe('Postcode is excluded by country');
});

test('checkCountry() - country not excluded', function () {
    $result = Postcode::lookup($this->postcode);

    expect($result->getStatus())->toBe(200);
});

test('excludeAreas() - string', function () {
    $result = Postcode::excludeAreas($this->area)->lookup($this->postcode);

    expect($result->getStatus())->toBe(403)
        ->and($result->getExcludeAreas())->toContain(strtolower($this->area));
});

test('excludeAreas() - array', function () {
    $result = Postcode::excludeAreas([$this->area])->lookup($this->postcode);

    expect($result->getStatus())->toBe(403)
        ->and($result->getExcludeAreas())->toContain(strtolower($this->area));
});

test('excludeAreas() - already excluded', function () {
    $this->postcode = 'ZE2 9LX';

    $result = Postcode::lookup($this->postcode);

    expect($result->getStatus())->toBe(403);
});

test('excludeCountries() - string', function () {
    $result = Postcode::excludeCountries($this->country)->lookup($this->postcode);

    expect($result->getStatus())->toBe(403)
        ->and($result->getExcludeCountries())->toContain(strtolower($this->country));
});

test('excludeCountries() - array', function () {
    $result = Postcode::excludeCountries([$this->country])->lookup($this->postcode);

    expect($result->getStatus())->toBe(403)
        ->and($result->getExcludeCountries())->toContain(strtolower($this->country));
});

test('excludeCountries() - already excluded', function () {
    $this->postcode = 'JE3 9DX';

    $result = Postcode::lookup($this->postcode);

    expect($result->getStatus())->toBe(403);
});

test('includeAreas() - string', function () {
    Config::set('postcode.exclude_areas', $this->area);

    $result = Postcode::includeAreas($this->area)->lookup($this->postcode);

    expect($result->getStatus())->toBe(200)
        ->and($result->getExcludeAreas())->not->toContain(strtolower($this->area));
});

test('includeAreas() - array', function () {
    Config::set('postcode.exclude_areas', $this->area);

    $result = Postcode::includeAreas([$this->area])->lookup($this->postcode);

    expect($result->getStatus())->toBe(200)
        ->and($result->getExcludeAreas())->not->toContain(strtolower($this->area));
});

test('includeAreas() - already not excluded', function () {
    $result = Postcode::includeAreas($this->area)->lookup($this->postcode);

    expect($result->getStatus())->toBe(200)
        ->and($result->getExcludeAreas())->not->toContain(strtolower($this->area));
});

test('includeCountries() - string', function () {
    Config::set('postcode.exclude_countries', $this->country);

    $result = Postcode::includeCountries($this->country)->lookup($this->postcode);

    expect($result->getStatus())->toBe(200)
        ->and($result->getExcludeAreas())->not->toContain(strtolower($this->country));
});

test('includeCountries() - array', function () {
    Config::set('postcode.exclude_countries', $this->country);

    $result = Postcode::includeCountries([$this->country])->lookup($this->postcode);

    expect($result->getStatus())->toBe(200)
        ->and($result->getExcludeAreas())->not->toContain(strtolower($this->country));
});

test('includeCountries() - already not excluded', function () {
    $result = Postcode::includeCountries($this->country)->lookup($this->postcode);

    expect($result->getStatus())->toBe(200)
        ->and($result->getExcludeAreas())->not->toContain(strtolower($this->country));
});

test('lookup()', function () {
    $result = Postcode::lookup($this->postcode);

    $expectPostcode = strtolower(str_replace(' ', '', $this->postcode));

    $expectArea = preg_match('/^[a-z]+/i', $this->postcode, $matches)
        ? strtolower($matches[0])
        : null;

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getPostcode())->toBe($expectPostcode)
        ->and($result->getArea())->toBe($expectArea);
});

test('lookup() - unable to extract area', function () {
    $this->postcode = '14 5LR';

    $result = Postcode::lookup($this->postcode);

    $expectPostcode = strtolower(str_replace(' ', '', $this->postcode));
    $expectArea = null;

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getPostcode())->toBe($expectPostcode)
        ->and($result->getArea())->toBe($expectArea);
});

test('forceRegex()', function () {
    $result = Postcode::forceRegex()->lookup($this->postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getRegexUsed())->toBe(true)
        ->and($result->getRegexForced())->toBe(true);
});

test('status()', function () {
    $result = Postcode::lookup($this->postcode);

    expect($result->getStatus())->toBe(200);
});

test('toArray()', function () {
    $result = Postcode::lookup($this->postcode)->toArray();

    expect($result)->toBeArray()
        ->and($result['result']['postcode'])->toBe($this->postcode)
        ->and($result['result']['admin_district'])->toBe($this->adminDistrict)
        ->and($result['result']['country'])->toBe($this->country)
        ->and($result)->toHaveKeys([
            'postcode',
            'area',
            'apiEndpoint',
            'apiCall',
            'apiError',
            'regexUsed',
            'regexForced',
            'excludeAreas',
            'excludeCountries',
            'status',
            'result',
            'error',
        ]);
});
