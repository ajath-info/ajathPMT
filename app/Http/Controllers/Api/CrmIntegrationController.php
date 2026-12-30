<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\ProjectDoor;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CrmIntegrationController extends Controller
{
    private function verifyRequest(Request $request): ?JsonResponse
    {
        $secret = trim((string) config('services.crm.sync_secret', ''));
        if ($secret === '') {
            return response()->json(['ok' => false, 'message' => 'CRM sync secret not configured.'], 503);
        }

        $timestamp = (string) $request->header('X-CRM-Timestamp', '');
        $signature = (string) $request->header('X-CRM-Signature', '');

        if ($timestamp === '' || $signature === '' || ! ctype_digit($timestamp)) {
            return response()->json(['ok' => false, 'message' => 'Missing CRM signature headers.'], 401);
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return response()->json(['ok' => false, 'message' => 'Request timestamp expired.'], 401);
        }

        $rawBody = $request->isMethod('GET') ? '' : (string) $request->getContent();
        $expected = hash_hmac('sha256', $timestamp.'.'.$rawBody, $secret);
        if (! hash_equals($expected, $signature)) {
            return response()->json(['ok' => false, 'message' => 'Invalid CRM signature.'], 401);
        }

        return null;
    }

    private function resolveOrganization(?int $requestedOrgId = null): Organization
    {
        if ($requestedOrgId) {
            $found = Organization::query()->find($requestedOrgId);
            if ($found) {
                return $found;
            }
        }

        $defaultId = config('services.crm.default_org_id');
        if ($defaultId) {
            $found = Organization::query()->find((int) $defaultId);
            if ($found) {
                return $found;
            }
        }

        return Organization::query()->orderBy('id')->firstOrFail();
    }

    public function ping(Request $request): JsonResponse
    {
        if ($err = $this->verifyRequest($request)) {
            return $err;
        }

        $org = $this->resolveOrganization();

        return response()->json([
            'ok' => true,
            'app' => 'ajathPMT',
            'organization_id' => $org->id,
            'organization_name' => $org->name,
            'projects_count' => Project::query()->where('organization_id', $org->id)->count(),
        ]);
    }

    public function upsertProjectFromLead(Request $request): JsonResponse
    {
        if ($err = $this->verifyRequest($request)) {
            return $err;
        }

        $data = $request->validate([
            'lead_uuid' => ['required', 'string', 'max:80'],
            'project_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'client_name' => ['required', 'string', 'max:190'],
            'client_company' => ['nullable', 'string', 'max:190'],
            'client_email' => ['nullable', 'email', 'max:190'],
            'client_phone' => ['nullable', 'string', 'max:60'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'industry' => ['nullable', 'string', 'max:120'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'deal_amount' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'closing_date' => ['nullable', 'date'],
            'owner_email' => ['nullable', 'email', 'max:190'],
            'owner_name' => ['nullable', 'string', 'max:190'],
            'lead_url' => ['nullable', 'url', 'max:500'],
            'source_status' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
            'organization_id' => ['nullable', 'integer'],
        ]);

        $org = $this->resolveOrganization($data['organization_id'] ?? null);
        $baseUrl = rtrim((string) config('app.url', 'https://workspace.ajath.com'), '/');

        $result = DB::transaction(function () use ($data, $org, $baseUrl): array {
            $owner = ! empty($data['owner_email'])
                ? User::query()->where('email', $data['owner_email'])->first()
                : null;
            $creatorId = $owner?->id ?? $org->owner_id;

            $existing = Project::query()->where('crm_lead_uuid', $data['lead_uuid'])->first();
            $subtitle = trim((string) ($data['client_company'] ?: $data['client_name']));
            $summaryLines = array_filter([
                'Client: '.$data['client_name'].(! empty($data['job_title']) ? " ({$data['job_title']})" : ''),
                ! empty($data['client_company']) ? 'Company: '.$data['client_company'] : null,
                ! empty($data['client_email']) ? 'Email: '.$data['client_email'] : null,
                ! empty($data['client_phone']) ? 'Phone: '.$data['client_phone'] : null,
                ! empty($data['industry']) ? 'Industry: '.$data['industry'] : null,
                ! empty($data['city']) || ! empty($data['country']) ? 'Location: '.trim(($data['city'] ?? '').', '.($data['country'] ?? ''), ', ') : null,
                ! empty($data['deal_amount']) ? 'Value: '.($data['currency'] ?? 'INR').' '.number_format((float) $data['deal_amount'], 2) : null,
                ! empty($data['source_status']) ? 'CRM Status: '.ucfirst(str_replace('_', ' ', $data['source_status'])) : null,
                ! empty($data['lead_url']) ? 'CRM Lead: '.$data['lead_url'] : null,
            ]);

            $fullDescription = trim(implode("\n", $summaryLines).(! empty($data['description']) ? "\n\nProject Details:\n".$data['description'] : ''));

            if ($existing) {
                $existing->update([
                    'description' => $fullDescription,
                    'client_subtitle' => mb_substr($subtitle, 0, 255),
                    'end_date' => $data['closing_date'] ?? $existing->end_date,
                    'crm_payload' => $data,
                ]);

                $slug = $existing->slug ?: (string) $existing->id;

                return [
                    'created' => false,
                    'project' => $existing->fresh(),
                    'client_user' => ! empty($data['client_email']) ? User::query()->where('email', $data['client_email'])->first() : null,
                    'url' => "{$baseUrl}/projects/{$slug}",
                ];
            }

            $project = Project::query()->create([
                'organization_id' => $org->id,
                'name' => mb_substr($data['project_name'], 0, 255),
                'description' => $fullDescription,
                'cover_url' => null,
                'color_theme' => 'blue',
                'is_pinned' => false,
                'client_subtitle' => mb_substr($subtitle, 0, 255),
                'badge_text' => 'CRM Lead',
                'status' => 'ACTIVE',
                'visibility' => 'ORGANIZATION',
                'start_date' => now()->toDateString(),
                'end_date' => $data['closing_date'] ?? now()->addDays(30)->toDateString(),
                'created_by' => $creatorId,
                'crm_lead_uuid' => $data['lead_uuid'],
                'crm_source' => 'ajath-crm',
                'crm_payload' => $data,
            ]);

            // Add creator & org owner as project leads
            ProjectMember::query()->firstOrCreate(
                ['project_id' => $project->id, 'user_id' => $creatorId],
                ['role' => 'PROJECT_LEAD']
            );
            if ($org->owner_id && (int) $org->owner_id !== (int) $creatorId) {
                ProjectMember::query()->firstOrCreate(
                    ['project_id' => $project->id, 'user_id' => $org->owner_id],
                    ['role' => 'PROJECT_LEAD']
                );
            }

            // Upsert client account safely (never downgrade existing team/admin roles!)
            $clientUser = null;
            if (! empty($data['client_email'])) {
                $clientUser = User::query()->where('email', $data['client_email'])->first();
                if (! $clientUser) {
                    $clientUser = User::query()->create([
                        'name' => $data['client_name'],
                        'email' => $data['client_email'],
                        'password' => Hash::make(Str::random(32)),
                        'job_title' => $data['job_title'] ?: 'Client',
                        'bio' => trim(($data['client_company'] ?? '').(! empty($data['client_phone']) ? ' • '.$data['client_phone'] : '')),
                    ]);
                }

                $existingMembership = OrganizationMember::query()
                    ->where('organization_id', $org->id)
                    ->where('user_id', $clientUser->id)
                    ->first();

                if (! $existingMembership) {
                    OrganizationMember::query()->create([
                        'organization_id' => $org->id,
                        'user_id' => $clientUser->id,
                        'role' => 'CLIENT',
                        'client_company' => $data['client_company'] ?: $data['client_name'],
                    ]);
                }

                ProjectMember::query()->firstOrCreate(
                    ['project_id' => $project->id, 'user_id' => $clientUser->id],
                    ['role' => 'PROJECT_CLIENT']
                );
            }

            // Link back to CRM Lead via Project Door
            if (! empty($data['lead_url']) && Schema::hasTable('project_doors')) {
                ProjectDoor::query()->create([
                    'project_id' => $project->id,
                    'title' => 'Open in Ajath CRM',
                    'url' => $data['lead_url'],
                    'service_name' => 'Ajath CRM',
                    'description' => 'Source CRM lead record for '.$data['client_name'],
                    'created_by' => $creatorId,
                ]);
            }

            // Kickoff Message Board brief with full client & project details
            if (Schema::hasTable('discussions')) {
                $briefBody = implode("\n", array_filter([
                    'Automatically created from Ajath CRM when lead was completed/converted.',
                    '',
                    '--- Client Details ---',
                    'Name: '.$data['client_name'],
                    ! empty($data['client_company']) ? 'Company: '.$data['client_company'] : null,
                    ! empty($data['job_title']) ? 'Designation: '.$data['job_title'] : null,
                    ! empty($data['client_email']) ? 'Email: '.$data['client_email'] : null,
                    ! empty($data['client_phone']) ? 'Phone: '.$data['client_phone'] : null,
                    ! empty($data['industry']) ? 'Industry: '.$data['industry'] : null,
                    ! empty($data['city']) || ! empty($data['country']) ? 'Location: '.trim(($data['city'] ?? '').', '.($data['country'] ?? ''), ', ') : null,
                    '',
                    '--- Project Details ---',
                    'Project: '.$project->name,
                    ! empty($data['deal_amount']) ? 'Budget / Deal Value: '.($data['currency'] ?? 'INR').' '.number_format((float) $data['deal_amount'], 2) : null,
                    ! empty($data['closing_date']) ? 'Target Closing / Delivery: '.$data['closing_date'] : null,
                    ! empty($data['owner_name']) ? 'CRM Owner: '.$data['owner_name'] : null,
                    ! empty($data['description']) ? "\nScope & Requirements:\n".$data['description'] : null,
                    ! empty($data['notes']) ? "\nCRM Notes Summary:\n".$data['notes'] : null,
                    ! empty($data['lead_url']) ? "\nSource Lead: ".$data['lead_url'] : null,
                ]));

                Discussion::query()->create([
                    'project_id' => $project->id,
                    'category' => 'Kickoff',
                    'board_name' => 'Message Board',
                    'title' => 'CRM Project Brief — '.$data['client_name'],
                    'content' => $briefBody,
                    'author_id' => $creatorId,
                    'is_pinned' => true,
                    'is_client_visible' => false,
                ]);
            }

            // Starter kickoff tasks
            if (Schema::hasTable('tasks')) {
                $starterTasks = [
                    'Discovery & requirements confirmation with '.$data['client_name'],
                    'Finalize project plan, milestones & timeline',
                    'Schedule kickoff call with '.($data['client_company'] ?: $data['client_name']),
                ];
                foreach ($starterTasks as $pos => $title) {
                    Task::query()->create([
                        'project_id' => $project->id,
                        'list_name' => 'CRM Kickoff & Onboarding',
                        'title' => $title,
                        'description' => 'Auto-generated from Ajath CRM lead handoff.',
                        'status' => 'TODO',
                        'priority' => $pos === 0 ? 'HIGH' : 'MEDIUM',
                        'due_date' => now()->addDays(2 + ($pos * 2))->toDateString(),
                        'assigned_to' => $creatorId,
                        'created_by' => $creatorId,
                        'position' => $pos + 1,
                        'is_client_visible' => false,
                    ]);
                }
            }

            $slug = $project->slug ?: (string) $project->id;

            return [
                'created' => true,
                'project' => $project->fresh(),
                'client_user' => $clientUser,
                'url' => "{$baseUrl}/projects/{$slug}",
            ];
        });

        /** @var Project $project */
        $project = $result['project'];

        return response()->json([
            'ok' => true,
            'created' => $result['created'],
            'project_id' => (string) $project->id,
            'project_slug' => $project->slug,
            'project_name' => $project->name,
            'project_url' => $result['url'],
            'client_user_id' => $result['client_user']?->id ? (string) $result['client_user']->id : null,
            'client_email' => $result['client_user']?->email,
        ], $result['created'] ? 201 : 200);
    }
}
