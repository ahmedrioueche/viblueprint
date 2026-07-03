<?php

declare(strict_types=1);

namespace App\Http\Requests\Project;

use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Support\StackFeatureNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ProjectRequest extends FormRequest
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

        if (is_array($this->input('optional_features'))) {
            $this->merge([
                'optional_features' => StackFeatureNormalizer::normalize($this->input('optional_features')),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function projectRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'frontend_stack' => ['required', 'string', Rule::enum(FrontendStack::class)],
            'backend_stack' => ['required', 'string', Rule::enum(BackendStack::class)],
            'database_stack' => ['required', 'string', Rule::enum(DatabaseStack::class)],
            'optional_features' => ['sometimes', 'array'],
            'optional_features.*' => ['string', Rule::in(config('stacks.optional_features'))],
        ];
    }
}
