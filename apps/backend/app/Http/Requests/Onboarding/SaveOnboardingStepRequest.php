<?php

declare(strict_types=1);

namespace App\Http\Requests\Onboarding;

use App\Domain\Onboarding\Enums\OnboardingStep;
use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Support\StackFeatureNormalizer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class SaveOnboardingStepRequest extends FormRequest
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

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'step' => ['required', 'string', Rule::enum(OnboardingStep::class)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $step = OnboardingStep::from($this->string('step')->toString());

            if ($step === OnboardingStep::Review) {
                $validator->errors()->add('step', __('errors.invalid_onboarding_step'));

                return;
            }

            $stepValidator = validator(
                $this->all(),
                $this->stepRules($step),
            );

            if ($stepValidator->fails()) {
                foreach ($stepValidator->errors()->messages() as $field => $messages) {
                    foreach ($messages as $message) {
                        $validator->errors()->add($field, $message);
                    }
                }
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function stepRules(OnboardingStep $step): array
    {
        return match ($step) {
            OnboardingStep::Basics => [
                'name' => ['required', 'string', 'max:255'],
                'description' => ['sometimes', 'string'],
            ],
            OnboardingStep::Stacks => [
                'frontend_stack' => ['required', 'string', Rule::enum(FrontendStack::class)],
                'backend_stack' => ['required', 'string', Rule::enum(BackendStack::class)],
                'database_stack' => ['required', 'string', Rule::enum(DatabaseStack::class)],
            ],
            OnboardingStep::Features => [
                'optional_features' => ['sometimes', 'array'],
                'optional_features.*' => ['string', Rule::in(config('stacks.optional_features'))],
            ],
            OnboardingStep::Review => [],
        };
    }

    public function step(): OnboardingStep
    {
        return OnboardingStep::from($this->string('step')->toString());
    }

    /**
     * @return array<string, mixed>
     */
    public function stepPayload(): array
    {
        return match ($this->step()) {
            OnboardingStep::Basics => [
                'name' => $this->string('name')->toString(),
                'description' => $this->input('description'),
            ],
            OnboardingStep::Stacks => [
                'frontend_stack' => $this->string('frontend_stack')->toString(),
                'backend_stack' => $this->string('backend_stack')->toString(),
                'database_stack' => $this->string('database_stack')->toString(),
            ],
            OnboardingStep::Features => [
                'optional_features' => $this->input('optional_features', []),
            ],
            OnboardingStep::Review => [],
        };
    }
}
