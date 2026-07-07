<?php

declare(strict_types=1);

namespace App\Http\Requests\Blueprint;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Project\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CompareBlueprintVersionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $project instanceof Project
            && $this->user()?->can('view', $project) === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $project = $this->route('project');
        $projectId = $project instanceof Project ? $project->id : null;

        return [
            'from' => [
                'required',
                'integer',
                Rule::exists('blueprints', 'id')->where(
                    fn ($query) => $query->where('project_id', $projectId),
                ),
            ],
            'to' => [
                'required',
                'integer',
                'different:from',
                Rule::exists('blueprints', 'id')->where(
                    fn ($query) => $query->where('project_id', $projectId),
                ),
            ],
        ];
    }

    public function fromBlueprint(): Blueprint
    {
        return Blueprint::query()->findOrFail((int) $this->query('from'));
    }

    public function toBlueprint(): Blueprint
    {
        return Blueprint::query()->findOrFail((int) $this->query('to'));
    }
}
