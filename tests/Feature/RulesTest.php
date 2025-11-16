<?php

use Chisnall\Postcode\Rules\Postcode;
use Chisnall\Postcode\Services\PostcodeApiService;

beforeEach(function () {
    // Mock the API service
    $this->mockService = Mockery::mock(PostcodeApiService::class);
});

test('Postcode is valid', function () {
    $this->mockService->allows('lookup')
        ->with('SK14 5LR')
        ->andReturnSelf();
    $this->mockService->allows('getStatus')
        ->andReturn(200);

    app()->instance(PostcodeApiService::class, $this->mockService);

    $validator = Validator::make(
        ['postcode' => 'SK14 5LR'],
        ['postcode' => new Postcode]
    );

    expect($validator->passes())->toBeTrue();
});

test('Postcode is not valid', function () {
    $this->mockService->allows('lookup')
        ->with('SK14 5')
        ->andReturnSelf();
    $this->mockService->allows('getStatus')
        ->andReturn(422);

    app()->instance(PostcodeApiService::class, $this->mockService);

    $validator = Validator::make(
        ['postcode' => 'SK14 5'],
        ['postcode' => new Postcode]
    );

    expect($validator->passes())->toBeFalse()
        ->and($validator->errors()->first('postcode'))
        ->toBe('postcode.not_valid');
});

test('Postcode is excluded', function () {
    $this->mockService->allows('lookup')
        ->with('SK14 5LR')
        ->andReturnSelf();
    $this->mockService->allows('getStatus')
        ->andReturn(403);

    app()->instance(PostcodeApiService::class, $this->mockService);

    $validator = Validator::make(
        ['postcode' => 'SK14 5LR'],
        ['postcode' => new Postcode]
    );

    expect($validator->passes())->toBeFalse()
        ->and($validator->errors()->first('postcode'))
        ->toBe('postcode.excluded');
});

test('Postcode is not found', function () {
    $this->mockService->allows('lookup')
        ->with('M34 6XX')
        ->andReturnSelf();
    $this->mockService->allows('getStatus')
        ->andReturn(404);

    app()->instance(PostcodeApiService::class, $this->mockService);

    $validator = Validator::make(
        ['postcode' => 'M34 6XX'],
        ['postcode' => new Postcode]
    );

    expect($validator->passes())->toBeFalse()
        ->and($validator->errors()->first('postcode'))
        ->toBe('postcode.not_found');
});

test('Service error', function () {
    $this->mockService->allows('lookup')
        ->with('SK14 5LR')
        ->andReturnSelf();
    $this->mockService->allows('getStatus')
        ->andReturn(503);

    app()->instance(PostcodeApiService::class, $this->mockService);

    $validator = Validator::make(
        ['postcode' => 'SK14 5LR'],
        ['postcode' => new Postcode]
    );

    expect($validator->passes())->toBeFalse()
        ->and($validator->errors()->first('postcode'))
        ->toBe('postcode.service_error');
});
