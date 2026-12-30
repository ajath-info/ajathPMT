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
}
