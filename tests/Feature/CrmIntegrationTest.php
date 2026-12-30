<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CrmIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (empty(config('app.key'))) {
            config()->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        }
    }

    private function sign(string $body, string $timestamp, string $secret): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$body, $secret);
    }

    public function test_crm_ping_and_idempotent_lead_to_project_creation(): void
    {
        $secret = Str::random(48);
        config()->set('services.crm.sync_secret', $secret);

        $owner = User::factory()->create(['email' => 'owner@crm.ajath.com']);
        $org = Organization::query()->create([
            'name' => 'Ajath Infotech',
            'slug' => 'ajath-infotech',
            'owner_id' => $owner->id,
        ]);

        // Invalid signature rejected
        $this->getJson('/api/integrations/crm/ping', [
            'X-CRM-Timestamp' => (string) time(),
            'X-CRM-Signature' => 'bad',
        ])->assertStatus(401);

        // Valid ping succeeds
        $ts = (string) time();
        $this->getJson('/api/integrations/crm/ping', [
            'X-CRM-Timestamp' => $ts,
            'X-CRM-Signature' => $this->sign('', $ts, $secret),
        ])->assertOk()->assertJson(['ok' => true, 'organization_id' => $org->id]);

        $leadUuid = (string) Str::uuid();
        $payload = json_encode([
            'lead_uuid' => $leadUuid,
            'project_name' => 'NovaStack Solutions — CRM Project',
            'description' => 'Full enterprise deployment with SSO and WhatsApp API.',
            'client_name' => 'Aarav Singhania',
            'client_company' => 'NovaStack Solutions',
            'client_email' => 'aarav@novastack.io',
            'client_phone' => '+91 9876543210',
            'job_title' => 'CTO',
            'industry' => 'SaaS',
            'city' => 'Bengaluru',
            'country' => 'India',
            'deal_amount' => 1250000,
            'currency' => 'INR',
            'owner_email' => $owner->email,
            'owner_name' => $owner->name,
            'lead_url' => 'https://crm.ajath.com/leads/aarav-singhania-'.$leadUuid,
            'source_status' => 'converted',
        ], JSON_THROW_ON_ERROR);

        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CRM_TIMESTAMP' => $ts,
            'HTTP_X_CRM_SIGNATURE' => $this->sign($payload, $ts, $secret),
        ];

        $createRes = $this->call('POST', '/api/integrations/crm/leads/project', [], [], [], $headers, $payload);
        $createRes->assertStatus(201)->assertJson(['ok' => true, 'created' => true]);

        $projectId = (int) $createRes->json('project_id');
        $this->assertSame(1, Project::query()->where('crm_lead_uuid', $leadUuid)->count());
        $this->assertSame(1, Discussion::query()->where('project_id', $projectId)->count());
        $this->assertSame(3, Task::query()->where('project_id', $projectId)->count());
        $this->assertDatabaseHas('users', ['email' => 'aarav@novastack.io']);
        $this->assertDatabaseHas('organization_members', ['organization_id' => $org->id, 'role' => 'CLIENT']);

        // Second identical call updates instead of duplicating
        $retryRes = $this->call('POST', '/api/integrations/crm/leads/project', [], [], [], $headers, $payload);
        $retryRes->assertOk()->assertJson(['ok' => true, 'created' => false, 'project_id' => (string) $projectId]);
        $this->assertSame(1, Project::query()->where('crm_lead_uuid', $leadUuid)->count());
    }

    public function test_crm_activity_page_is_admin_only(): void
    {
        $secret = Str::random(48);
        config()->set('services.crm.sync_secret', $secret);
        config()->set('services.crm.portal_url', 'https://crm.ajath.com');

        \Illuminate\Support\Facades\Http::fake([
            'https://crm.ajath.com/api/integrations/workspace/activity' => \Illuminate\Support\Facades\Http::response([
                'ok' => true,
                'summary' => ['synced_leads_count' => 1, 'pending_approvals_count' => 1, 'approved_approvals_count' => 1, 'total_approved_billing' => 50000, 'total_paid_revenue' => 25000, 'total_outstanding' => 25000],
                'approvals' => [['module' => 'invoice', 'title' => 'Invoice Approval: INV-2026-0001', 'amount' => 50000, 'status' => 'approved', 'requested_by' => 'Ananya', 'approved_by' => 'Shachish Sneh', 'approved_by_email' => 'admin@crm.ajath.com', 'decided_at' => now()->toIso8601String(), 'crm_url' => 'https://crm.ajath.com/approvals']],
                'invoices' => [],
                'quotes' => [],
                'synced_leads' => [],
                'audit_logs' => [],
            ], 200),
        ]);

        $owner = User::factory()->create();
        $member = User::factory()->create();
        $client = User::factory()->create();
        $org = Organization::query()->create(['name' => 'Ajath Infotech', 'slug' => 'ajath-infotech', 'owner_id' => $owner->id]);
        \App\Models\OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $owner->id, 'role' => 'OWNER']);
        \App\Models\OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $member->id, 'role' => 'MEMBER']);
        \App\Models\OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $client->id, 'role' => 'CLIENT']);

        // Members & clients MUST receive 403
        $this->actingAs($member)->withSession(['active_org_id' => $org->id])->get('/crm-activity')->assertStatus(403);
        $this->actingAs($client)->withSession(['active_org_id' => $org->id])->get('/crm-activity')->assertStatus(403);

        // Owner/Admin sees approvals and who approved them
        $this->actingAs($owner)->withSession(['active_org_id' => $org->id])->get('/crm-activity')
            ->assertOk()
            ->assertSee('CRM Activity & Billing Approvals')
            ->assertSee('Shachish Sneh')
            ->assertSee('Invoice Approval: INV-2026-0001');
    }
}
