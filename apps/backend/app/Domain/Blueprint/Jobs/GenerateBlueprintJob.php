<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Jobs;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Services\BlueprintGeneratorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

final class GenerateBlueprintJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(public readonly int $blueprintId) {}

    public function handle(BlueprintGeneratorService $generator): void
    {
        $blueprint = Blueprint::query()->with('project')->findOrFail($this->blueprintId);

        $generator->generate($blueprint);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('blueprint.job_failed', [
            'blueprint_id' => $this->blueprintId,
            'message' => $exception?->getMessage(),
        ]);
    }
}
