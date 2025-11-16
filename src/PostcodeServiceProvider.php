<?php

namespace Chisnall\Postcode;

use Chisnall\Postcode\Rules\Postcode;
use Chisnall\Postcode\Services\PostcodeApiService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class PostcodeServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Load config
        $this->mergeConfigFrom(
            __DIR__.'/../config/postcode.php', 'postcode'
        );

        // Bind the service to the container
        $this->app->bind('postcode', function ($app) {
            return new PostcodeApiService;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Load translations
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'postcode');

        // Publish config
        $this->publishes([
            __DIR__.'/../config/postcode.php' => $this->app->configPath('postcode.php'),
        ], ['config', 'postcode-config']);

        // Publish translations
        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/postcode'),
        ], ['lang', 'postcode-lang']);

        // Add custom validation rule
        Validator::extend('postcode', function ($attribute, $value, $parameters, $validator) {
            $rule = new Postcode;

            // Init error type
            $errorType = null;

            // // Validate the postcode - old way
            // $rule->validate($attribute, $value, function ($type) use (&$errorType) {
            //    $errorType = $type;
            // });

            // Validate the postcode
            $rule->validate(
                $attribute,
                $value,
                function (string $message) use (&$errorType): \Illuminate\Translation\PotentiallyTranslatedString {
                    $errorType = $message;

                    return new \Illuminate\Translation\PotentiallyTranslatedString(
                        $message,
                        app(\Illuminate\Contracts\Translation\Translator::class)
                    );
                }
            );

            // Check for error
            if ($errorType) {
                // Store the error type for the replacer
                $validator->addReplacer('postcode', function ($message, $attribute, $rule, $parameters, $validator) use ($errorType) {
                    // Check if a custom message exists for this specific error type
                    // We will check for the specific error type first, then for the general error type
                    $customKeySpecific = "$attribute.$errorType";
                    $customKeyGeneral = "$attribute.postcode";

                    // Get custom messages from the validator instance
                    $customMessages = $validator->customMessages;

                    // Check for custom message for this specific error type
                    if (isset($customMessages[$customKeySpecific])) {
                        return str_replace(':attribute', $attribute, $customMessages[$customKeySpecific]);
                    }

                    // Check for custom message for the general error type
                    if (isset($customMessages[$customKeyGeneral])) {
                        return str_replace(':attribute', $attribute, $customMessages[$customKeyGeneral]);
                    }

                    // Fall back to default message
                    return trans('postcode::messages.'.str_replace('postcode.', '', $errorType), ['attribute' => $attribute]);
                });

                return false;
            }

            return true;
        });
    }
}
