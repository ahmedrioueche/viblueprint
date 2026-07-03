<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Events;

use App\Domain\Blueprint\Models\Blueprint;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class BlueprintGenerated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Blueprint $blueprint) {}
}
