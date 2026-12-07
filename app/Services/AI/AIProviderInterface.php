<?php

namespace App\Services\AI;

interface AIProviderInterface
{
    public function generate(array $context): array;
}
