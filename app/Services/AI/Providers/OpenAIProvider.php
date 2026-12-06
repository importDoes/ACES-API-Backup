<?php

namespace App\Services\AI\Providers;

use App\Services\AI\AIProviderInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use JsonException;

class OpenAIProvider implements AIProviderInterface
{
    public function generate(array $context): array
    {
        $apiKey = config('services.openai.key');

        if (blank($apiKey)) {
            throw new RuntimeException(
                'OpenAI API key is not configured.'
            );
        }

        $schema = [
            'type' => 'object',
            'properties' => [
                'explanation' => [
                    'type' => 'string',
                ],
                'roadmap_suggestions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'string',
                    ],
                ],
            ],
            'required' => [
                'explanation',
                'roadmap_suggestions',
            ],
            'additionalProperties' => false,
        ];

        $response = Http::baseUrl(
            rtrim(config('services.openai.base_url'), '/')
        )
            ->withToken($apiKey)
            ->acceptJson()
            ->timeout(config('services.openai.timeout', 30))
            ->post('/responses', [
                'model' => config('services.openai.model'),

                'instructions' => implode(' ', [
                    'You are an AI career guidance assistant for ACES.',
                    'Explain the provided deterministic career recommendation',
                    'in clear and student-friendly language.',
                    'Suggest practical and personalized roadmap actions.',
                    'Use only the supplied assessment context.',
                    'Never change or challenge the selected route or scores.',
                    'Do not invent job openings, training availability,',
                    'qualifications, or institutional information.',
                    'Do not make guaranteed employment claims.',
                    'Return only the requested structured JSON.',
                ]),

                'input' => json_encode(
                    $context,
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                ),

                'text' => [
                    'format' => [
                        'type' => 'json_schema',
                        'name' => 'aces_ai_recommendation',
                        'strict' => true,
                        'schema' => $schema,
                    ],
                ],

                'max_output_tokens' => 1200,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException(
                'OpenAI request failed with HTTP status '
                . $response->status()
            );
        }

        $data = $response->json();

        if (($data['status'] ?? null) === 'incomplete') {
            throw new RuntimeException(
                'OpenAI returned an incomplete response.'
            );
        }

        $outputText = null;

        foreach ($data['output'] ?? [] as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }

            foreach ($item['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'refusal') {
                    throw new RuntimeException(
                        'OpenAI refused to generate the recommendation.'
                    );
                }

                if (($content['type'] ?? null) === 'output_text') {
                    $outputText = $content['text'] ?? null;
                    break 2;
                }
            }
        }

        if (!is_string($outputText) || trim($outputText) === '') {
            throw new RuntimeException(
                'OpenAI returned no usable output.'
            );
        }

        try {
            $result = json_decode(
                $outputText,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'OpenAI returned invalid JSON.',
                previous: $exception
            );
        }

        if (
            !is_array($result) ||
            !isset($result['explanation']) ||
            !is_string($result['explanation']) ||
            !isset($result['roadmap_suggestions']) ||
            !is_array($result['roadmap_suggestions'])
        ) {
            throw new RuntimeException(
                'OpenAI returned an invalid recommendation structure.'
            );
        }

        foreach ($result['roadmap_suggestions'] as $suggestion) {
            if (!is_string($suggestion) || trim($suggestion) === '') {
                throw new RuntimeException(
                    'OpenAI returned an invalid roadmap suggestion.'
                );
            }
        }

        return [
            'explanation' => trim($result['explanation']),
            'roadmap_suggestions' => array_values(
                $result['roadmap_suggestions']
            ),
            'provider' => 'openai',
            'model' => config('services.openai.model'),
        ];
    }
}
