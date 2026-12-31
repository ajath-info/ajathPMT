<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\Checkin;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\Document;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ScheduleEvent;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientAccessControlTest extends TestCase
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
        $staffShared = User::factory()->create(['name' => 'Shared Dev', 'email' => 'shared@ajath.test']);
        $staffUnshared = User::factory()->create(['name' => 'Hidden Staff', 'email' => 'hidden@ajath.test']);
        $otherClient = User::factory()->create(['name' => 'Other Client', 'email' => 'otherclient@partner.test']);
        $client = User::factory()->create(['name' => 'Dharmesh Client', 'email' => 'client@partner.test', 'job_title' => 'Client Lead']);

        $org = Organization::query()->create(['name' => 'Ajath Test', 'slug' => 'ajath-test', 'owner_id' => $owner->id]);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $owner->id, 'role' => 'OWNER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $ownerAlias->id, 'role' => 'MEMBER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $staffShared->id, 'role' => 'MEMBER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $staffUnshared->id, 'role' => 'MEMBER']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $otherClient->id, 'role' => 'CLIENT', 'client_company' => 'Secret Co']);
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $client->id, 'role' => 'CLIENT', 'client_company' => 'Adhyatmah Bharat']);

        $sharedProj = Project::query()->create([
            'organization_id' => $org->id,
            'name' => 'Shared Client Project',
            'slug' => 'shared-client-project',
            'status' => 'ACTIVE',
            'created_by' => $owner->id,
        ]);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $owner->id, 'role' => 'PROJECT_LEAD']);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $ownerAlias->id, 'role' => 'PROJECT_MEMBER']);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $staffShared->id, 'role' => 'PROJECT_MEMBER']);
        ProjectMember::query()->create(['project_id' => $sharedProj->id, 'user_id' => $client->id, 'role' => 'PROJECT_CLIENT']);

        $privateProj = Project::query()->create([
            'organization_id' => $org->id,
            'name' => 'Internal Secret HQ',
            'slug' => 'internal-secret-hq',
            'status' => 'ACTIVE',
            'created_by' => $owner->id,
        ]);
        ProjectMember::query()->create(['project_id' => $privateProj->id, 'user_id' => $owner->id, 'role' => 'PROJECT_LEAD']);
        ProjectMember::query()->create(['project_id' => $privateProj->id, 'user_id' => $staffUnshared->id, 'role' => 'PROJECT_MEMBER']);

        $publicDisc = Discussion::query()->create([
            'project_id' => $sharedProj->id, 'author_id' => $owner->id, 'category' => 'General',
            'title' => 'Client Visible MOM', 'content' => 'Public update for client.', 'is_client_visible' => true,
        ]);
        $internalDisc = Discussion::query()->create([
            'project_id' => $sharedProj->id, 'author_id' => $owner->id, 'category' => 'General',
            'title' => 'Internal Performance Warning', 'content' => 'Confidential HR warning.', 'is_client_visible' => false,
        ]);
        DiscussionComment::query()->create(['discussion_id' => $internalDisc->id, 'author_id' => $owner->id, 'content' => 'Confidential HR reply']);

        $publicTask = Task::query()->create([
            'project_id' => $sharedProj->id, 'title' => 'Client Deliverable Item', 'list_name' => 'Client Checklist',
            'status' => 'TODO', 'created_by' => $owner->id, 'is_client_visible' => true,
        ]);
        $internalTask = Task::query()->create([
            'project_id' => $sharedProj->id, 'title' => 'Internal Code Review', 'list_name' => 'Internal Dependency',
            'status' => 'TODO', 'created_by' => $owner->id, 'is_client_visible' => false,
        ]);

        $publicDoc = Document::query()->create([
            'project_id' => $sharedProj->id, 'title' => 'Shared Proposal.pdf', 'content' => 'Proposal',
            'author_id' => $owner->id, 'is_client_visible' => true,
        ]);
        $internalDoc = Document::query()->create([
            'project_id' => $sharedProj->id, 'title' => 'Internal CM Folder', 'content' => 'Internal process',
            'author_id' => $owner->id, 'is_client_visible' => false,
        ]);

        ChatMessage::query()->create([
            'project_id' => $sharedProj->id, 'organization_id' => $org->id, 'sender_id' => $staffShared->id,
            'content' => '<b>Internal Dev Chat</b> secret API notes', 'type' => 'project',
        ]);

        Checkin::query()->create([
            'project_id' => $sharedProj->id, 'question' => 'Internal Daily Standup?', 'frequency' => 'daily',
        ]);

        ScheduleEvent::query()->create([
            'organization_id' => $org->id, 'project_id' => $sharedProj->id, 'created_by' => $owner->id,
            'title' => 'Internal Sync Meeting', 'start_date' => now()->addDay()->toDateString(), 'is_private' => true,
        ]);
        ScheduleEvent::query()->create([
            'organization_id' => $org->id, 'project_id' => $sharedProj->id, 'created_by' => $owner->id,
            'title' => 'Client Demo Call', 'start_date' => now()->addDays(2)->toDateString(), 'is_private' => false,
        ]);

        return compact(
            'org', 'owner', 'staffShared', 'staffUnshared', 'otherClient', 'client',
            'sharedProj', 'privateProj', 'publicDisc', 'internalDisc', 'publicTask', 'internalTask', 'publicDoc', 'internalDoc'
        );
    }

    public function test_admin_people_templates_and_enrollment_routes_are_forbidden_for_clients(): void
    {
        $f = $this->seedFixture();
        $session = ['active_org_id' => $f['org']->id];

        $blockedGets = [
            '/adminland',
            '/account',
            '/people',
            '/account/people',
            '/account/administrators',
            '/account/companies',
            '/account/user-groups',
            '/account/categories',
            '/account/retention',
            '/account/custom-tool-names',
            '/account/voice-notes',
            '/account/person-merges',
            '/account/enrollments/new',
            '/account/enrollments/employees/new',
            '/account/enrollments/clients/new',
            '/account/enrollments/accesses/new',
            '/templates',
            '/projects/new',
            '/reports/gauges',
            '/reports/hill-chart',
            '/reports/daylight',
            '/everything/forwards',
            '/everything/checkins',
            '/projects/'.$f['sharedProj']->slug.'/status',
            '/projects/'.$f['sharedProj']->slug.'/gauge/needles',
            '/projects/'.$f['sharedProj']->slug.'/chat',
            '/projects/'.$f['sharedProj']->slug.'/checkins',
            '/projects/'.$f['sharedProj']->slug.'/kanban',
            '/projects/'.$f['sharedProj']->slug.'/email-forwards',
            '/projects/'.$f['privateProj']->slug,
        ];

        foreach ($blockedGets as $url) {
            $this->actingAs($f['client'])->withSession($session)->get($url)->assertStatus(403, "Expected 403 for GET {$url}");
        }

        // Write endpoints must also reject clients
        $this->actingAs($f['client'])->withSession($session)->post('/projects', ['name' => 'Sneaky'])->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)->put('/projects/'.$f['sharedProj']->slug, ['name' => 'Hacked'])->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)->post('/projects/'.$f['sharedProj']->slug.'/archive')->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)->post('/projects/'.$f['sharedProj']->slug.'/people', ['action' => 'remove', 'user_id' => $f['owner']->id])->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)->post('/reports/lineup/'.$f['sharedProj']->id, ['start_date' => '2026-12-01'])->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)->post('/reports/unassigned/'.$f['publicTask']->id.'/assign', ['assigned_to' => $f['owner']->id])->assertStatus(403);
    }

    public function test_client_visibility_filtering_prevents_internal_leaks_across_project_and_global_pages(): void
    {
        $f = $this->seedFixture();
        $session = ['active_org_id' => $f['org']->id];

        // Dashboard: no HQ worklogs, no private projects, no other client emails, no logo customize tooltip
        $this->actingAs($f['client'])->withSession($session)->get('/dashboard')
            ->assertOk()
            ->assertSee('Shared Client Project')
            ->assertDontSee('Internal Secret HQ')
            ->assertDontSee('Worklog 30/10/2026')
            ->assertDontSee('manjot@cloud9game.com')
            ->assertDontSee('shachisheh@gmail.com')
            ->assertDontSee('Click to customize workspace logo');

        // Project show: only client-visible tools & items; no Campfire, Check-ins, Move the needle, Add a tool, or unshared mention names
        $this->actingAs($f['client'])->withSession($session)->get('/projects/'.$f['sharedProj']->slug)
            ->assertOk()
            ->assertSee('Client Visible MOM')
            ->assertDontSee('Internal Performance Warning')
            ->assertDontSee('Internal Dev Chat')
            ->assertDontSee('title="Move the needle"', false)
            ->assertDontSee('>Move the needle<', false)
            ->assertDontSee('title="Add a tool"', false)
            ->assertDontSee('Nirdesh Verma')
            ->assertDontSee('Gaurav Khulbey');

        // Direct internal discussion/task access blocked
        $this->actingAs($f['client'])->withSession($session)
            ->get('/projects/'.$f['sharedProj']->slug.'/discussions/'.$f['internalDisc']->slug)->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)
            ->get('/projects/'.$f['sharedProj']->slug.'/tasks/'.$f['internalTask']->slug)->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)
            ->put('/projects/'.$f['sharedProj']->slug.'/discussions/'.$f['publicDisc']->slug, ['title' => 'Overwrite', 'content' => 'Nope'])->assertStatus(403);

        // Message Board, To-dos, Docs, Schedule filtered strictly
        $this->actingAs($f['client'])->withSession($session)->get('/projects/'.$f['sharedProj']->slug.'/discussions')
            ->assertOk()->assertSee('Client Visible MOM')->assertDontSee('Internal Performance Warning');
        $this->actingAs($f['client'])->withSession($session)->get('/projects/'.$f['sharedProj']->slug.'/tasks')
            ->assertOk()->assertSee('Client Deliverable Item')->assertDontSee('Internal Code Review');
        $this->actingAs($f['client'])->withSession($session)->get('/projects/'.$f['sharedProj']->slug.'/docs')
            ->assertOk()->assertSee('Shared Proposal.pdf')->assertDontSee('Internal CM Folder');
        $this->actingAs($f['client'])->withSession($session)->followingRedirects()
            ->get('/projects/'.$f['sharedProj']->slug.'/docs?folder='.urlencode('Project Planning (PP)'))->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)->followingRedirects()
            ->get('/projects/'.$f['sharedProj']->slug.'/docs?folder='.urlencode('Configuration Management (CM)'))->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)->get('/projects/'.$f['sharedProj']->slug.'/schedule')
            ->assertOk()->assertSee('Client Demo Call')->assertDontSee('Internal Sync Meeting');

        // Message detail hides Edit / Close comments / Spotlight on another user's post and uses real project subscribers
        $this->actingAs($f['client'])->withSession($session)
            ->get('/projects/'.$f['sharedProj']->slug.'/discussions/'.$f['publicDisc']->slug)
            ->assertOk()
            ->assertSee('Client Visible MOM')
            ->assertSee('Notified 3 people')
            ->assertSee('window.__bcDiscSubscribers', false)
            ->assertDontSee('|| [{"id"', false)
            ->assertDontSee('Pawandeep Kaur')
            ->assertDontSee('Prashant')
            ->assertDontSee('Spotlight on project page')
            ->assertDontSee('Close comments');

        // Project people is read-only: no emails, no Remove, no Invite, no Work with clients toggle, no internal Owner/Admin badges
        $this->actingAs($f['client'])->withSession($session)
            ->get('/projects/'.$f['sharedProj']->slug.'/people')
            ->assertOk()
            ->assertSee('Shared Dev')
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('Other Client')
            ->assertDontSee('shared@ajath.test')
            ->assertDontSee('switch to All-access')
            ->assertDontSee('Work with clients')
            ->assertDontSee('\u0022roleBadge\u0022:\u0022Owner\u0022', false)
            ->assertDontSee('\u0022roleBadge\u0022:\u0022Admin\u0022', false);

        // Global Pings, Activity, Reports, Search scoped strictly to shared projects/people, zero emails
        $this->actingAs($f['client'])->withSession($session)->get('/pings')
            ->assertOk()->assertSee('Shared Dev')->assertDontSee('Hidden Staff')->assertDontSee('Other Client');
        $this->actingAs($f['client'])->withSession($session)->get('/pings/'.$f['staffUnshared']->slug)->assertStatus(403);
        $this->actingAs($f['client'])->withSession($session)->post('/pings/'.$f['staffUnshared']->slug, ['content' => 'hi'])->assertStatus(403);

        $this->actingAs($f['client'])->withSession($session)->get('/activity/all')
            ->assertOk()
            ->assertSee('Shared Client Project')
            ->assertDontSee('Internal Secret HQ')
            ->assertDontSee('Internal Performance Warning')
            ->assertDontSee('Hidden Staff');

        $this->actingAs($f['client'])->withSession($session)->get('/reports')
            ->assertOk()
            ->assertSee('Upcoming Dates')
            ->assertDontSee('The Lineup')
            ->assertDontSee('Mission Control (Gauges)')
            ->assertDontSee('Hilltop View')
            ->assertDontSee('Daylight');

        $this->actingAs($f['client'])->withSession($session)->get('/reports/assignments')
            ->assertOk()
            ->assertSee('Shared Dev')
            ->assertDontSee('Hidden Staff')
            ->assertDontSee('shared@ajath.test');
        $this->actingAs($f['client'])->withSession($session)->get('/reports/assignments?person_id='.$f['staffUnshared']->id)->assertStatus(403);

        $this->actingAs($f['client'])->withSession($session)->get('/search?q=Hidden')
            ->assertOk()->assertDontSee('Hidden Staff')->assertDontSee('hidden@ajath.test');
        $this->actingAs($f['client'])->withSession($session)->get('/search?q=Shared')
            ->assertOk()->assertSee('Shared Dev')->assertDontSee('shared@ajath.test');

        $this->actingAs($f['client'])->withSession($session)->get('/everything')
            ->assertOk();
        $this->actingAs($f['client'])->withSession($session)->get('/everything/messages')
            ->assertOk()->assertSee('Client Visible MOM')->assertDontSee('Internal Performance Warning');

        // My Profile shows Client (not Owner) and no HQ docs link; My Settings hides Adminland & Templates
        $this->actingAs($f['client'])->withSession($session)->get('/my/profile')
            ->assertOk()->assertSee('Client')->assertDontSee('>Owner<', false);
        $this->actingAs($f['client'])->withSession($session)->get('/my/settings')
            ->assertOk()
            ->assertDontSee('Adminland')
            ->assertDontSee('Templates')
            ->assertDontSee('6 devices set up')
            ->assertDontSee('iPad Pro (12.9-inch)');
        $this->actingAs($f['client'])->withSession($session)->get('/tickets')
            ->assertOk()->assertSee('Client Support Tickets')->assertDontSee('Ask Maya HR');

        // Owner still retains full access to Adminland, internal discussions, and Campfire
        $this->actingAs($f['owner'])->withSession($session)->get('/adminland')->assertOk();
        $this->actingAs($f['owner'])->withSession($session)->get('/projects/'.$f['sharedProj']->slug.'/discussions/'.$f['internalDisc']->slug)->assertOk();
        $this->actingAs($f['owner'])->withSession($session)->get('/projects/'.$f['sharedProj']->slug.'/chat')->assertOk();
    }
}
