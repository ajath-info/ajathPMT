<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (empty(config('app.key'))) {
            config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        }
    }

    public function test_invoices_and_billing_routes_and_links_are_owner_and_admin_only(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $client = User::factory()->create();
        $otherOrgOwner = User::factory()->create();

        $org = Organization::query()->create([
            'name' => 'Ajath Infotech',
            'slug' => 'ajath-infotech',
            'owner_id' => $owner->id,
        ]);
        $otherOrg = Organization::query()->create([
            'name' => 'Other Org',
            'slug' => 'other-org',
            'owner_id' => $otherOrgOwner->id,
        ]);

        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $owner->id, 'role' => 'OWNER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $admin->id, 'role' => 'ADMIN']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $member->id, 'role' => 'MEMBER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $client->id, 'role' => 'CLIENT']);
        OrganizationMember::query()->create(['organization_id' => $otherOrg->id, 'user_id' => $otherOrgOwner->id, 'role' => 'OWNER']);

        $project = Project::query()->create([
            'organization_id' => $org->id,
            'name' => 'Client Delivery',
            'slug' => 'client-delivery',
            'status' => 'ACTIVE',
            'created_by' => $owner->id,
        ]);
        foreach ([$member, $client] as $u) {
            ProjectMember::query()->create(['project_id' => $project->id, 'user_id' => $u->id, 'role' => 'OWNER']);
        }

        $invoicesUrl = route('invoices.index');
        $projectInvoicesSlugPath = '/projects/'.$project->slug.'/invoices';

        foreach ([$owner, $admin] as $privileged) {
            $this->actingAs($privileged)->withSession(['active_org_id' => $org->id])
                ->get('/invoices')->assertOk();
            $this->actingAs($privileged)->withSession(['active_org_id' => $org->id])
                ->get($projectInvoicesSlugPath)->assertOk();

            $this->actingAs($privileged)->withSession(['active_org_id' => $org->id])
                ->get('/dashboard')->assertOk()->assertSee($invoicesUrl, false);
            $this->actingAs($privileged)->withSession(['active_org_id' => $org->id])
                ->get('/projects/'.$project->slug)->assertOk()
                ->assertSee($projectInvoicesSlugPath, false)
                ->assertSee("key: 'invoices'", false);
            $this->actingAs($privileged)->withSession(['active_org_id' => $org->id])
                ->get('/adminland')->assertOk()->assertSee('Handle billing and invoices');
        }

        // Even with project_members.role = OWNER, org MEMBER & CLIENT cannot see or access billing
        foreach ([$member, $client] as $restricted) {
            $this->actingAs($restricted)->withSession(['active_org_id' => $org->id])
                ->get('/invoices')->assertStatus(403);
            $this->actingAs($restricted)->withSession(['active_org_id' => $org->id])
                ->get($projectInvoicesSlugPath)->assertStatus(403);
            $this->actingAs($restricted)->withSession(['active_org_id' => $org->id])
                ->followingRedirects()->get('/projects/'.$project->id.'/invoices')->assertStatus(403);

            $this->actingAs($restricted)->withSession(['active_org_id' => $org->id])
                ->get('/dashboard')->assertOk()->assertDontSee($invoicesUrl, false);
            $this->actingAs($restricted)->withSession(['active_org_id' => $org->id])
                ->get('/projects/'.$project->slug)->assertOk()
                ->assertDontSee($projectInvoicesSlugPath, false)
                ->assertDontSee("key: 'invoices'", false)
                ->assertSee('const canViewBilling = false;', false);
            if ($restricted->id === $client->id) {
                $this->actingAs($restricted)->withSession(['active_org_id' => $org->id])
                    ->get('/adminland')->assertStatus(403);
            } else {
                $this->actingAs($restricted)->withSession(['active_org_id' => $org->id])
                    ->get('/adminland')->assertOk()
                    ->assertSee('Owners &amp; Administrators', false)
                    ->assertDontSee('/invoices', false)
                    ->assertDontSee('Invoices &amp; Billing', false);
            }
        }

        // Cross-org owner cannot access another organization's project invoices
        $this->actingAs($otherOrgOwner)->withSession(['active_org_id' => $otherOrg->id])
            ->get($projectInvoicesSlugPath)->assertStatus(403);
    }
}
