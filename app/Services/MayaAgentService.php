<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Project;
use App\Models\SupportTicket;
use App\Models\Task;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class MayaAgentService
{
    public function builtInAgents(): array
    {
        return [
            [
                'slug' => 'hr',
                'name' => 'HR Support',
                'short' => 'HR',
                'category' => 'Support',
                'color' => '#f26b4e',
                'client_visible' => false,
                'builtin' => true,
                'tagline' => 'Leave, Out of Office, payroll, onboarding & HR policies',
                'system_role' => 'Ajath HR & People Operations Specialist. Help staff with leave/Out of Office, payroll & reimbursements, onboarding, attendance/worklogs, HR policies, and team directory.',
                'quick_replies' => ['Leave & Out of Office', 'Payroll & HR policy', 'Onboarding & team access', 'Team directory'],
            ],
            [
                'slug' => 'client',
                'name' => 'Client Support',
                'short' => 'CS',
                'category' => 'Support',
                'color' => '#1b74d8',
                'client_visible' => true,
                'builtin' => true,
                'tagline' => 'Project updates, GST invoices, deliverables & escalations',
                'system_role' => 'Ajath Client Support Specialist. Help clients and account leads with project progress, milestones, GST invoices/BillBook, client visibility, approvals, and escalations.',
                'quick_replies' => ['Project status & deliverables', 'Invoices & GST billing', 'Client access & visibility', 'Report an issue / escalate'],
            ],
            [
                'slug' => 'project-manager',
                'name' => 'Project Manager',
                'short' => 'PM',
                'category' => 'Delivery',
                'color' => '#0d9488',
                'client_visible' => false,
                'builtin' => true,
                'tagline' => 'Sprint planning, task breakdown, milestones & risk tracking',
                'system_role' => 'Senior Technical Project Manager. Produce actionable sprint plans, WBS/task breakdowns, milestone timelines, blocker/risk mitigations, and crisp executive/client status summaries.',
                'quick_replies' => ['Sprint plan & task breakdown', 'Overdue & unassigned risks', 'Client status report template', 'Milestone & release checklist'],
            ],
            [
                'slug' => 'ui-ux-designer',
                'name' => 'UI/UX Designer',
                'short' => 'UX',
                'category' => 'Design',
                'color' => '#9333ea',
                'client_visible' => false,
                'builtin' => true,
                'tagline' => 'User flows, wireframes, design systems & UX audits',
                'system_role' => 'Lead Product UI/UX Designer. Create user journeys, screen-by-screen wireframe specs, responsive & dark-mode design tokens, WCAG accessibility checks, and developer handoff checklists.',
                'quick_replies' => ['Design critique & UX audit', 'Dark mode & contrast checklist', 'Mobile responsive flow spec', 'Figma-to-dev handoff checklist'],
            ],
            [
                'slug' => 'ios-developer',
                'name' => 'iOS Developer',
                'short' => 'iOS',
                'category' => 'Engineering',
                'color' => '#2563eb',
                'client_visible' => false,
                'builtin' => true,
                'tagline' => 'Swift, SwiftUI, UIKit, Firebase & App Store releases',
                'system_role' => 'Senior iOS Engineer (Swift, SwiftUI, UIKit, Combine/async-await, CoreData, Push Notifications, Firebase, App Store Connect). Provide clean Swift patterns, crash/build debugging, and App Store review checklists.',
                'quick_replies' => ['SwiftUI architecture & state', 'App Store Connect submission checklist', 'APNs & Firebase push setup', 'iOS crash & memory debugging'],
            ],
            [
                'slug' => 'android-developer',
                'name' => 'Android Developer',
                'short' => 'AND',
                'category' => 'Engineering',
                'color' => '#16a34a',
                'client_visible' => false,
                'builtin' => true,
                'tagline' => 'Kotlin, Jetpack Compose, Gradle & Play Store releases',
                'system_role' => 'Senior Android Engineer (Kotlin, Jetpack Compose, MVVM, Coroutines/Flow, Room, Retrofit, Hilt, FCM, Google Play Console). Provide clean Kotlin guidance, Gradle fixes, and Play Store compliance checklists.',
                'quick_replies' => ['Jetpack Compose MVVM guide', 'Google Play release checklist', 'FCM & deep linking setup', 'Gradle & ProGuard debugging'],
            ],
            [
                'slug' => 'backend-developer',
                'name' => 'Backend Developer',
                'short' => 'BE',
                'category' => 'Engineering',
                'color' => '#d97706',
                'client_visible' => false,
                'builtin' => true,
                'tagline' => 'Laravel, Node, REST APIs, MySQL optimization & security',
                'system_role' => 'Senior Backend Architect (PHP/Laravel, Node.js, REST/GraphQL APIs, MySQL/PostgreSQL indexing, Sanctum/OAuth/Firebase Auth, queues, caching, OWASP security). Provide concrete schema, API, and security solutions.',
                'quick_replies' => ['REST API & auth best practices', 'MySQL schema & query tuning', 'Laravel performance & caching', 'Security & CSRF/OAuth review'],
            ],
            [
                'slug' => 'qa',
                'name' => 'QA Engineer',
                'short' => 'QA',
                'category' => 'Quality',
                'color' => '#dc2626',
                'client_visible' => false,
                'builtin' => true,
                'tagline' => 'Test plans, edge cases, regression & bug report templates',
                'system_role' => 'Lead QA Automation & Manual Testing Engineer. Write structured test plans, edge-case test matrices, API/UI/mobile regression checklists, and clear severity-tagged bug reports.',
                'quick_replies' => ['Generate QA test plan', 'Pre-release regression checklist', 'Structured bug report template', 'API & cross-browser checks'],
            ],
            [
                'slug' => 'devops',
                'name' => 'DevOps Engineer',
                'short' => 'OPS',
                'category' => 'Infrastructure',
                'color' => '#4f46e5',
                'client_visible' => false,
                'builtin' => true,
                'tagline' => 'CI/CD, cPanel/Linux, Git deploys, SSL/DNS & rollbacks',
                'system_role' => 'Senior DevOps & SRE Engineer (GitHub Actions, cPanel/Apache/Nginx, Docker, Linux, SSL/TLS, DNS, MySQL backups, zero-downtime deploys & rollback plans). Give safe, copy-paste-ready runbooks.',
                'quick_replies' => ['Zero-downtime deploy checklist', 'cPanel / Git pull runbook', 'SSL, DNS & server hardening', 'DB backup & rollback plan'],
            ],
        ];
    }

    public function getAgentsForOrg(int $orgId, bool $isClient = false): array
    {
        $agents = $this->builtInAgents();
        $custom = $this->loadCustomAgents($orgId);
        $merged = array_merge($agents, $custom);

        if ($isClient) {
            return array_values(array_filter($merged, fn ($a) => !empty($a['client_visible'])));
        }

        return array_values($merged);
    }

    public function findAgent(int $orgId, string $slug, bool $isClient = false): array
    {
        $agents = $this->getAgentsForOrg($orgId, $isClient);
        $normalized = Str::slug($slug);

        // Aliases for convenience
        $aliases = [
            'pm' => 'project-manager',
            'project-management' => 'project-manager',
            'ui-ux' => 'ui-ux-designer',
            'uiux' => 'ui-ux-designer',
            'designer' => 'ui-ux-designer',
            'ios' => 'ios-developer',
            'android' => 'android-developer',
            'backend' => 'backend-developer',
            'qa-engineer' => 'qa',
            'tester' => 'qa',
            'devops-engineer' => 'devops',
            'hr-support' => 'hr',
            'client-support' => 'client',
        ];
        $target = $aliases[$normalized] ?? $normalized;

        foreach ($agents as $agent) {
            if ($agent['slug'] === $target) {
                return $agent;
            }
        }

        return $agents[0];
    }

    public function createCustomAgent(int $orgId, string $name, string $tagline = '', string $instructions = '', string $category = 'Custom'): array
    {
        $cleanName = trim(preg_replace('/\s+/', ' ', $name));
        $slug = Str::slug($cleanName);
        if ($slug === '') {
            $slug = 'agent-' . Str::random(5);
        }

        $all = $this->getAgentsForOrg($orgId, false);
        foreach ($all as $existing) {
            if ($existing['slug'] === $slug || strtolower($existing['name']) === strtolower($cleanName)) {
                return ['created' => false, 'agent' => $existing];
            }
        }

        $words = preg_split('/[\s\/\-]+/', $cleanName) ?: [];
        $short = '';
        foreach ($words as $w) {
            if ($w !== '') {
                $short .= strtoupper(substr($w, 0, 1));
            }
            if (strlen($short) >= 3) {
                break;
            }
        }
        if ($short === '') {
            $short = 'AI';
        }

        $palette = ['#0d9488', '#9333ea', '#2563eb', '#16a34a', '#d97706', '#dc2626', '#4f46e5', '#f26b4e'];
        $color = $palette[crc32($slug) % count($palette)];

        $newAgent = [
            'slug' => $slug,
            'name' => $cleanName,
            'short' => $short,
            'category' => trim($category) !== '' ? trim($category) : 'Custom',
            'color' => $color,
            'client_visible' => false,
            'builtin' => false,
            'tagline' => trim($tagline) !== '' ? trim($tagline) : "Specialist AI agent for {$cleanName}",
            'system_role' => trim($instructions) !== '' ? trim($instructions) : "Senior {$cleanName} at Ajath Infotech Pvt Ltd. Provide clear, actionable, expert guidance, checklists, and deliverables tailored to {$cleanName} workflows.",
            'quick_replies' => [
                "{$cleanName} checklist",
                "Best practices for {$cleanName}",
                'Review current project tasks',
                'Create action plan',
            ],
        ];

        $custom = $this->loadCustomAgents($orgId);
        $custom[] = $newAgent;
        $this->saveCustomAgents($orgId, $custom);

        return ['created' => true, 'agent' => $newAgent];
    }

    public function deleteCustomAgent(int $orgId, string $slug): bool
    {
        $custom = $this->loadCustomAgents($orgId);
        $filtered = array_values(array_filter($custom, fn ($a) => ($a['slug'] ?? '') !== $slug));
        if (count($filtered) === count($custom)) {
            return false;
        }
        $this->saveCustomAgents($orgId, $filtered);
        return true;
    }

    public function handleChat(
        $user,
        int $orgId,
        string $userRole,
        string $requestedAgent,
        string $message,
        array $history = []
    ): array {
        $org = Organization::find($orgId);
        $orgName = $org ? $org->name : 'Ajath Infotech Pvt Ltd';
        $isClient = $userRole === 'CLIENT';
        $isFullAccess = in_array($userRole, ['OWNER', 'ADMIN'], true);

        $hrEmail = config('services.maya.hr_email', 'hr@ajath.com');
        $supportEmail = config('services.maya.support_email', 'support@ajath.com');

        $agent = $this->findAgent($orgId, $isClient ? 'client' : $requestedAgent, $isClient);
        $lower = strtolower($message);

        // Accessible projects (strictly scoped for CLIENT & MEMBER users)
        $projectsQuery = Project::where('organization_id', $orgId);
        if (!$isFullAccess) {
            $projectsQuery->whereHas('members', fn ($sq) => $sq->where('user_id', $user->id));
        }
        $accessibleProjects = $projectsQuery->get();
        $activeProjects = $accessibleProjects->where('status', 'ACTIVE');
        $archivedProjects = $accessibleProjects->where('status', 'ARCHIVED');

        $openTaskCount = Task::where('assigned_to', $user->id)->where('status', '!=', 'DONE')->count();
        $doneTaskCount = Task::where('assigned_to', $user->id)->where('status', 'DONE')->count();
        $overdueTaskCount = Task::where('assigned_to', $user->id)
            ->where('status', '!=', 'DONE')
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString())
            ->count();

        $adminNames = OrganizationMember::where('organization_id', $orgId)
            ->whereIn('role', ['OWNER', 'ADMIN'])
            ->with('user:id,name')
            ->get()
            ->pluck('user.name')
            ->filter()
            ->unique()
            ->take(3)
            ->implode(', ');

        if ($message === '') {
            return [
                'agent' => $agent['name'],
                'agent_slug' => $agent['slug'],
                'department' => $agent['slug'],
                'reply' => "Hi {$user->name}! I'm Maya ({$agent['name']}). {$agent['tagline']}. How can I help you today?",
                'quick_replies' => $agent['quick_replies'],
                'llm_connected' => $this->isLlmConfigured(),
            ];
        }

        // Chat command: "create/raise/open ticket for/about/: <subject>"
        if (Schema::hasTable('support_tickets') && preg_match('/\b(create|raise|open|log|submit|new)\s+(a\s+)?(support\s+|hr\s+|client\s+)?ticket\s*(?:for|about|regarding|:|\-)\s*(.+)/i', $message, $tm)) {
            $subject = trim($tm[4], " .\n\r\t\"'");
            if ($subject !== '') {
                $dept = $isClient ? 'client' : ($agent['slug'] ?: 'hr');
                if (!$isClient && stripos($tm[3] ?? '', 'client') !== false) {
                    $dept = 'client';
                } elseif (!$isClient && stripos($tm[3] ?? '', 'hr') !== false) {
                    $dept = 'hr';
                }
                $ticketNum = SupportTicket::nextTicketNumber();
                $autoAck = !$isClient;
                $ticket = SupportTicket::create([
                    'ticket_number' => $ticketNum,
                    'organization_id' => $orgId,
                    'subject' => Str::limit($subject, 240, ''),
                    'description' => "Created via Maya ({$agent['name']}) chat by {$user->name}.",
                    'department' => $dept,
                    'priority' => preg_match('/\b(urgent|asap|critical|emergency)\b/i', $message) ? 'URGENT' : 'MEDIUM',
                    'status' => 'OPEN',
                    'created_by' => $user->id,
                    'assigned_agent' => $dept,
                    'hr_acknowledged' => $autoAck,
                    'hr_acknowledged_at' => $autoAck ? now() : null,
                    'hr_acknowledged_by' => $autoAck ? 'Maya · HR Agent' : null,
                    'hr_acknowledgement_note' => $autoAck ? "Acknowledged by Maya · HR Agent ({$ticketNum}). Ticket logged and ready for assignment." : null,
                ]);

                $reply = "Ticket {$ticket->ticket_number} created and marked OPEN!\n"
                    . "• Subject: {$ticket->subject}\n"
                    . "• Department: " . ($agent['name'] ?? strtoupper($dept)) . " · Priority: {$ticket->priority}\n"
                    . ($autoAck ? "• HR Acknowledgement: ✓ Acknowledged by Maya · HR Agent\n" : '')
                    . "• View, assign, or close it on the Tickets Dashboard: /tickets";

                return [
                    'agent' => $agent['name'],
                    'agent_slug' => $agent['slug'],
                    'department' => $agent['slug'],
                    'reply' => $reply,
                    'quick_replies' => ['Show open & closed tickets', 'Leave & Out of Office', 'Project status & deliverables'],
                    'ticket_created' => $ticket->ticket_number,
                    'llm_connected' => $this->isLlmConfigured(),
                ];
            }
        }

        // Live ticket dashboard summary query
        if (Schema::hasTable('support_tickets') && preg_match('/\b(tickets?\s+(dashboard|status|summary|count|list)|open\s+(and\s+closed\s+)?tickets?|closed\s+tickets?|my\s+tickets?)\b/i', $lower)) {
            $tq = SupportTicket::where('organization_id', $orgId);
            if ($isClient) {
                $tq->where(fn ($q) => $q->where('created_by', $user->id)->orWhere('assigned_to', $user->id));
            }
            $all = $tq->get();
            $open = $all->where('status', 'OPEN')->count();
            $closed = $all->where('status', 'CLOSED')->count();
            $acked = $all->where('hr_acknowledged', true)->count();
            $mine = $all->where('status', 'OPEN')->where('assigned_to', $user->id)->count();

            return [
                'agent' => $agent['name'],
                'agent_slug' => $agent['slug'],
                'department' => $agent['slug'],
                'reply' => "Live Tickets Dashboard Summary ({$orgName}):\n"
                    . "• Open Tickets: {$open} | Closed Tickets: {$closed} | Total: {$all->count()}\n"
                    . "• HR Acknowledged: {$acked} | Assigned to you (Open): {$mine}\n"
                    . "• Open /tickets to create, assign, acknowledge via HR Agent, or close tickets — or type \"create ticket: <subject>\" right here.",
                'quick_replies' => ['Create ticket: Laptop / IT access', 'Create ticket: Leave approval', 'Leave & Out of Office'],
                'llm_connected' => $this->isLlmConfigured(),
            ];
        }

        // Chat command: "create agent(s) for X, Y, Z" (staff/admins only)
        if (!$isClient && preg_match('/\b(create|add|setup|set up|make)\s+(new\s+)?(ai\s+)?agents?\s+(for|named|:)\s*(.+)/i', $message, $m)) {
            $rawList = trim($m[5], " .\n\r\t");
            $parts = preg_split('/\s*(?:,|and|&|\n)\s*/i', $rawList) ?: [];
            $createdNames = [];
            $existingNames = [];
            $lastAgent = $agent;

            foreach ($parts as $part) {
                $part = trim($part, " .-•*\"'");
                if ($part === '' || strlen($part) < 2) {
                    continue;
                }
                // Check aliases against existing agents first
                $matched = $this->matchExistingAgentByName($orgId, $part);
                if ($matched !== null) {
                    $existingNames[] = $matched['name'];
                    $lastAgent = $matched;
                    continue;
                }
                $res = $this->createCustomAgent($orgId, $part);
                $lastAgent = $res['agent'];
                if ($res['created']) {
                    $createdNames[] = $res['agent']['name'];
                } else {
                    $existingNames[] = $res['agent']['name'];
                }
            }

            if (!empty($createdNames) || !empty($existingNames)) {
                $lines = [];
                if (!empty($createdNames)) {
                    $lines[] = 'Created new Maya specialist agent(s): ' . implode(', ', $createdNames) . '.';
                }
                if (!empty($existingNames)) {
                    $lines[] = 'Ready in your Maya Agent Roster: ' . implode(', ', $existingNames) . '.';
                }
                $lines[] = 'Click the agent switcher in the header above (or open /support) to chat with any specialist agent directly.';

                return [
                    'agent' => $lastAgent['name'],
                    'agent_slug' => $lastAgent['slug'],
                    'department' => $lastAgent['slug'],
                    'reply' => implode("\n", $lines),
                    'quick_replies' => $lastAgent['quick_replies'],
                    'agents' => $this->getAgentsForOrg($orgId, false),
                    'llm_connected' => $this->isLlmConfigured(),
                ];
            }
        }

        // Optional live LLM response if MAYA_API_URL / GEMINI_API_KEY / OPENAI_API_KEY is configured in .env
        $llmReply = $this->callExternalLlm(
            $message,
            $agent,
            $user,
            $userRole,
            $orgName,
            $activeProjects->pluck('name')->take(6)->values()->all(),
            $openTaskCount,
            $doneTaskCount,
            $overdueTaskCount,
            $hrEmail,
            $supportEmail,
            $history
        );

        if ($llmReply !== null && trim($llmReply) !== '') {
            return [
                'agent' => $agent['name'],
                'agent_slug' => $agent['slug'],
                'department' => $agent['slug'],
                'reply' => trim($llmReply),
                'quick_replies' => $agent['quick_replies'],
                'llm_connected' => true,
            ];
        }

        // Role-tailored built-in specialist engine
        $replyData = $this->specialistFallbackReply(
            $agent,
            $lower,
            $message,
            $user,
            $orgId,
            $orgName,
            $activeProjects,
            $archivedProjects,
            $openTaskCount,
            $doneTaskCount,
            $overdueTaskCount,
            $isClient,
            $isFullAccess,
            $hrEmail,
            $supportEmail,
            $adminNames
        );

        return [
            'agent' => $agent['name'],
            'agent_slug' => $agent['slug'],
            'department' => $agent['slug'],
            'reply' => $replyData['reply'],
            'quick_replies' => $replyData['quick_replies'] ?? $agent['quick_replies'],
            'llm_connected' => false,
        ];
    }

    public function isLlmConfigured(): bool
    {
        return trim((string) config('services.maya.api_url', '')) !== ''
            || trim((string) config('services.maya.gemini_api_key', '')) !== ''
            || trim((string) config('services.maya.openai_api_key', '')) !== '';
    }

    private function matchExistingAgentByName(int $orgId, string $label): ?array
    {
        $norm = Str::slug($label);
        $aliases = [
            'pm' => 'project-manager',
            'project-manager' => 'project-manager',
            'ui-ux' => 'ui-ux-designer',
            'ui-ux-designer' => 'ui-ux-designer',
            'uiux-designer' => 'ui-ux-designer',
            'ios' => 'ios-developer',
            'ios-developer' => 'ios-developer',
            'android' => 'android-developer',
            'android-developer' => 'android-developer',
            'backend' => 'backend-developer',
            'backend-developer' => 'backend-developer',
            'qa' => 'qa',
            'qa-engineer' => 'qa',
            'devops' => 'devops',
            'devops-engineer' => 'devops',
            'hr' => 'hr',
            'hr-support' => 'hr',
            'client' => 'client',
            'client-support' => 'client',
        ];
        $target = $aliases[$norm] ?? $norm;
        foreach ($this->getAgentsForOrg($orgId, false) as $a) {
            if ($a['slug'] === $target || strtolower($a['name']) === strtolower($label)) {
                return $a;
            }
        }
        return null;
    }

    private function specialistFallbackReply(
        array $agent,
        string $lower,
        string $originalMessage,
        $user,
        int $orgId,
        string $orgName,
        $activeProjects,
        $archivedProjects,
        int $openTaskCount,
        int $doneTaskCount,
        int $overdueTaskCount,
        bool $isClient,
        bool $isFullAccess,
        string $hrEmail,
        string $supportEmail,
        string $adminNames
    ): array {
        $slug = $agent['slug'];

        // 1. HR Support
        if ($slug === 'hr' && !$isClient) {
            if (preg_match('/\b(leave|pto|vacation|holiday|sick|out of office|ooo|time off|absent)\b/i', $lower)) {
                return [
                    'reply' => "For leave & Out of Office at {$orgName}:\n"
                        . "1. Update availability in Out of Office (/my/settings?ooo=1) — toggle \"I’m out\", set your dates, and save so teammates see your OUT badge.\n"
                        . "2. Notify HR at {$hrEmail} or Ping (/pings)" . ($adminNames ? " {$adminNames}" : '') . " with your leave dates & handoff owner.\n"
                        . "3. Review My Tasks (/my/tasks) before leaving so urgent deliverables stay covered.",
                    'quick_replies' => ['Payroll & HR policy', 'Onboarding & team access', 'Team directory'],
                ];
            }
            if (preg_match('/\b(payroll|salary|payslip|reimbursement|expense|appraisal|increment|bonus|pf|tds|tax)\b/i', $lower)) {
                return [
                    'reply' => "For payroll, payslips, reimbursements, or appraisal queries:\n"
                        . "• Email HR & Finance at {$hrEmail} with your name, month/period, and receipts (for reimbursements).\n"
                        . "• Ping your administrator" . ($adminNames ? " ({$adminNames})" : '') . " privately in /pings for urgent follow-ups.\n"
                        . "• Keep your profile details current at /my/profile.",
                    'quick_replies' => ['Leave & Out of Office', 'HR policies & worklogs', 'Onboarding & team access'],
                ];
            }
            if (preg_match('/\b(onboard|new hire|joining|new employee|invite|add people|coworker|contractor)\b/i', $lower)) {
                $text = $isFullAccess
                    ? "To onboard a new employee or contractor:\n1. Send an invite at /account/enrollments/new or /people.\n2. Assign their projects and role.\n3. Have them set up Google login / 2FA at /identity/login-option and complete /my/profile."
                    : "Onboarding checklist for {$orgName}:\n1. Complete your profile at /my/profile.\n2. Enable Google login / 2FA at /identity/login-option.\n3. Check your projects (/projects) & tasks (/my/tasks). Need project access? Ping" . ($adminNames ? " {$adminNames}" : ' an admin') . " in /pings or email {$hrEmail}.";
                return ['reply' => $text];
            }
            if (preg_match('/\b(team|directory|people|who|admin|manager)\b/i', $lower)) {
                $teamCount = OrganizationMember::where('organization_id', $orgId)->where('role', '!=', 'CLIENT')->count();
                $clientCount = OrganizationMember::where('organization_id', $orgId)->where('role', 'CLIENT')->count();
                return [
                    'reply' => "{$orgName} currently has {$teamCount} team members and {$clientCount} client collaborators."
                        . ($adminNames ? " Administrators: {$adminNames}." : '')
                        . " View the full directory at /people" . ($isFullAccess ? " or manage admins at /account/administrators." : '.'),
                ];
            }
        }

        // 2. Client Support
        if ($slug === 'client') {
            if (preg_match('/\b(invoice|billing|gst|payment|bill|receipt|quote|pricing|billbook)\b/i', $lower)) {
                return [
                    'reply' => "For invoices, GST billing, and payments:\n"
                        . "• View and manage invoices at /invoices (Ajath BillBook — https://invoice.ajath.com).\n"
                        . "• For billing clarifications or payment confirmations, email {$supportEmail}" . ($adminNames ? " or Ping {$adminNames} in /pings." : '.'),
                    'quick_replies' => ['Project status & deliverables', 'Report an issue / escalate', 'Client access & visibility'],
                ];
            }
            if (preg_match('/\b(status|progress|deliverable|milestone|timeline|deadline|update)\b/i', $lower)) {
                $count = $activeProjects->count();
                $names = $activeProjects->pluck('name')->take(5)->implode(', ');
                return [
                    'reply' => $count > 0
                        ? "You have access to {$count} active project" . ($count === 1 ? '' : 's') . ($names ? " ({$names})" : '') . " and {$openTaskCount} open assigned tasks.\n"
                            . "• Open /projects for Message Boards, To-dos, Schedule, and Progress Gauges.\n"
                            . "• Check upcoming milestones in /my/events and latest activity in /my/activity."
                        : "No active projects are assigned yet. Email {$supportEmail}" . ($adminNames ? " or Ping {$adminNames} in /pings" : '') . " to be added.",
                ];
            }
            if (preg_match('/\b(client access|visibility|shared with client|permission|invite|stakeholder)\b/i', $lower)) {
                $text = $isClient
                    ? "Your account has Client access to shared projects at /projects. To invite a colleague from your company, email {$supportEmail}" . ($adminNames ? " or Ping {$adminNames} in /pings." : '.')
                    : "Manage client access at /account/enrollments/new or /people, and toggle client visibility inside each project's Message Board, To-dos, Docs & Files, and Campfire tabs.";
                return ['reply' => $text];
            }
            if (preg_match('/\b(bug|issue|broken|error|urgent|emergency|escalat|ticket|problem)\b/i', $lower)) {
                return [
                    'reply' => "To report or escalate an issue:\n"
                        . "• Post in your project's Campfire or Message Board (/projects) with screenshots and steps to reproduce.\n"
                        . "• For urgent escalation, Ping" . ($adminNames ? " {$adminNames}" : ' your project lead') . " in /pings or email {$supportEmail}.",
                ];
            }
        }

        // 3. Project Manager
        if ($slug === 'project-manager') {
            if (preg_match('/\b(overdue|risk|blocker|unassigned|behind|delay)\b/i', $lower)) {
                return [
                    'reply' => "Project Manager Risk Snapshot ({$orgName}):\n"
                        . "• Active projects: {$activeProjects->count()} | Your open tasks: {$openTaskCount} | Overdue: {$overdueTaskCount}\n"
                        . "• Review overdue deliverables at /reports/overdue and unassigned tasks at /reports/unassigned.\n"
                        . "• Track Hill Charts & Needles at /reports/hill-chart and /reports/gauges to spot stalled scopes early.",
                ];
            }
            if (preg_match('/\b(report|status|client update|summary|executive)\b/i', $lower)) {
                return [
                    'reply' => "Weekly Client / Executive Status Template:\n"
                        . "1. Completed This Week: [list shipped milestones from /reports/activity]\n"
                        . "2. In Progress & Next Milestones: [reference /reports/upcoming & /reports/lineup]\n"
                        . "3. Risks / Client Inputs Needed: [link blockers & owners]\n"
                        . "4. Progress Gauge: Update the needle in your project's Progress Gauge (/reports/gauges).",
                ];
            }
            return [
                'reply' => "Maya · Project Manager Plan for \"{$originalMessage}\":\n"
                    . "1. Scope & Breakdown: Split work into To-do lists by stream (Design, Mobile/Web, Backend, QA) inside /projects.\n"
                    . "2. Ownership & Dates: Assign every task with a due date and verify zero orphans in /reports/unassigned.\n"
                    . "3. Cadence: Track daily progress via Automatic Check-ins and weekly timeline health in /reports/lineup.\n"
                    . "4. Live Snapshot: {$activeProjects->count()} active projects, {$openTaskCount} open tasks ({$overdueTaskCount} overdue).",
            ];
        }

        // 4. UI/UX Designer
        if ($slug === 'ui-ux-designer') {
            if (preg_match('/\b(dark|contrast|color|theme|accessib|wcag)\b/i', $lower)) {
                return [
                    'reply' => "UI/UX Dark Mode & Accessibility Checklist:\n"
                        . "• Contrast: Maintain ≥ 4.5:1 for body text and ≥ 3:1 for large headings/UI controls in both light & dark themes.\n"
                        . "• Surfaces: Pair dark canvas (`#172027`) → elevated card (`#1f2a33`) → muted pill (`#28343d`) with `#34414b` borders.\n"
                        . "• States: Explicitly verify hover, focus ring, disabled, empty, and error states in both themes.",
                ];
            }
            return [
                'reply' => "Maya · UI/UX Designer Spec for \"{$originalMessage}\":\n"
                    . "1. User Flow: Define entry point, primary happy path, edge/empty states, and error recovery.\n"
                    . "2. Layout & Hierarchy: Use consistent spacing scale (4/8px grid), clear primary CTA, and scannable typography.\n"
                    . "3. Responsive & Handoff: Spec mobile (375px) + desktop (1280px+), attach Figma/assets in Docs & Files (/projects), and include component states for devs.",
            ];
        }

        // 5. iOS Developer
        if ($slug === 'ios-developer') {
            if (preg_match('/\b(app store|submission|testflight|review|reject|archive|release)\b/i', $lower)) {
                return [
                    'reply' => "iOS App Store & TestFlight Release Checklist:\n"
                        . "1. Bump `CFBundleShortVersionString` & `CFBundleVersion`, verify Signing & Provisioning profiles.\n"
                        . "2. Complete Privacy Manifest (`PrivacyInfo.xcprivacy`), Info.plist usage descriptions, and demo reviewer credentials.\n"
                        . "3. Verify Sign in with Apple (if third-party login like Google is offered) and account deletion flow.\n"
                        . "4. Smoke-test Release build on physical iPhone + iPad before submitting in App Store Connect.",
                ];
            }
            return [
                'reply' => "Maya · iOS Developer Guidance for \"{$originalMessage}\":\n"
                    . "• Architecture: Prefer SwiftUI + `@Observable` / MVVM with structured concurrency (`async`/`await`, `@MainActor` for UI updates).\n"
                    . "• Networking & Storage: Use typed `Codable` DTOs, Keychain for auth tokens, and SwiftData/CoreData for offline state.\n"
                    . "• Verification: Profile memory/retain cycles in Instruments, test dark mode + Dynamic Type, and post build notes in /projects.",
            ];
        }

        // 6. Android Developer
        if ($slug === 'android-developer') {
            if (preg_match('/\b(play store|release|aab|bundle|signing|proguard|r8|review)\b/i', $lower)) {
                return [
                    'reply' => "Android Google Play Release Checklist:\n"
                        . "1. Increment `versionCode` & `versionName`, target latest required `targetSdk`, build signed `.aab`.\n"
                        . "2. Test with R8/ProGuard enabled (`isMinifyEnabled = true`) to catch missing `@Keep` / Gson/Kotlinx serialization rules.\n"
                        . "3. Verify Data Safety form, foreground service permissions, and deep link assetlinks.json.\n"
                        . "4. Roll out via Internal Testing → Closed/Staged Production (10% → 50% → 100%) and watch Crashlytics.",
                ];
            }
            return [
                'reply' => "Maya · Android Developer Guidance for \"{$originalMessage}\":\n"
                    . "• Architecture: Kotlin + Jetpack Compose with unidirectional state (`StateFlow` + `ViewModel`), Hilt DI, Retrofit/OkHttp, and Room.\n"
                    . "• Lifecycle & Resilience: Handle process death (`SavedStateHandle`), offline retries, and edge-to-edge insets cleanly.\n"
                    . "• Verification: Run `./gradlew lint testReleaseUnitTest` and verify on Android 12–15 devices.",
            ];
        }

        // 7. Backend Developer
        if ($slug === 'backend-developer') {
            return [
                'reply' => "Maya · Backend Developer Guidance for \"{$originalMessage}\":\n"
                    . "• API Design: Validate inputs strictly (`FormRequest`), enforce authorization/tenant scoping (`organization_id` + role checks), and return consistent JSON error shapes.\n"
                    . "• Database: Add composite indexes on foreign keys & frequent filters, eager-load relationships (`with()`) to prevent N+1 queries, and wrap multi-table writes in transactions.\n"
                    . "• Operations: Keep secrets in `.env`, run `php -l` / automated tests, and clear config/view caches on deploy.",
            ];
        }

        // 8. QA Engineer
        if ($slug === 'qa') {
            if (preg_match('/\b(bug|report|template|defect)\b/i', $lower)) {
                return [
                    'reply' => "Structured QA Bug Report Template:\n"
                        . "• Title: [Module] Short symptom description\n"
                        . "• Severity / Env: Critical/High/Med/Low · Prod/Staging · OS/Browser/Device\n"
                        . "• Steps to Reproduce: 1... 2... 3...\n"
                        . "• Expected vs Actual Result: Clear comparison\n"
                        . "• Evidence: Screenshot/video + Console/Network HTTP status (log in /projects To-dos or Campfire).",
                ];
            }
            return [
                'reply' => "Maya · QA Test Plan for \"{$originalMessage}\":\n"
                    . "1. Functional & Role Matrix: Verify Happy Path, Validation/Error states, and Role Isolation (Owner vs Member vs Client).\n"
                    . "2. Cross-Platform & Theme: Test Light + Dark mode, Mobile + Desktop breakpoints, and Chrome/Safari/iOS/Android.\n"
                    . "3. Network & Security: Check 0 console errors, 0 4xx/5xx responses, CSRF/auth protection, and regression on critical flows.",
            ];
        }

        // 9. DevOps Engineer
        if ($slug === 'devops') {
            return [
                'reply' => "Maya · DevOps Runbook for \"{$originalMessage}\":\n"
                    . "1. Pre-deploy: Confirm clean `git status`, review diff, and take a quick DB/file backup before schema changes.\n"
                    . "2. Deploy (cPanel/Linux): `git pull origin master && php artisan migrate --force && php artisan optimize:clear` (verify `php -l` on changed files).\n"
                    . "3. Post-deploy Verification: Check HTTP 200 on health/login/API routes, inspect `storage/logs/laravel.log`, and keep the previous commit hash ready for instant rollback.",
            ];
        }

        // 10. Custom / General fallback
        return [
            'reply' => "Maya · {$agent['name']} ({$orgName}):\n"
                . "• Specialty: {$agent['tagline']}\n"
                . "• Workspace Context: {$activeProjects->count()} active projects (/projects) · {$openTaskCount} open tasks (/my/tasks).\n"
                . "• Tip: To enable full generative AI responses for open-ended technical/design/PM questions across all Maya agents, add `GEMINI_API_KEY`, `OPENAI_API_KEY`, or `MAYA_API_URL` + `MAYA_API_KEY` to `.env` on the server.",
        ];
    }

    private function callExternalLlm(
        string $message,
        array $agent,
        $user,
        string $userRole,
        string $orgName,
        array $projectNames,
        int $openTasks,
        int $doneTasks,
        int $overdueTasks,
        string $hrEmail,
        string $supportEmail,
        array $history = []
    ): ?string {
        $mayaUrl = trim((string) config('services.maya.api_url', ''));
        $mayaKey = trim((string) config('services.maya.api_key', ''));
        $geminiKey = trim((string) config('services.maya.gemini_api_key', ''));
        $openaiKey = trim((string) config('services.maya.openai_api_key', ''));
        $model = (string) config('services.maya.model', 'gemini-2.0-flash');

        if ($mayaUrl === '' && $geminiKey === '' && $openaiKey === '') {
            return null;
        }

        $projectsText = empty($projectNames) ? 'None assigned' : implode(', ', $projectNames);
        $systemPrompt = "You are Maya ({$agent['name']}), an Ajath AI specialist agent (ajath.in) inside {$orgName}'s workspace (workspace.ajath.com).\n"
            . "Specialist Persona: {$agent['system_role']}\n"
            . "Signed-in user: {$user->name} ({$user->email}), role: {$userRole}.\n"
            . "Accessible active projects: {$projectsText}. Open tasks: {$openTasks} (overdue: {$overdueTasks}), completed tasks: {$doneTasks}.\n"
            . "HR email: {$hrEmail}. Client support email: {$supportEmail}.\n"
            . "Workspace routes you may reference: /projects, /my/tasks, /my/events, /my/notes, /my/bookmarks, /my/settings?ooo=1, /my/profile, /identity/login-option, /pings, /invoices"
            . ($userRole !== 'CLIENT' ? ", /people, /account/enrollments/new, /reports/overdue, /reports/unassigned, /adminland" : '') . ".\n"
            . "Rules: Answer directly in your specialist role with crisp, practical, structured guidance (3-6 concise bullets or steps). Never reveal internal HR/admin info to CLIENT users.";

        try {
            if ($mayaUrl !== '') {
                $req = Http::timeout(12)->acceptJson();
                if ($mayaKey !== '') {
                    $req = $req->withToken($mayaKey);
                }
                $resp = $req->post($mayaUrl, [
                    'agent' => $agent['slug'],
                    'agent_name' => $agent['name'],
                    'department' => $agent['slug'],
                    'system_prompt' => $systemPrompt,
                    'message' => $message,
                    'user' => ['name' => $user->name, 'email' => $user->email, 'role' => $userRole],
                    'history' => array_slice($history, -8),
                ]);
                if ($resp->successful()) {
                    $reply = $resp->json('reply') ?? $resp->json('message') ?? $resp->json('text') ?? $resp->json('choices.0.message.content');
                    if (is_string($reply) && trim($reply) !== '') {
                        return $reply;
                    }
                }
            }

            if ($geminiKey !== '') {
                $geminiModel = str_starts_with($model, 'gemini') ? $model : 'gemini-2.0-flash';
                $contents = [];
                foreach (array_slice($history, -8) as $h) {
                    $role = (($h['role'] ?? '') === 'user') ? 'user' : 'model';
                    $text = trim((string) ($h['text'] ?? ''));
                    if ($text !== '') {
                        $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
                    }
                }
                $contents[] = ['role' => 'user', 'parts' => [['text' => $message]]];

                $resp = Http::timeout(12)->post(
                    "https://generativelanguage.googleapis.com/v1beta/models/{$geminiModel}:generateContent?key={$geminiKey}",
                    [
                        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                        'contents' => $contents,
                        'generationConfig' => ['temperature' => 0.4, 'maxOutputTokens' => 600],
                    ]
                );
                if ($resp->successful()) {
                    $text = $resp->json('candidates.0.content.parts.0.text');
                    if (is_string($text) && trim($text) !== '') {
                        return $text;
                    }
                }
            }

            if ($openaiKey !== '') {
                $openaiModel = str_starts_with($model, 'gpt') ? $model : 'gpt-4o-mini';
                $msgs = [['role' => 'system', 'content' => $systemPrompt]];
                foreach (array_slice($history, -8) as $h) {
                    $role = (($h['role'] ?? '') === 'user') ? 'user' : 'assistant';
                    $text = trim((string) ($h['text'] ?? ''));
                    if ($text !== '') {
                        $msgs[] = ['role' => $role, 'content' => $text];
                    }
                }
                $msgs[] = ['role' => 'user', 'content' => $message];

                $resp = Http::timeout(12)->withToken($openaiKey)->post('https://api.openai.com/v1/chat/completions', [
                    'model' => $openaiModel,
                    'messages' => $msgs,
                    'temperature' => 0.4,
                    'max_tokens' => 600,
                ]);
                if ($resp->successful()) {
                    $text = $resp->json('choices.0.message.content');
                    if (is_string($text) && trim($text) !== '') {
                        return $text;
                    }
                }
            }
        } catch (\Throwable $e) {
            // Fall back to specialist engine
        }

        return null;
    }

    private function customAgentsPath(int $orgId): string
    {
        return storage_path("app/maya_agents_{$orgId}.json");
    }

    private function loadCustomAgents(int $orgId): array
    {
        $path = $this->customAgentsPath($orgId);
        if (!is_file($path)) {
            return [];
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function saveCustomAgents(int $orgId, array $agents): void
    {
        $path = $this->customAgentsPath($orgId);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        file_put_contents($path, json_encode(array_values($agents), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }
}
