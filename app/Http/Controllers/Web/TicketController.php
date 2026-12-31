<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\MayaAgentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TicketController extends Controller
{
    public function index(Request $request, MayaAgentService $maya)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);
        $isFullAccess = \App\Support\WorkspaceAccess::isFullAccessRole($userRole);

        $baseQuery = SupportTicket::where('organization_id', $orgId);
        if ($isClient) {
            $baseQuery->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                    ->orWhere('assigned_to', $user->id);
            });
        }

        // Dashboard KPI metrics (across all visible tickets)
        $allVisible = (clone $baseQuery)->get();
        $stats = [
            'total' => $allVisible->count(),
            'open' => $allVisible->where('status', 'OPEN')->count(),
            'closed' => $allVisible->where('status', 'CLOSED')->count(),
            'hr_acknowledged' => $allVisible->where('hr_acknowledged', true)->count(),
            'pending_hr_ack' => $allVisible->where('status', 'OPEN')->where('hr_acknowledged', false)->count(),
            'assigned_to_me' => $allVisible->where('status', 'OPEN')->where('assigned_to', $user->id)->count(),
            'unassigned_open' => $allVisible->where('status', 'OPEN')->whereNull('assigned_to')->count(),
        ];

        // Department breakdown for dashboard cards
        $deptBreakdown = $allVisible->groupBy('department')->map(function ($group, $dept) {
            return [
                'department' => $dept,
                'total' => $group->count(),
                'open' => $group->where('status', 'OPEN')->count(),
                'closed' => $group->where('status', 'CLOSED')->count(),
            ];
        })->sortByDesc('open')->values();

        // Filters
        $statusFilter = strtoupper((string) $request->query('status', 'ALL'));
        $deptFilter = (string) $request->query('department', 'all');
        $assigneeFilter = (string) $request->query('assignee', 'all');
        $priorityFilter = strtoupper((string) $request->query('priority', 'ALL'));
        $ackFilter = (string) $request->query('ack', 'all');
        $search = trim((string) $request->query('q', ''));

        $filteredQuery = (clone $baseQuery)->with(['creator', 'assignee', 'closer', 'project']);

        if (in_array($statusFilter, ['OPEN', 'CLOSED'], true)) {
            $filteredQuery->where('status', $statusFilter);
        }
        if ($deptFilter !== '' && $deptFilter !== 'all') {
            $filteredQuery->where('department', $deptFilter);
        }
        if ($assigneeFilter === 'me') {
            $filteredQuery->where('assigned_to', $user->id);
        } elseif ($assigneeFilter === 'unassigned') {
            $filteredQuery->whereNull('assigned_to');
        } elseif (ctype_digit($assigneeFilter)) {
            $filteredQuery->where('assigned_to', (int) $assigneeFilter);
        }
        if (in_array($priorityFilter, ['LOW', 'MEDIUM', 'HIGH', 'URGENT'], true)) {
            $filteredQuery->where('priority', $priorityFilter);
        }
        if ($ackFilter === 'acked') {
            $filteredQuery->where('hr_acknowledged', true);
        } elseif ($ackFilter === 'pending') {
            $filteredQuery->where('hr_acknowledged', false);
        }
        if ($search !== '') {
            $filteredQuery->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tickets = $filteredQuery
            ->orderByRaw("CASE WHEN status = 'OPEN' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        // Assignable team members (staff only for internal; hidden from clients)
        $teamMembers = collect();
        if (!$isClient) {
            $memberIds = OrganizationMember::where('organization_id', $orgId)
                ->where('role', '!=', 'CLIENT')
                ->pluck('user_id');
            if (!$isFullAccess) {
                $visibleIds = \App\Support\WorkspaceAccess::visibleUserIds($orgId, $user, true);
                $memberIds = $memberIds->filter(fn ($id) => in_array((int) $id, $visibleIds, true))->values();
            }
            $teamMembers = User::whereIn('id', $memberIds)->orderBy('name')->get($isFullAccess ? ['id', 'name', 'email'] : ['id', 'name', 'email_verified_at']);
            if (!$isFullAccess) {
                $teamMembers = \App\Support\WorkspaceAccess::dedupePeople($teamMembers);
            }
        }

        $projectsQuery = Project::where('organization_id', $orgId)
            ->where('status', 'ACTIVE')
            ->whereNotIn('id', \App\Support\WorkspaceAccess::EXCLUDED_SEED_PROJECT_IDS);
        if (!$isFullAccess) {
            $projectsQuery->whereHas('members', fn ($sq) => $sq->where('user_id', $user->id));
        }
        $projects = $projectsQuery->orderBy('name')->get(['id', 'name']);

        $mayaAgents = $maya->getAgentsForOrg($orgId, $isClient);
        $agentMap = collect($mayaAgents)->keyBy('slug')->all();

        if ($request->wantsJson()) {
            return response()->json([
                'stats' => $stats,
                'tickets' => $tickets->take(20)->map(fn ($t) => $this->serializeTicket($t, $agentMap))->values(),
            ]);
        }

        return view('tickets.index', compact(
            'tickets',
            'stats',
            'deptBreakdown',
            'teamMembers',
            'projects',
            'mayaAgents',
            'agentMap',
            'isClient',
            'isFullAccess',
            'statusFilter',
            'deptFilter',
            'assigneeFilter',
            'priorityFilter',
            'ackFilter',
            'search'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        $isClient = \App\Support\WorkspaceAccess::isClientRole($userRole);

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'description' => 'nullable|string|max:4000',
            'department' => 'nullable|string|max:60',
            'priority' => 'nullable|in:LOW,MEDIUM,HIGH,URGENT',
            'project_id' => 'nullable|integer',
            'assigned_to' => 'nullable|integer',
            'assigned_agent' => 'nullable|string|max:60',
            'auto_hr_ack' => 'nullable|boolean',
        ]);

        $dept = $isClient ? 'client' : trim((string) ($validated['department'] ?? 'hr'));
        if ($dept === '') {
            $dept = $isClient ? 'client' : 'hr';
        }

        $priority = strtoupper((string) ($validated['priority'] ?? 'MEDIUM'));
        $assignedTo = !$isClient && !empty($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;
        $assignedAgent = trim((string) ($validated['assigned_agent'] ?? $dept));
        $ticketNumber = SupportTicket::nextTicketNumber();

        $autoHrAck = $request->has('auto_hr_ack')
            ? $request->boolean('auto_hr_ack')
            : ($dept === 'hr');

        $hrAckNote = null;
        if ($autoHrAck) {
            $hrAckNote = "Acknowledged by Maya · HR Agent ({$ticketNumber}). Your request has been logged and routed for prompt review.";
        }

        $ticket = SupportTicket::create([
            'ticket_number' => $ticketNumber,
            'organization_id' => $orgId,
            'project_id' => !empty($validated['project_id']) ? (int) $validated['project_id'] : null,
            'subject' => trim($validated['subject']),
            'description' => isset($validated['description']) ? trim((string) $validated['description']) : null,
            'department' => $dept,
            'priority' => $priority,
            'status' => 'OPEN',
            'created_by' => $user->id,
            'assigned_to' => $assignedTo,
            'assigned_agent' => $assignedAgent !== '' ? $assignedAgent : $dept,
            'hr_acknowledged' => $autoHrAck,
            'hr_acknowledged_at' => $autoHrAck ? now() : null,
            'hr_acknowledged_by' => $autoHrAck ? 'Maya · HR Agent' : null,
            'hr_acknowledgement_note' => $hrAckNote,
        ]);

        $ticket->load(['creator', 'assignee', 'project']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'ticket' => $this->serializeTicket($ticket),
            ], 201);
        }

        return redirect()->route('tickets.index')->with('success', "Ticket {$ticket->ticket_number} created" . ($autoHrAck ? ' and acknowledged by Maya · HR Agent.' : '.'));
    }

    public function assign(Request $request, SupportTicket $ticket)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        if ((int) $ticket->organization_id !== $orgId || \App\Support\WorkspaceAccess::isClientRole($userRole) || $userRole === '') {
            abort(403);
        }

        $validated = $request->validate([
            'assigned_to' => 'nullable|integer',
            'assigned_agent' => 'nullable|string|max:60',
        ]);

        if (array_key_exists('assigned_to', $validated)) {
            $ticket->assigned_to = !empty($validated['assigned_to']) ? (int) $validated['assigned_to'] : null;
        }
        if (array_key_exists('assigned_agent', $validated) && trim((string) $validated['assigned_agent']) !== '') {
            $ticket->assigned_agent = trim((string) $validated['assigned_agent']);
        }
        $ticket->save();
        $ticket->load(['creator', 'assignee']);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'ticket' => $this->serializeTicket($ticket)]);
        }

        $assigneeLabel = $ticket->assignee ? $ticket->assignee->name : 'Unassigned';
        return back()->with('success', "Ticket {$ticket->ticket_number} assigned to {$assigneeLabel}.");
    }

    public function acknowledgeHr(Request $request, SupportTicket $ticket)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        if ((int) $ticket->organization_id !== $orgId || \App\Support\WorkspaceAccess::isClientRole($userRole) || $userRole === '') {
            abort(403);
        }

        $customNote = trim((string) $request->input('note', ''));
        $ticket->hr_acknowledged = true;
        $ticket->hr_acknowledged_at = now();
        $ticket->hr_acknowledged_by = 'Maya · HR Agent (' . $user->name . ')';
        $ticket->hr_acknowledgement_note = $customNote !== ''
            ? $customNote
            : "Acknowledged by Maya · HR Agent on behalf of {$user->name}. Ticket {$ticket->ticket_number} is confirmed and being tracked.";
        $ticket->save();
        $ticket->load(['creator', 'assignee']);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'ticket' => $this->serializeTicket($ticket)]);
        }

        return back()->with('success', "Ticket {$ticket->ticket_number} acknowledged by Maya · HR Agent.");
    }

    public function close(Request $request, SupportTicket $ticket)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        if ((int) $ticket->organization_id !== $orgId || $userRole === '') {
            abort(403);
        }
        if (\App\Support\WorkspaceAccess::isClientRole($userRole) && (int) $ticket->created_by !== (int) $user->id) {
            abort(403);
        }

        $note = trim((string) $request->input('resolution_note', ''));
        $ticket->status = 'CLOSED';
        $ticket->closed_at = now();
        $ticket->closed_by = $user->id;
        if ($note !== '') {
            $ticket->resolution_note = $note;
        }
        $ticket->save();
        $ticket->load(['creator', 'assignee', 'closer']);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'ticket' => $this->serializeTicket($ticket)]);
        }

        return back()->with('success', "Ticket {$ticket->ticket_number} marked as Closed.");
    }

    public function reopen(Request $request, SupportTicket $ticket)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        if ((int) $ticket->organization_id !== $orgId || $userRole === '') {
            abort(403);
        }
        if (\App\Support\WorkspaceAccess::isClientRole($userRole) && (int) $ticket->created_by !== (int) $user->id) {
            abort(403);
        }

        $ticket->status = 'OPEN';
        $ticket->closed_at = null;
        $ticket->closed_by = null;
        $ticket->save();
        $ticket->load(['creator', 'assignee']);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'ticket' => $this->serializeTicket($ticket)]);
        }

        return back()->with('success', "Ticket {$ticket->ticket_number} reopened.");
    }

    public function destroy(Request $request, SupportTicket $ticket)
    {
        $user = Auth::user();
        $orgId = \App\Support\WorkspaceAccess::activeOrgId($user);
        $userRole = \App\Support\WorkspaceAccess::orgRole($user, $orgId);
        $isFullAccess = \App\Support\WorkspaceAccess::isFullAccessRole($userRole);
        if ((int) $ticket->organization_id !== $orgId || (!$isFullAccess && (int) $ticket->created_by !== (int) $user->id)) {
            abort(403);
        }

        $num = $ticket->ticket_number;
        $ticket->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', "Ticket {$num} deleted.");
    }

    private function serializeTicket(SupportTicket $t, array $agentMap = []): array
    {
        $agentSlug = $t->assigned_agent ?: $t->department;
        return [
            'id' => $t->id,
            'ticket_number' => $t->ticket_number,
            'subject' => $t->subject,
            'description' => $t->description,
            'department' => $t->department,
            'priority' => $t->priority,
            'status' => $t->status,
            'creator_name' => $t->creator ? $t->creator->name : 'Unknown',
            'assigned_to' => $t->assigned_to,
            'assignee_name' => $t->assignee ? $t->assignee->name : null,
            'assigned_agent' => $agentSlug,
            'assigned_agent_name' => $agentMap[$agentSlug]['name'] ?? ucfirst(str_replace('-', ' ', (string) $agentSlug)),
            'hr_acknowledged' => (bool) $t->hr_acknowledged,
            'hr_acknowledged_by' => $t->hr_acknowledged_by,
            'hr_acknowledged_at' => $t->hr_acknowledged_at ? $t->hr_acknowledged_at->diffForHumans() : null,
            'hr_acknowledgement_note' => $t->hr_acknowledgement_note,
            'resolution_note' => $t->resolution_note,
            'closed_at' => $t->closed_at ? $t->closed_at->diffForHumans() : null,
            'created_at_human' => $t->created_at ? $t->created_at->diffForHumans() : 'Just now',
        ];
    }
}
