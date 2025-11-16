<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class);

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function getProperty(object $object, string $property): mixed
{
    $reflection = new ReflectionClass($object);
    $property = $reflection->getProperty($property);

    return $property->getValue($object);
}

/*
|--------------------------------------------------------------------------
| Setup and tear-down
|--------------------------------------------------------------------------
| https://pestphp.com/docs/hooks
*/

pest()->beforeAll(function () {
    // Delete Squiz logs
    $squizLogPath = __DIR__.'/../storage/squiz';

    // Get log files
    $files = glob($squizLogPath.'/*');

    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
});

pest()->beforeEach(function () {
    // Set config to default so that .env settings have no effect
    Config::set('postcode.api_endpoint', 'https://api.postcodes.io/postcodes/');
    Config::set('postcode.regex_force', false);
    Config::set('postcode.regex_fallback', true);
    Config::set('postcode.exclude_areas');
    Config::set('postcode.exclude_countries');

    // Save the system storage path
    $this->systemStoragePath = storage_path();

    // Set temporary storage path
    $this->tempStoragePath = '/run/pestStorage';

    // Create directory for temporary storage path
    if (! file_exists($this->tempStoragePath)) {
        mkdir($this->tempStoragePath);
    }

    // Set temporary storage path
    app()->useStoragePath($this->tempStoragePath);

    // HTTP fakes
    Http::preventStrayRequests();

    // Postcode is valid
    Http::fake([
        'https://api.postcodes.io/postcodes/sk145lr' => Http::response([
            'status' => 200,
            'result' => [
                'postcode' => 'SK14 5LR',
                'admin_district' => 'Tameside',
                'country' => 'England',
            ],
        ]),
    ]);

    // Postcode is valid
    Http::fake([
        'https://api.postcodes.io/postcodes/je39dx' => Http::response([
            'status' => 200,
            'result' => [
                'postcode' => 'JE3 9DX',
                'admin_district' => 'Channel Islands',
                'country' => 'Channel Islands',
            ],
        ]),
    ]);

    // Postcode is valid
    Http::fake([
        'https://api.postcodes.io/postcodes/ze29lx' => Http::response([
            'status' => 200,
            'result' => [
                'postcode' => 'ZE2 9LX',
                'admin_district' => 'Shetland Islands',
                'country' => 'Scotland',
            ],
        ]),
    ]);

    // Postcode is not valid - format
    Http::fake([
        'https://api.postcodes.io/postcodes/sk145' => Http::response([
            'status' => 422,
            'error' => 'Invalid postcode',
        ]),
    ]);

    // Postcode is not valid - unable to unable to extract area
    Http::fake([
        'https://api.postcodes.io/postcodes/145lr' => Http::response([
            'status' => 404,
            'error' => 'Invalid postcode',
        ]),
    ]);

    // Postcode not found
    Http::fake([
        'https://api.postcodes.io/postcodes/m346xx' => Http::response([
            'status' => 404,
            'error' => 'Postcode not found',
        ]),
    ]);

    // Service is unavailable
    Http::fake([
        'https://api.postcodes.io/postcodes/sk145lx' => function ($request) {
            throw new ConnectionException(
                'cURL error 7: Failed to connect to '.$request->url()
            );
        },
    ]);
});

pest()->afterEach(function () {
    deleteDirectory($this->tempStoragePath);
});
