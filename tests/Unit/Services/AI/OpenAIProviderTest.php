<?php

namespace Tests\Unit\Services\AI;

use App\Services\AI\Providers\OpenAIProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class OpenAIProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.openai.key' => 'test-openai-key',
            'services.openai.model' => 'gpt-6.2-astra',
            'services.openai.base_url' => 'https://api.openai.com/v1',
            'services.openai.timeout' => 30,
        ]);
    }

    public function test_it_generates_a_structured_recommendation(): void
    {
        Http::fake([
            'api.openai.com/v1/responses' => Http::response([
                'status' => 'completed',
                'output' => [
                    [
                        'type' => 'message',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => json_encode([
                                    'explanation' => 'SkillUp Path aligns with your assessment results.',
                                    'roadmap_suggestions' => [
                                        'Explore relevant TESDA programs.',
                                        'Prepare your enrollment requirements.',
                                        'Develop your technical skills.',
                                    ],
                                ]),
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $context = [
            'evaluation' => [
                'recommended_route' => 'SkillUp Path',
                'skillup_score' => 80,
                'careerpath_score' => 60,
            ],
        ];

        $result = app(OpenAIProvider::class)->generate($context);

        $this->assertSame(
            'SkillUp Path aligns with your assessment results.',
            $result['explanation']
        );

        $this->assertCount(3, $result['roadmap_suggestions']);
        $this->assertSame('openai', $result['provider']);
        $this->assertSame('gpt-6.2-astra', $result['model']);

        Http::assertSent(function ($request) use ($context) {
            return $request->url() === 'https://api.openai.com/v1/responses'
                && $request->method() === 'POST'
                && $request->hasHeader(
                    'Authorization',
                    'Bearer test-openai-key'
                )
                && $request['model'] === 'gpt-6.2-astra'
                && $request['input'] === json_encode(
                    $context,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                );
        });
    }

    public function test_it_throws_an_exception_when_openai_returns_an_error(): void
    {
        Http::fake([
            'api.openai.com/v1/responses' => Http::response([
                'error' => [
                    'message' => 'Simulated API failure.',
                ],
            ], 500),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'OpenAI request failed with HTTP status 500'
        );

        app(OpenAIProvider::class)->generate([
            'evaluation' => [
                'recommended_route' => 'SkillUp Path',
            ],
        ]);
    }

    public function test_it_rejects_an_incomplete_openai_response(): void
    {
        Http::fake([
            'api.openai.com/v1/responses' => Http::response([
                'status' => 'incomplete',
                'output' => [],
            ], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'OpenAI returned an incomplete response.'
        );

        app(OpenAIProvider::class)->generate([
            'evaluation' => [
                'recommended_route' => 'SkillUp Path',
            ],
        ]);
    }

    public function test_it_rejects_a_response_with_invalid_json(): void
    {
        Http::fake([
            'api.openai.com/v1/responses' => Http::response([
                'status' => 'completed',
                'output' => [
                    [
                        'type' => 'message',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => 'This is not valid JSON',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'OpenAI returned invalid JSON.'
        );

        app(OpenAIProvider::class)->generate([
            'evaluation' => [
                'recommended_route' => 'SkillUp Path',
            ],
        ]);
    }

    public function test_it_rejects_requests_when_the_api_key_is_missing(): void
    {
        config([
            'services.openai.key' => null,
        ]);

        Http::fake();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'OpenAI API key is not configured.'
        );

        app(OpenAIProvider::class)->generate([]);
    }
}
