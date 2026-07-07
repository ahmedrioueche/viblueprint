<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Domain\Project\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateProjectFromTemplateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $mapping = [
            'frontendStack' => 'frontend_stack',
            'backendStack' => 'backend_stack',
            'databaseStack' => 'database_stack',
            'optionalFeatures' => 'optional_features',
        ];

        $merge = [];

        foreach ($mapping as $camel => $snake) {
            if ($this->has($camel) && ! $this->has($snake)) {
                $merge[$snake] = $this->input($camel);
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'template' => ['required', 'string', Rule::in(array_keys(config('templates.catalog', [])))],
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'frontend_stack' => ['sometimes', 'string', Rule::enum(FrontendStack::class)],
            'backend_stack' => ['sometimes', 'string', Rule::enum(BackendStack::class)],
            'database_stack' => ['sometimes', 'string', Rule::enum(DatabaseStack::class)],
            'optional_features' => ['sometimes', 'array'],
            'optional_features.*' => ['string', Rule::in(config('stacks.optional_features'))],
        ];
    }

    public function templateSlug(): string
    {
        return $this->string('template')->toString();
    }

    /**
     * @return array<string, mixed>
     */
    public function overrides(): array
    {
        return array_filter([
            'name' => $this->input('name'),
            'description' => $this->input('description'),
            'frontend_stack' => $this->input('frontend_stack'),
            'backend_stack' => $this->input('backend_stack'),
            'database_stack' => $this->input('database_stack'),
            'optional_features' => $this->input('optional_features'),
        ], fn (mixed $value): bool => $value !== null);
    }
}
