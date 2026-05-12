<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Team;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;

/**
 * Resolves `{{ var.path }}` placeholders against a project + team + party
 * context. Used at contract-creation time so the saved body is an immutable
 * snapshot of the rendered HTML — no live template lookups afterward.
 *
 * Supported placeholders:
 *   {{ project.name }}, {{ project.description }}, {{ project.currency }}
 *   {{ client.name }}, {{ client.phone }}, {{ client.address }}
 *   {{ dev_team.name }}, {{ dev_team.email }}, {{ dev_team.phone }}, {{ dev_team.address }}
 *   {{ contract.date }}, {{ contract.version }}
 *   {{ total }}                  — formatted with project currency
 *   {{ features_table }}         — rendered HTML table of the project's features
 */
class ContractRenderer
{
    public function defaultTemplateBody(): string
    {
        return View::make('contracts.default-syria')->render();
    }

    /**
     * Render a contract template against the given context.
     *
     * @param  array<string, mixed>  $overrides  values that override the project-derived defaults
     */
    public function render(
        string $body,
        Project $project,
        Team $team,
        array $overrides = [],
        int $version = 1,
    ): string {
        $vars = $this->variables($project, $team, $overrides, $version);

        return preg_replace_callback(
            '/\{\{\s*([\w.]+)\s*\}\}/',
            function (array $matches) use ($vars): string {
                $value = data_get($vars, $matches[1]);
                if ($value instanceof HtmlString) {
                    return (string) $value;
                }

                return (string) ($value ?? '');
            },
            $body,
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function variables(
        Project $project,
        Team $team,
        array $overrides,
        int $version,
    ): array {
        $project->loadMissing(['clients', 'categories.features']);
        $primaryClient = $project->clients->first();
        $total = (float) $project->categories
            ->flatMap(fn ($c) => $c->features)
            ->sum('price');

        return [
            'project' => [
                'name' => $overrides['project']['name'] ?? $project->name,
                'description' => $overrides['project']['description'] ?? $project->description ?? '',
                'currency' => $project->currency,
            ],
            'client' => [
                'name' => $overrides['client']['name'] ?? ($primaryClient?->name ?? ''),
                'phone' => $overrides['client']['phone'] ?? ($primaryClient?->phone ?? ''),
                'address' => $overrides['client']['address'] ?? ($primaryClient?->address ?? ''),
            ],
            'dev_team' => [
                'name' => $overrides['dev_team']['name'] ?? ($team->profile_legal_name ?? $team->name),
                'email' => $overrides['dev_team']['email'] ?? ($team->profile_email ?? ''),
                'phone' => $overrides['dev_team']['phone'] ?? ($team->profile_phone ?? ''),
                'address' => $overrides['dev_team']['address'] ?? ($team->profile_address ?? ''),
            ],
            'contract' => [
                'date' => $overrides['contract']['date'] ?? Carbon::now()->toDateString(),
                'version' => $version,
            ],
            'total' => number_format($total, 2).' '.$project->currency,
            'features_table' => new HtmlString($this->featuresTable($project)),
        ];
    }

    private function featuresTable(Project $project): string
    {
        return View::make('contracts.partials.features-table', [
            'project' => $project,
        ])->render();
    }
}
