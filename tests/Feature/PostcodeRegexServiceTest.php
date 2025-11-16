<?php

use Chisnall\Postcode\Services\PostcodeRegexService;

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
    $adminDistrict = 'Unknown';
    $country = 'England';

    $result = (new PostcodeRegexService)->lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeTrue()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(200)
        ->and($result->getResult())->toBeArray()
        ->and($result->getResult()['postcode'])->toBe($postcode)
        ->and($result->getResult()['admin_district'])->toBe($adminDistrict)
        ->and($result->getResult()['country'])->toBe($country);
});

test('Postcode is not valid', function () {
    $postcode = 'SK14 5';

    $result = (new PostcodeRegexService)->lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeTrue()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(422)
        ->and($result->getResult())->toBeNull()
        ->and($result->getError())->toBe('Invalid postcode');
});

test('Postcode is excluded by area', function () {
    $postcode = 'ZE2 9LX';
    $adminDistrict = 'Unknown';
    $country = 'Scotland';

    $result = (new PostcodeRegexService)->lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeTrue()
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
    $adminDistrict = 'Unknown';
    $country = 'Channel Islands';

    $result = (new PostcodeRegexService)->lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeTrue()
        ->and($result->getRegexForced())->toBeFalse()
        ->and($result->getStatus())->toBe(403)
        ->and($result->getResult())->toBeArray()
        ->and($result->getResult()['postcode'])->toBe($postcode)
        ->and($result->getResult()['admin_district'])->toBe($adminDistrict)
        ->and($result->getResult()['country'])->toBe($country)
        ->and($result->getError())->toBe('Postcode is excluded by country');
});

test('Force regex - postcode is valid', function () {
    Config::set('postcode.regex_force', true);

    $postcode = 'SK14 5LR';
    $adminDistrict = 'Unknown';
    $country = 'England';

    $result = (new PostcodeRegexService)->lookup($postcode);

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

    $result = (new PostcodeRegexService)->lookup($postcode);

    expect($result)->toBeInstanceOf(Chisnall\Postcode\Services\PostcodeRegexService::class)
        ->and($result->getApiCall())->toBeFalse()
        ->and($result->getApiError())->toBeNull()
        ->and($result->getRegexUsed())->toBeTrue()
        ->and($result->getRegexForced())->toBeTrue()
        ->and($result->getStatus())->toBe(422)
        ->and($result->getResult())->toBeNull()
        ->and($result->getError())->toBe('Invalid postcode');
});
