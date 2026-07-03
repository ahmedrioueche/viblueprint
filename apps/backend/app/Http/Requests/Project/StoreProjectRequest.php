<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

final class StoreProjectRequest extends ProjectRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', \App\Domain\Project\Models\Project::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->projectRules();
    }
}
