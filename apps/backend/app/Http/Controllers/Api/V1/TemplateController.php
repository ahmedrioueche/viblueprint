<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Template\Actions\GetTemplateCatalogAction;
use App\Http\Controllers\Controller;
use App\Http\Resources\TemplateResource;
use Illuminate\Http\JsonResponse;

final class TemplateController extends Controller
{
    public function index(GetTemplateCatalogAction $getTemplateCatalog): JsonResponse
    {
        return TemplateResource::collection($getTemplateCatalog())->response();
    }

    public function marketplace(GetTemplateCatalogAction $getTemplateCatalog): JsonResponse
    {
        $featured = array_values(array_filter(
            $getTemplateCatalog(),
            fn (array $template): bool => (bool) ($template['featured'] ?? false),
        ));

        return TemplateResource::collection($featured)->response();
    }
}
