<?php

namespace App\Providers;

use App\Services\AI\AIProviderInterface;
use App\Services\AI\Providers\GroqProvider;
use App\Services\AI\Providers\OpenAIProvider;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            AIProviderInterface::class,
            function ($app) {
                $provider = strtolower(
                    config('services.ai_provider', 'openai')
                );

                return match ($provider) {
                    'groq' => $app->make(GroqProvider::class),
                    'openai' => $app->make(OpenAIProvider::class),
                    default => throw new RuntimeException(
                        "Unsupported AI provider: {$provider}"
                    ),
                };
            }
        );
    }

    public function boot(): void
    {
        //
    }
}