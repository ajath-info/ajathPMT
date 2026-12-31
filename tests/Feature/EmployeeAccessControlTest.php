<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\WorkspaceAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \App\Support\Slugger::flushCache();
        if (empty(config('app.key'))) {
            config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        }
    }

    private function seedFixture(): array
    {
        $owner = User::factory()->create(['name' => 'Manjot Owner', 'email' => 'owner@ajath.test']);
        $ownerAlias = User::factory()->create(['name' => 'Manjot Owner', 'email' => 'owner-alias@gmail.test']);
        $employee = User::factory()->create(['name' => 'Gaurav Employee', 'email' => 'gaurav@ajath.test', 'job_title' => 'Cybersecurity Expert']);
        $teammate = User::factory()->create(['name' => 'Shared Teammate', 'email' => 'teammate@ajath.test', 'job_title' => 'Developer']);
        $sharedClient = User::factory()->create(['name' => 'Shared Client', 'email' => 'sharedclient@partner.test', 'job_title' => 'Sponsor']);
        $hiddenStaff = User::factory()->create(['name' => 'Hidden Staff', 'email' => 'hidden@ajath.test', 'job_title' => 'Hidden Dev']);
        $otherClient = User::factory()->create(['name' => 'Other Client', 'email' => 'otherclient@secret.test', 'job_title' => 'External']);
        $outsideCollab = User::factory()->create(['name' => 'Shared Contractor', 'email' => 'contractor@vendor.test', 'job_title' => 'Contractor']);

        $org = Organization::query()->create(['name' => 'Ajath Test', 'slug' => 'ajath-test', 'owner_id' => $owner->id]);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $owner->id, 'role' => 'OWNER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $ownerAlias->id, 'role' => 'MEMBER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $employee->id, 'role' => 'MEMBER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $teammate->id, 'role' => 'MEMBER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $sharedClient->id, 'role' => 'CLIENT', 'client_company' => 'Shared Partner Co']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $hiddenStaff->id, 'role' => 'MEMBER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $otherClient->id, 'role' => 'CLIENT', 'client_company' => 'Secret Client Co']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $outsideCollab->id, 'role' => 'MEMBER', 'is_outside_collaborator' => true, 'client_company' => 'External Vendor Co']);

        $sharedProj = Project::query()->create([
            'organization_id' => $org->id,
            'name' => 'Shared Team Project',
            'slug' => 'shared-team-project',
            'status' => 'ACTIVE',
            'created_by' => $owner->id,
        ]);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $owner->id, 'role' => 'PROJECT_LEAD']);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $ownerAlias->id, 'role' => 'PROJECT_MEMBER']);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $employee->id, 'role' => 'PROJECT_MEMBER']);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $teammate->id, 'role' => 'PROJECT_MEMBER']);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $sharedClient->id, 'role' => 'PROJECT_CLIENT']);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $outsideCollab->id, 'role' => 'PROJECT_MEMBER']);

        $privateProj = Project::query()->create([
            'organization_id' => $org->id,
            'name' => 'Unassigned Secret Project',
            'slug' => 'unassigned-secret-project',
            'status' => 'ACTIVE',
            'created_by' => $owner->id,
        ]);
        ProjectMember::query()->create(['project_id' => $privateProj->id, 'user_id' => $owner->id, 'role' => 'PROJECT_LEAD']);
        ProjectMember::query()->create(['project_id' => $privateProj->id, 'user_id' => $hiddenStaff->id, 'role' => 'PROJECT_MEMBER']);
        ProjectMember::query()->create(['project_id' => $privateProj->id, 'user_id' => $otherClient->id, 'role' => 'PROJECT_CLIENT']);

        // Also seed an excluded seed-ID project (id = 12, matching FRAMS)
        $seedProj = new Project();
        $seedProj->forceFill([
            'id' => 12,
            'organization_id' => $org->id,
            'name' => 'FRAMS',
            'slug' => 'frams',
            'status' => 'ACTIVE',
            'created_by' => $owner->id,
        ])->save();
        ProjectMember::query()->create(['project_id' => 12, 'user_id' => $employee->id, 'role' => 'PROJECT_MEMBER']);
        ProjectMember::query()->create(['project_id' => 12, 'user_id' => $hiddenStaff->id, 'role' => 'PROJECT_MEMBER']);

        return compact(
            'org', 'owner', 'ownerAlias', 'employee', 'teammate', 'sharedClient',
            'hiddenStaff', 'otherClient', 'outsideCollab', 'sharedProj', 'privateProj', 'seedProj'
        );
    }

    public function test_employee_is_blocked_from_directory_admin_and_project_people_mutations(): void
    {
        $f = $this->seedFixture();
        // Deliberately tamper session user_role to prove DB-backed WorkspaceAccess blocks employees
        $session = ['active_org_id' => $f['org']->id, 'user_role' => 'OWNER'];

        $blockedGets = [
            '/people',
            '/account/people',
            '/adminland',
            '/account',
            '/account/administrators',
            '/account/companies',
            '/account/user-groups',
            '/account/trash',
            '/adminland/import',
            '/account/enrollments/new',
            '/account/enrollments/clients/new',
            '/templates',
            '/invoices',
            '/crm-activity',
            '/projects/'.$f['privateProj']->slug,
            '/projects/'.$f['sharedProj']->slug.'/invitations/enrollees/edit',
            '/pings/'.$f['hiddenStaff']->slug,
            '/pings/'.$f['otherClient']->slug,
            '/reports/assignments?person_id='.$f['hiddenStaff']->id,
            '/reports/activity?person_id='.$f['otherClient']->id,
        ];

        foreach ($blockedGets as $url) {
            $this->actingAs($f['employee'])->withSession($session)->get($url)->assertStatus(403, "Expected 403 for GET {$url}");
        }

        $this->actingAs($f['employee'])->withSession($session)
            ->post('/projects/'.$f['sharedProj']->slug.'/people', ['action' => 'remove', 'user_id' => $f['owner']->id])
            ->assertStatus(403);
        $this->actingAs($f['employee'])->withSession($session)
            ->post('/projects/'.$f['sharedProj']->slug.'/invitations/enrollees', ['enrollees' => []])
            ->assertStatus(403);
        $this->actingAs($f['employee'])->withSession($session)
            ->post('/pings/'.$f['hiddenStaff']->slug, ['content' => 'ping'])
            ->assertStatus(403);

        // Ticket destroy for another user's ticket must reject forged session user_role=OWNER
        $ownersTicket = SupportTicket::query()->create([
            'ticket_number' => 'AJT-9001',
            'organization_id' => $f['org']->id,
            'subject' => 'Owner HR ticket',
            'department' => 'hr',
            'priority' => 'MEDIUM',
            'status' => 'OPEN',
            'created_by' => $f['owner']->id,
        ]);
        $this->actingAs($f['employee'])->withSession($session)
            ->delete('/tickets/'.$ownersTicket->id)
            ->assertStatus(403);
    }

    public function test_employee_people_pickers_daylight_search_and_project_counts_are_scoped_and_hide_emails(): void
    {
        $f = $this->seedFixture();
        $session = ['active_org_id' => $f['org']->id];

        // Excluded seed ID 12 (FRAMS) must not appear in directory, reports, or activity
        $this->assertSame([$f['sharedProj']->id], WorkspaceAccess::accessibleProjectIds($f['org']->id, $f['employee']));
        $this->actingAs($f['employee'])->withSession($session)->get('/projects/directory')
            ->assertOk()->assertSee('Shared Team Project')->assertDontSee('FRAMS');
        $this->actingAs($f['employee'])->withSession($session)->get('/reports/lineup')
            ->assertOk()->assertSee('Shared Team Project')->assertDontSee('FRAMS');
        $this->actingAs($f['employee'])->withSession($session)->get('/activity/all')
            ->assertOk()
            ->assertSee('Shared Teammate')
            ->assertDontSee('FRAMS')
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('Other Client');

        // Dashboard singular grammar check when 1 person active
        $this->actingAs($f['employee'])->withSession($session)->get('/dashboard')
            ->assertOk()
            ->assertSee('Shared Team Project')
            ->assertDontSee('1 people active in the last 24 hours');

        // Project people is read-only: deduped teammates + real Owner badge, NO emails, NO Remove / All-access / Invite new clients
        $this->actingAs($f['employee'])->withSession($session)->get('/projects/'.$f['sharedProj']->slug.'/people')
            ->assertOk()
            ->assertSee('Shared Teammate')
            ->assertSee('\u0022roleBadge\u0022:\u0022Owner\u0022', false)
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('Other Client')
            ->assertDontSee('teammate@ajath.test')
            ->assertDontSee('owner@ajath.test')
            ->assertDontSee('owner-alias@gmail.test')
            ->assertDontSee('switch to All-access')
            ->assertDontSee('Work with clients')
            ->assertDontSee('Invite new clients')
            ->assertDontSee('Remove yourself');

        // Pings scoped to shared-project people (no emails, no Hidden Staff / Other Client)
        $this->actingAs($f['employee'])->withSession($session)->get('/pings')
            ->assertOk()
            ->assertSee('Shared Teammate')
            ->assertSee('Shared Client')
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('Other Client')
            ->assertDontSee('teammate@ajath.test')
            ->assertDontSee('sharedclient@partner.test');

        // Reports pickers scoped and email-free
        $this->actingAs($f['employee'])->withSession($session)->get('/reports/assignments')
            ->assertOk()
            ->assertSee('Shared Teammate')
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('Other Client')
            ->assertDontSee('teammate@ajath.test');
        $this->actingAs($f['employee'])->withSession($session)->get('/reports/overdue')
            ->assertOk()
            ->assertSee('Shared Teammate')
            ->assertDontSee('FRAMS')
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('Other Client');
        $this->actingAs($f['employee'])->withSession($session)->get('/reports/activity')
            ->assertOk()
            ->assertSee('Shared Teammate')
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('Other Client')
            ->assertDontSee('teammate@ajath.test');

        // Daylight shows ONLY internal shared-project teammates (no clients, no outside collaborators, no unshared staff)
        $this->actingAs($f['employee'])->withSession($session)->get('/reports/daylight')
            ->assertOk()
            ->assertSee('Shared Teammate')
            ->assertSee('Manjot Owner')
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('>Shared Client</a>', false)
            ->assertDontSee('Shared Partner Co')
            ->assertDontSee('Other Client')
            ->assertDontSee('Secret Client Co')
            ->assertDontSee('>Shared Contractor</a>', false)
            ->assertDontSee('External Vendor Co');

        // Search hides unrelated people and strips emails
        $this->actingAs($f['employee'])->withSession($session)->get('/search?q=Hidden')
            ->assertOk()->assertDontSee('Hidden Staff')->assertDontSee('hidden@ajath.test');
        $this->actingAs($f['employee'])->withSession($session)->get('/search?q=Shared')
            ->assertOk()->assertSee('Shared Teammate')->assertDontSee('teammate@ajath.test')->assertDontSee('sharedclient@partner.test');

        // Owner retains full access and emails
        $this->actingAs($f['owner'])->withSession($session)->get('/people')
            ->assertOk()->assertSee('Hidden Staff')->assertSee('Other Client');
        $this->actingAs($f['owner'])->withSession($session)->get('/reports/assignments')
            ->assertOk()->assertSee('Hidden Staff')->assertSee('hidden@ajath.test');
        $this->actingAs($f['owner'])->withSession($session)->get('/search?q=Hidden')
            ->assertOk()->assertSee('Hidden Staff')->assertSee('hidden@ajath.test');
    }
}
