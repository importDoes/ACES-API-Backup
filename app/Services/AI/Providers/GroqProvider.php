<?php

namespace App\Services\AI\Providers;

use App\Services\AI\AIProviderInterface;
use Illuminate\Support\Facades\Http;
use JsonException;
use RuntimeException;

class GroqProvider implements AIProviderInterface
{
    public function generate(array $context): array
    {
        $apiKey = config('services.groq.key');
        $model = config('services.groq.model');
        $baseUrl = rtrim(config('services.groq.base_url'), '/');
        $timeout = (int) config('services.groq.timeout', 30);

        if (empty($apiKey)) {
            throw new RuntimeException('Groq API key is not configured.');
        }

        $isRiasec = isset($context['riasec_profile']);

        if ($isRiasec) {
            $schema = [
                'type' => 'object',
                'properties' => [
                    'explanation' => [
                        'type' => 'string',
                    ],
                    'occupation_explanations' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'onet_soc_code' => ['type' => 'string'],
                                'why_it_matches' => ['type' => 'string'],
                                'strongest_dimensions' => [
                                    'type' => 'array',
                                    'items' => ['type' => 'string'],
                                ],
                            ],
                            'required' => ['onet_soc_code', 'why_it_matches', 'strongest_dimensions'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                'required' => ['explanation', 'occupation_explanations'],
                'additionalProperties' => false,
            ];

            $systemPrompt = <<<'PROMPT'
You are ACES, an AI-assisted career guidance explanation service.

Your task is to explain the student's deterministic RIASEC profile and why each of the supplied matched O*NET occupations fits their interests.

Strict rules:
- Explain ONLY the supplied matched_occupations.
- Never create, add, remove, reorder, or rescore occupations.
- Never modify similarity scores or RIASEC scores.
- Never invent qualifications, salaries, job vacancies, employment statistics, or TESDA programs.
- Never claim that a match guarantees career success.
- Ground every explanation in the supplied occupation description, tasks, and RIASEC scores.
- Use clear, encouraging, student-friendly language.
- Return only the structured JSON requested by the API.
PROMPT;
        } else {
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

            $systemPrompt = <<<'PROMPT'
You are ACES, an AI-assisted career guidance explanation service for
Alternative Learning System (ALS) learners.

Your task is to explain the deterministic career pathway evaluation
and provide helpful suggestions for the learner's existing roadmap.

Important rules:
- Use only the information supplied in the context.
- Never change, override, or challenge the recommended route.
- Never modify scores, rankings, evaluation status, or scoring results.
- Do not invent jobs, training programs, qualifications, institutions,
  eligibility requirements, or employment opportunities.
- Do not guarantee employment or admission.
- Use clear, encouraging, student-friendly language.
- Make roadmap suggestions practical and relevant to the supplied
  recommendation and existing roadmap.
- Return only the structured response requested by the API.
PROMPT;
        }

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout($timeout)
            ->post($baseUrl . '/chat/completions', [
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $systemPrompt,
                    ],
                    [
                        'role' => 'user',
                        'content' => json_encode(
                            $context,
                            JSON_THROW_ON_ERROR
                        ),
                    ],
                ],
                'response_format' => [
                    'type' => 'json_schema',
                    'json_schema' => [
                        'name' => 'aces_recommendation',
                        'strict' => true,
                        'schema' => $schema,
                    ],
                ],
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Groq API request failed: ' .
                $response->status() . ' - ' .
                $response->body()
            );
        }

        $message = $response->json('choices.0.message');

        if (!is_array($message)) {
            throw new RuntimeException(
                'Groq API returned an invalid response structure.'
            );
        }

        if (!empty($message['refusal'])) {
            throw new RuntimeException(
                'Groq refused to generate the recommendation.'
            );
        }

        $content = $message['content'] ?? null;

        if (!is_string($content) || trim($content) === '') {
            throw new RuntimeException(
                'Groq returned an empty response.'
            );
        }

        try {
            $result = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'Groq returned invalid JSON: ' . $exception->getMessage(),
                previous: $exception
            );
        }

        if ($isRiasec) {
            if (
                !is_array($result) ||
                !is_string($result['explanation'] ?? null) ||
                trim($result['explanation']) === '' ||
                !is_array($result['occupation_explanations'] ?? null)
            ) {
                throw new RuntimeException(
                    'Groq response does not match the expected RIASEC structure.'
                );
            }

            return [
                'explanation' => trim($result['explanation']),
                'occupation_explanations' => $result['occupation_explanations'],
                'provider' => 'groq',
                'model' => $model,
            ];
        }

        if (
            !is_array($result) ||
            !isset($result['explanation']) ||
            !is_string($result['explanation']) ||
            !isset($result['roadmap_suggestions']) ||
            !is_array($result['roadmap_suggestions'])
        ) {
            throw new RuntimeException(
                'Groq response does not match the expected ACES structure.'
            );
        }

        foreach ($result['roadmap_suggestions'] as $suggestion) {
            if (!is_string($suggestion)) {
                throw new RuntimeException(
                    'Groq returned an invalid roadmap suggestion.'
                );
            }
        }

        return [
            'explanation' => $result['explanation'],
            'roadmap_suggestions' => $result['roadmap_suggestions'],
            'provider' => 'groq',
            'model' => $model,
        ];
    }
}
