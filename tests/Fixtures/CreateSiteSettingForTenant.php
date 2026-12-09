<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Jobs\TenantAware;
use App\Models\SiteSetting;

/**
 * Test fixture: a concrete TenantAware job that writes an RLS-scoped
 * SiteSetting, used to prove central-dispatched jobs re-establish the tenant
 * context.
 */
final class CreateSiteSettingForTenant extends TenantAware
{
    protected function handleInTenant(): void
    {
        SiteSetting::query()->create(['tenant_id' => $this->tenantId]);
    }
}
