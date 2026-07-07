<?php

declare(strict_types=1);

namespace App\Domain\Prompt\Actions;

use App\Domain\Blueprint\Models\System;
use App\Domain\Prompt\Enums\ImplementationPath;
use App\Domain\Prompt\Models\GeneratedPrompt;
use App\Domain\Prompt\Services\PromptGeneratorService;
use App\Models\User;

/**
 * Generates and stores an AI implementation prompt for a system.
 */
final class RequestPromptGenerationAction
{
    public function __construct(
        private readonly PromptGeneratorService $promptGenerator,
    ) {}

    public function __invoke(User $user, System $system, ImplementationPath $path = ImplementationPath::Mvp): GeneratedPrompt
    {
        return $this->promptGenerator->generate($user, $system, $path);
    }
}
