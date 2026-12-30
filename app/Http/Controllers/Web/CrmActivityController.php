<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class CrmActivityController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $org = Organization::find($orgId) ?? Organization::firstOrFail();

        $role = strtoupper((string) OrganizationMember::where('organization_id', $org->id)
            ->where('user_id', $user->id)
            ->value('role'));

        if (! in_array($role, ['OWNER', 'ADMIN'], true)) {
            abort(403, 'CRM Activity & Billing Approvals are restricted to Workspace Owners and Administrators.');
        }

        $crmUrl = rtrim((string) config('services.crm.portal_url', 'https://crm.ajath.com'), '/');
        $secret = trim((string) config('services.crm.sync_secret', ''));

        $crmData = null;
        $crmError = null;

        if ($secret === '') {
            $crmError = 'CRM_SYNC_SECRET is not configured on Workspace.';
        } else {
            $ts = (string) time();
            $sig = hash_hmac('sha256', $ts.'.', $secret);
            try {
                $resp = Http::withHeaders([
                    'X-CRM-Timestamp' => $ts,
                    'X-CRM-Signature' => $sig,
                    'Accept' => 'application/json',
                ])->timeout(12)->get($crmUrl.'/api/integrations/workspace/activity');

                if ($resp->successful()) {
                    $crmData = (array) $resp->json();
                } else {
                    $crmError = 'CRM returned HTTP '.$resp->status().': '.((string) ($resp->json('message') ?? 'Unable to fetch CRM activity.'));
                }
            } catch (Throwable $e) {
                $crmError = 'Unable to reach Ajath CRM: '.$e->getMessage();
            }
        }

        $workspaceProjects = Project::query()
            ->where('organization_id', $org->id)
            ->whereNotNull('crm_lead_uuid')
            ->latest()
            ->get();

        return view('crm.activity', [
            'org' => $org,
            'crmUrl' => $crmUrl,
            'crmData' => $crmData,
            'crmError' => $crmError,
            'workspaceProjects' => $workspaceProjects,
        ]);
    }
}
