<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Project;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Generates HMAC-signed URLs for the read-only client portal. The same URL
 * works for GET (view) and POST (submit signature) since Laravel hashes the
 * URL + params, not the HTTP method.
 *
 * Default expiry is 30 days; pass an explicit expiry to override.
 */
class PortalLinkGenerator
{
    private const DEFAULT_TTL_DAYS = 30;

    public function projectUrl(Project $project, ?Carbon $expiresAt = null): string
    {
        return URL::temporarySignedRoute(
            'portal.projects.show',
            $expiresAt ?? Carbon::now()->addDays(self::DEFAULT_TTL_DAYS),
            ['project' => $project->id],
        );
    }

    public function contractUrl(Contract $contract, ?Carbon $expiresAt = null): string
    {
        return URL::temporarySignedRoute(
            'portal.contracts.show',
            $expiresAt ?? Carbon::now()->addDays(self::DEFAULT_TTL_DAYS),
            ['contract' => $contract->id],
        );
    }
}
