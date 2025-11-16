<?php

namespace Chisnall\Postcode\Rules;

use Chisnall\Postcode\Services\PostcodeApiService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Postcode implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $status = app(PostcodeApiService::class)->lookup($value)->getStatus();

        if ($status !== 200) {
            // Use specific error keys based on status
            // Use default for 422 (Unprocessable Content)
            $type = match ($status) {
                403 => 'postcode.excluded',
                404 => 'postcode.not_found',
                503 => 'postcode.service_error',
                default => 'postcode.not_valid',
            };

            // Pass the error type as the validation message
            $fail($type);
        }
    }
}
