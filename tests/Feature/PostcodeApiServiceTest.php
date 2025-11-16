<?php

use Chisnall\Postcode\Facades\Postcode;

beforeEach(function () {
    // Set the config to default
    Config::set('postcode.api_endpoint', 'https://api.postcodes.io/postcodes');
    Config::set('postcode.regex_force', false);
    Config::set('postcode.regex_fallback', true);
    Config::set('postcode.exclude_areas', 'ZE');
    Config::set('postcode.exclude_countries', 'Channel Islands');
});

test('Valid postcode', function () {
    $postcode = 'SK14 5LR';
    $adminDistrict = 'Tameside';
    $country = 'England';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getApiCall())->toBeTrue()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeFalse()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(200)
        ->and($result->getResult())->toBeArray()
        ->and($result->getResult()['postcode'])->toBe($postcode)
        ->and($result->getResult()['admin_district'])->toBe($adminDistrict)
        ->and($result->getResult()['country'])->toBe($country);
});

test('Postcode is not valid', function () {
    $postcode = 'SK14 5';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getApiCall())->toBeTrue()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeFalse()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(422)
        ->and($result->getResult())->toBeNull()
        ->and($result->getError())->toBe('Invalid postcode');
});

test('Postcode is excluded by area', function () {
    $postcode = 'ZE2 9LX';
    $adminDistrict = 'Shetland Islands';
    $country = 'Scotland';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getApiCall())->toBeTrue()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeFalse()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(403)
        ->and($result->getResult())->toBeArray()
        ->and($result->getResult()['postcode'])->toBe($postcode)
        ->and($result->getResult()['admin_district'])->toBe($adminDistrict)
        ->and($result->getResult()['country'])->toBe($country)
        ->and($result->getError())->toBe('Postcode is excluded by area');
});

test('Postcode is excluded by country', function () {
    $postcode = 'JE3 9DX';
    $adminDistrict = 'Channel Islands';
    $country = 'Channel Islands';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getApiCall())->toBeTrue()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeFalse()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(403)
        ->and($result->getResult())->toBeArray()
        ->and($result->getResult()['postcode'])->toBe($postcode)
        ->and($result->getResult()['admin_district'])->toBe($adminDistrict)
        ->and($result->getResult()['country'])->toBe($country)
        ->and($result->getError())->toBe('Postcode is excluded by country');
});

test('Postcode is not found', function () {
    $postcode = 'M34 6XX';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getApiCall())->toBeTrue()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeFalse()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(404)
        ->and($result->getResult())->toBeNull()
        ->and($result->getError())->toBe('Postcode not found');
});

test('Service error - regex fallback disabled', function () {
    Config::set('postcode.regex_fallback', false);

    $postcode = 'SK14 5LX';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeApiService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeString()
        ->and($result->getRegexUsed())->toBeFalse()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(503)
        ->and($result->getResult())->toBeNull()
        ->and($result->getError())->toBe('Service is unavailable');
});

test('Service error - regex fallback enabled', function () {
    Config::set('postcode.regex_fallback', true);

    $postcode = 'SK14 5LX';
    $adminDistrict = 'Unknown';
    $country = 'England';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeString()
        ->and($result->getRegexUsed())->toBeTrue()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(200)
        ->and($result->getResult())->toBeArray()
        ->and($result->getResult()['postcode'])->toBe($postcode)
        ->and($result->getResult()['admin_district'])->toBe($adminDistrict)
        ->and($result->getResult()['country'])->toBe($country);
});

test('Force regex - postcode is valid', function () {
    Config::set('postcode.regex_force', true);

    $postcode = 'SK14 5LR';
    $adminDistrict = 'Unknown';
    $country = 'England';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeTrue()
        ->and($result->getRegexForced())->toBeTrue()
        ->and($result->getStatus())->toBe(200)
        ->and($result->getResult())->toBeArray()
        ->and($result->getResult()['postcode'])->toBe($postcode)
        ->and($result->getResult()['admin_district'])->toBe($adminDistrict)
        ->and($result->getResult()['country'])->toBe($country);
});

test('Force regex - postcode is not valid', function () {
    Config::set('postcode.regex_force', true);

    $postcode = 'SK14 5';

    $result = Postcode::lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeTrue()
        ->and($result->getRegexForced())->toBeTrue()
        ->and($result->getStatus())->toBe(422)
        ->and($result->getResult())->toBeNull()
        ->and($result->getError())->toBe('Invalid postcode');
});
