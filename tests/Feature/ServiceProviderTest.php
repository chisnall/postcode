<?php

use Chisnall\Postcode\Facades\Postcode;
use Chisnall\Postcode\PostcodeServiceInterface;
use Chisnall\Postcode\PostcodeServiceProvider;
use Chisnall\Postcode\Services\PostcodeApiService;
use Chisnall\Postcode\Services\PostcodeService;
use Illuminate\Support\Facades\Http;

test('Postcode config is loaded', function () {
    $config = config('postcode');

    expect($config)->toBeArray()
        ->and($config)->toHaveKeys(['api_endpoint', 'regex_force', 'regex_fallback', 'exclude_areas', 'exclude_countries', 'areas'])
        ->and($config)->toHaveCount(6);
});

test('Postcode service is registered in container', function () {
    // Set the endpoint to default
    Config::set('postcode.api_endpoint', 'https://api.postcodes.io/postcodes');

    Http::fake([
        'https://api.postcodes.io/postcodes/sk145lr' => Http::response([
            'status' => 200,
            'result' => [
                'postcode' => 'SK14 5LR',
                'country' => 'England',
                'admin_district' => 'Tameside',
            ],
        ], 200),
    ]);

    $result = Postcode::lookup('SK14 5LR');

    expect(app()->bound('postcode'))->toBeTrue()
        ->and(app('postcode'))->toBeInstanceOf(PostcodeService::class)
        ->and(app('postcode'))->toBeInstanceOf(PostcodeServiceInterface::class)
        ->and(app('postcode'))->toBeInstanceOf(PostcodeApiService::class)
        ->and($result)->toBeInstanceOf(PostcodeService::class)
        ->and($result)->toBeInstanceOf(PostcodeServiceInterface::class)
        ->and($result)->toBeInstanceOf(PostcodeApiService::class);
});

test('Translations are loaded', function () {
    $keys = [
        'postcode::messages.excluded',
        'postcode::messages.not_found',
        'postcode::messages.not_valid',
        'postcode::messages.service_error',
    ];

    foreach ($keys as $key) {
        expect(trans()->has($key))->toBeTrue();
        expect(__($key))->toBeString();
        expect(__($key))->toContain(':attribute');
    }
});

test('Config can be published', function () {
    $publishables = PostcodeServiceProvider::pathsToPublish(
        PostcodeServiceProvider::class,
        'config'
    );

    $configPublishable = array_values($publishables)[0];

    expect($publishables)->not->toBeEmpty()
        ->and($configPublishable)->toContain('/config/postcode.php');
});

test('Translations can be published', function () {
    $publishables = PostcodeServiceProvider::pathsToPublish(
        PostcodeServiceProvider::class,
        'lang'
    );

    $configPublishable = array_values($publishables)[0];

    expect($publishables)->not->toBeEmpty()
        ->and($configPublishable)->toContain('lang/vendor/postcode');
});

test('Validator - postcode is valid', function () {
    $validator = Validator::make(
        ['postcode' => 'SK14 5LR'],
        ['postcode' => 'postcode'],
    );

    $passes = $validator->passes();

    expect($passes)->toBeTrue();
});

test('Validator - postcode is not valid - default error message', function () {
    $validator = Validator::make(
        ['postcode' => 'SK14 5'],
        ['postcode' => 'postcode'],
    );

    $passes = $validator->passes();

    expect($passes)->toBeFalse()
        ->and($validator->errors()->first('postcode'))
        ->toBe('The postcode field is not a valid postcode.');
});

test('Validator - postcode is not valid - general error message', function () {
    $validator = Validator::make(
        ['postcode' => 'SK14 5'],
        ['postcode' => 'postcode'],
        ['postcode.postcode' => 'General postcode error for :attribute.'],
    );

    $passes = $validator->passes();

    expect($passes)->toBeFalse()
        ->and($validator->errors()->first('postcode'))
        ->toBe('General postcode error for postcode.');
});

test('Validator - postcode is not valid - specific error message', function () {
    $validator = Validator::make(
        ['postcode' => 'SK14 5'],
        ['postcode' => 'postcode'],
        ['postcode.postcode.not_valid' => 'Specific postcode error for :attribute.'],
    );

    $passes = $validator->passes();

    expect($passes)->toBeFalse()
        ->and($validator->errors()->first('postcode'))
        ->toBe('Specific postcode error for postcode.');
});
