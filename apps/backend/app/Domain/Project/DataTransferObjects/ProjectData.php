<?php

declare(strict_types=1);

namespace App\Domain\Project\DataTransferObjects;

use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;

final readonly class ProjectData
{
    /**
     * @param  list<string>  $optionalFeatures
     */
    public function __construct(
        public string $name,
        public string $description,
        public FrontendStack $frontendStack,
        public BackendStack $backendStack,
        public DatabaseStack $databaseStack,
        public array $optionalFeatures = [],
        public ?string $templateSlug = null,
    ) {}
}
