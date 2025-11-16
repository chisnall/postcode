<?php

use Chisnall\Postcode\Facades\Postcode;

test('Facade method chaining', function () {
    Config::set('postcode.exclude_areas', 'M,SK');
    Config::set('postcode.exclude_countries', 'England,Wales');

    $postcode = 'SK14 5LR';
    $adminDistrict = 'Unknown';
    $country = 'England';

    $expectPostcode = strtolower(str_replace(' ', '', $postcode));

    $expectArea = preg_match('/^[a-z]+/i', $postcode, $matches)
        ? strtolower($matches[0])
        : null;

    $expectApiEndpoint = trim(config('postcode.api_endpoint'), '/');

    $expectExcludeAreas = ['m', 'ol'];

    $expectExcludeCountries = ['channel islands', 'wales'];

    $result = Postcode::excludeAreas('ol')
        ->excludeCountries('Channel Islands')
        ->includeAreas('sk')
        ->includeCountries('england')
        ->forceRegex()
        ->lookup($postcode)
        ->toArray();

    expect($result)->toBeArray()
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
        ])
        ->and($result['result'])->toHaveKeys([
            'postcode',
            'admin_district',
            'country',
        ])
        ->and($result['postcode'])->toBe($expectPostcode)
        ->and($result['area'])->toBe($expectArea)
        ->and($result['apiEndpoint'])->toBe($expectApiEndpoint)
        ->and($result['apiCall'])->toBeFalse()
        ->and($result['apiError'])->toBeNull()
        ->and($result['regexUsed'])->toBeTrue()
        ->and($result['regexForced'])->toBeTrue()
        ->and($result['excludeAreas'])->toBeArray()
        ->and($result['excludeAreas'])->toBe($expectExcludeAreas)
        ->and($result['excludeCountries'])->toBeArray()
        ->and($result['excludeCountries'])->toBe($expectExcludeCountries)
        ->and($result['status'])->toBe(200)
        ->and($result['result'])->toBeArray()
        ->and($result['result']['postcode'])->toBe($postcode)
        ->and($result['result']['admin_district'])->toBe($adminDistrict)
        ->and($result['result']['country'])->toBe($country)
        ->and($result['error'])->toBeNull();
});

test('Facade is not a singleton', function () {
    Config::set('postcode.exclude_areas');
    Config::set('postcode.exclude_countries');

    $postcode1 = 'sk145lr';
    $postcode2 = 'm346xx';
    $expectedArea1 = 'sk';
    $expectedArea2 = 'm';
    $excludeAreas1 = ['ol'];
    $excludeCountries1 = ['channel islands'];

    $result1 = Postcode::excludeAreas($excludeAreas1)
        ->excludeCountries($excludeCountries1)
        ->lookup($postcode1);

    $result2 = Postcode::lookup($postcode2);

    expect($result1)->not->toBe($result2)
        ->and($result1->getPostcode())->toBe($postcode1)
        ->and($result1->getArea())->toBe($expectedArea1)
        ->and($result1->getExcludeAreas())->toBe($excludeAreas1)
        ->and($result1->getExcludeCountries())->toBe($excludeCountries1)
        ->and($result2->getPostcode())->toBe($postcode2)
        ->and($result2->getArea())->toBe($expectedArea2)
        ->and($result2->getExcludeAreas())->toBe([])
        ->and($result2->getExcludeCountries())->toBe([]);
});
