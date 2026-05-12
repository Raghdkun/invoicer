<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class ProjectReportPdfRenderer
{
    /**
     * Render the project scope/report as PDF binary bytes. Returns
     * the rendered HTML when `services.pdf.fake` is true.
     */
    public function render(Project $project): string
    {
        $project->loadMissing(['team', 'clients', 'categories.features']);

        $html = View::make('pdf.project-report', ['project' => $project])->render();

        if (config('services.pdf.fake')) {
            return $html;
        }

        return BrowsershotFactory::html($html)
            ->format('A4')
            ->margins(15, 15, 15, 15)
            ->showBackground()
            ->pdf();
    }

    public function filenameFor(Project $project): string
    {
        return Str::slug($project->name).'-scope.pdf';
    }
}
