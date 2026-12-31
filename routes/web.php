<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ProjectController;
use App\Http\Controllers\Web\PeopleController;
use App\Http\Controllers\Web\AdminlandController;
use App\Http\Controllers\Web\CrmActivityController;
use App\Http\Controllers\Web\MyStuffController;
use App\Http\Controllers\Web\TicketController;
use App\Http\Controllers\Web\ReportsController;
use App\Http\Controllers\Web\EverythingController;

// Public auth routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/auth/firebase-google', [AuthController::class, 'firebaseGoogleLogin'])->name('auth.firebase.google');
Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::get('/quick-login/{role}', [AuthController::class, 'quickLogin'])->name('quick-login');
Route::get('/clear-subpath-cookies', function (\Illuminate\Http\Request $request) {
    // Clears duplicate sub-path cookies, then returns to the requested page. (It used to
    // forward to /quick-login/manjot, which logged ANY visitor in as the owner.)
    $ret = \App\Http\Controllers\Web\AuthController::safeRedirectPath($request->query('redirect', '/'), '/');
    $html = '<!DOCTYPE html><html><head><script>document.cookie = "humans_21909=1; path=/"; window.location.replace(' . json_encode($ret) . ');</script></head><body></body></html>';
    return response($html, 200)
        ->header('Content-Type', 'text/html; charset=UTF-8')
        ->header('Clear-Site-Data', '"cookies"');
});

Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::get('/forgot_password', [AuthController::class, 'showForgotPassword']);
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::post('/forgot_password', [AuthController::class, 'sendResetLink']);
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

Route::get('/pricing', [AuthController::class, 'showPricing'])->name('pricing');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register']);
Route::get('/logout', [AuthController::class, 'showLogout'])->name('logout.confirm');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Public invitation acceptance / join routes
Route::get('/join/{user}', [PeopleController::class, 'showJoinForm'])->name('people.join');
Route::post('/join/{user}', [PeopleController::class, 'completeJoin'])->name('people.join.submit');
Route::get('/join/{user}/decline', [PeopleController::class, 'declineJoin'])->name('people.join.decline');

// Safe static asset fallback routes for shared hosting docroots (repo root vs /public)
Route::get('/js/{filename}', function (string $filename) {
    $clean = basename(rawurldecode($filename));
    foreach ([public_path('js/' . $clean), base_path('js/' . $clean)] as $path) {
        if (is_file($path)) {
            return response()->file($path, ['Content-Type' => 'application/javascript; charset=UTF-8']);
        }
    }
    abort(404);
})->where('filename', '[A-Za-z0-9._-]+');

Route::get('/uploads/{folder}/{filename}', function (string $folder, string $filename) {
    $allowedFolders = ['docs', 'campfire', 'avatars', 'logos', 'attachments'];
    if (!in_array($folder, $allowedFolders, true)) {
        abort(404);
    }
    $decoded = rawurldecode($filename);
    if ($decoded === '' || str_contains($decoded, '..') || str_contains($decoded, '\\') || str_contains($decoded, "\0")) {
        abort(404);
    }
    $candidates = [
        public_path('uploads/' . $folder . '/' . $decoded),
        base_path('uploads/' . $folder . '/' . $decoded),
    ];
    foreach ($candidates as $path) {
        $real = realpath($path);
        $pubRoot = realpath(public_path('uploads/' . $folder));
        $baseRoot = realpath(base_path('uploads/' . $folder));
        $inSafeDir = $real && (
            ($pubRoot && str_starts_with($real, $pubRoot . DIRECTORY_SEPARATOR)) ||
            ($baseRoot && str_starts_with($real, $baseRoot . DIRECTORY_SEPARATOR))
        );
        if ($inSafeDir && is_file($real)) {
            $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
            $mimeMap = [
                'pdf' => 'application/pdf',
                'png' => 'image/png',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'gif' => 'image/gif',
                'webp' => 'image/webp',
                'svg' => 'image/svg+xml',
                'amr' => 'audio/amr',
                'm4a' => 'audio/mp4',
                'mp3' => 'audio/mpeg',
                'wav' => 'audio/wav',
                'mp4' => 'video/mp4',
                'webm' => 'video/webm',
                'ogg' => 'audio/ogg',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'xls' => 'application/vnd.ms-excel',
                'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'ppt' => 'application/vnd.ms-powerpoint',
                'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'csv' => 'text/csv; charset=UTF-8',
                'txt' => 'text/plain; charset=UTF-8',
                'zip' => 'application/zip',
            ];
            return response()->file($real, [
                'Content-Type' => $mimeMap[$ext] ?? 'application/octet-stream',
                'Cache-Control' => 'public, max-age=604800',
            ]);
        }
    }
    abort(404);
})->where('filename', '[^/]+');

// Protected routes (Session Auth)
Route::middleware(['auth'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/switch-org/{id}', [DashboardController::class, 'switchOrg'])->name('switch-org');
    Route::post('/organization/logo', [DashboardController::class, 'updateLogo'])->name('organization.logo');
    Route::post('/editor/upload', [MyStuffController::class, 'uploadEditorMedia'])->name('editor.upload');

    // Projects
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('/projects/directory', [ProjectController::class, 'index'])->name('projects.directory');
    Route::get('/projects/new', [ProjectController::class, 'create'])->name('projects.create');
    Route::get('/projects/create', [ProjectController::class, 'create']);
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::post('/projects/{id}/toggle-pin', [ProjectController::class, 'togglePin'])->name('projects.toggle-pin');
    Route::post('/projects/{id}/color', [ProjectController::class, 'updateColor'])->name('projects.color');
    Route::post('/projects/{id}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
    Route::post('/projects/{id}/unarchive', [ProjectController::class, 'unarchive'])->name('projects.unarchive');
    Route::get('/projects/{id}/status', [ProjectController::class, 'status'])->name('projects.status');
    Route::delete('/projects/{id}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::get('/projects/{id}', [ProjectController::class, 'show'])->name('projects.show');
    Route::put('/projects/{id}', [ProjectController::class, 'update'])->name('projects.update');
    Route::post('/projects/{id}/update', [ProjectController::class, 'update']);

    // Project Tools
    Route::post('/projects/{id}/tools', [ProjectController::class, 'updateToolsConfig'])->name('projects.tools.update');
    Route::post('/projects/{id}/tools/visibility', [ProjectController::class, 'toggleToolVisibility'])->name('projects.tools.visibility');
    Route::post('/projects/{id}/doors', [ProjectController::class, 'storeDoor'])->name('projects.doors.store');
    Route::delete('/projects/{id}/doors/{doorId}', [ProjectController::class, 'destroyDoor'])->name('projects.doors.destroy');

    Route::get('/projects/{id}/tasks', [ProjectController::class, 'tasks'])->name('projects.tasks');
    Route::get('/projects/{id}/tasks/list/{listSlug}', [ProjectController::class, 'tasks'])->name('projects.tasks.list');
    Route::post('/projects/{id}/tasks', [ProjectController::class, 'storeTask'])->name('projects.tasks.store');
    Route::post('/projects/{id}/tasks/list/manage', [ProjectController::class, 'manageTaskList'])->name('projects.tasks.list.manage');
    Route::post('/projects/{id}/tasks/{taskId}/hill', [ProjectController::class, 'updateHillPosition'])->name('projects.tasks.hill');
    Route::get('/projects/{id}/tasks/{taskId}', [ProjectController::class, 'showTask'])->name('projects.tasks.show');
    Route::match(['put', 'patch', 'post'], '/projects/{id}/tasks/{taskId}', [ProjectController::class, 'updateTask'])->name('projects.tasks.update');
    Route::post('/projects/{id}/tasks/{taskId}/comments', [ProjectController::class, 'storeTaskComment'])->name('projects.tasks.comments.store');
    Route::match(['get', 'post', 'put', 'patch'], '/projects/{id}/tasks/{taskId}/toggle', [ProjectController::class, 'toggleTask'])->name('projects.tasks.toggle');
    Route::delete('/projects/{id}/tasks/{taskId}', [ProjectController::class, 'deleteTask'])->name('projects.tasks.delete');

    Route::get('/projects/{id}/discussions', [ProjectController::class, 'discussions'])->name('projects.discussions');
    Route::get('/projects/{id}/discussions/new', [ProjectController::class, 'discussions'])->name('projects.discussions.new');
    Route::get('/projects/{id}/messages/new', [ProjectController::class, 'discussions'])->name('projects.messages.new');
    Route::post('/projects/{id}/discussions', [ProjectController::class, 'storeDiscussion'])->name('projects.discussions.store');
    Route::get('/projects/{id}/discussions/{discId}', [ProjectController::class, 'showDiscussion'])->name('projects.discussions.show');
    Route::match(['put', 'patch', 'post'], '/projects/{id}/discussions/{discId}', [ProjectController::class, 'updateDiscussion'])->name('projects.discussions.update');
    Route::post('/projects/{id}/discussions/{discId}/comments', [ProjectController::class, 'storeComment'])->name('projects.discussions.comment');

    Route::get('/projects/{id}/docs', [ProjectController::class, 'docs'])->name('projects.docs');
    Route::get('/projects/{id}/docs/root', [ProjectController::class, 'docs'])->name('projects.docs.root');
    Route::get('/projects/{id}/docs/item/{docId}', [ProjectController::class, 'docs'])->name('projects.docs.item');
    Route::get('/projects/{id}/docs/folder/{folderSlug}', [ProjectController::class, 'docs'])->name('projects.docs.folder');
    Route::get('/projects/{id}/docs/folder/{folderSlug}/{fileSlug}', [ProjectController::class, 'docs'])->name('projects.docs.file');
    Route::post('/projects/{id}/docs', [ProjectController::class, 'storeDoc'])->name('projects.docs.store');
    Route::post('/projects/{id}/docs/bulk', [ProjectController::class, 'bulkDocs'])->name('projects.docs.bulk');

    Route::get('/projects/{id}/chat', [ProjectController::class, 'chat'])->name('projects.chat');
    Route::get('/projects/{id}/campfire', [ProjectController::class, 'chat'])->name('projects.campfire');
    Route::post('/projects/{id}/chat', [ProjectController::class, 'storeChat'])->name('projects.chat.store');
    Route::delete('/projects/{id}/chat/{messageId}', [ProjectController::class, 'destroyChat'])->name('projects.chat.destroy');
    Route::get('/projects/{id}/email-forwards', [ProjectController::class, 'emailForwards'])->name('projects.email-forwards');
    Route::post('/projects/{id}/email-forwards', [ProjectController::class, 'storeEmailForward'])->name('projects.email-forwards.store');

    Route::get('/projects/{id}/schedule', [ProjectController::class, 'schedule'])->name('projects.schedule');
    Route::get('/projects/{id}/calendar', [ProjectController::class, 'schedule'])->name('projects.calendar');
    Route::post('/projects/{id}/schedule', [ProjectController::class, 'storeScheduleEvent'])->name('projects.schedule.store');
    Route::delete('/projects/{id}/schedule/{eventId}', [ProjectController::class, 'destroyScheduleEvent'])->name('projects.schedule.destroy');
    Route::get('/projects/{id}/kanban', [ProjectController::class, 'kanban'])->name('projects.kanban');
    Route::get('/projects/{id}/card_tables', [ProjectController::class, 'kanban']);
    Route::get('/projects/{id}/gauge/needles', [ProjectController::class, 'gauge'])->name('projects.gauge');
    Route::get('/projects/{id}/gauge/needles/new', [ProjectController::class, 'gauge'])->name('projects.gauge.new');
    Route::post('/projects/{id}/gauge/needles', [ProjectController::class, 'storeGaugeNeedle'])->name('projects.gauge.store');
    Route::get('/projects/{id}/settings', [ProjectController::class, 'show'])->name('projects.settings');
    Route::get('/projects/{id}/people', [ProjectController::class, 'people'])->name('projects.people');
    Route::get('/projects/{id}/people/clients', [ProjectController::class, 'people'])->name('projects.client_people');
    Route::get('/projects/{id}/people/users/edit', [ProjectController::class, 'people']);
    Route::get('/projects/{id}/people/client_users/edit', [ProjectController::class, 'people']);
    Route::post('/projects/{id}/people', [ProjectController::class, 'updatePeople'])->name('projects.people.update');
    Route::get('/projects/{id}/invitations/enrollees/edit', [ProjectController::class, 'editInvitationEnrollees'])->name('projects.invitations.enrollees.edit');
    Route::post('/projects/{id}/invitations/enrollees', [ProjectController::class, 'updateInvitationEnrollees'])->name('projects.invitations.enrollees.update');
    Route::get('/projects/{id}/checkins', [ProjectController::class, 'checkins'])->name('projects.checkins');
    Route::get('/projects/{id}/checkins/questions/new', [ProjectController::class, 'checkins'])->name('projects.checkins.questions.new');
    Route::post('/projects/{id}/checkins/questions', [ProjectController::class, 'storeCheckinQuestion'])->name('projects.checkins.questions.store');
    Route::post('/projects/{id}/checkins', [ProjectController::class, 'storeCheckinAnswer'])->name('projects.checkins.store');

    // People & Clients
    Route::get('/people', [PeopleController::class, 'index'])->name('people.index');
    Route::get('/account/people', [PeopleController::class, 'index']);
    Route::post('/people', [PeopleController::class, 'store'])->name('people.store');
    Route::delete('/people/{userId}', [PeopleController::class, 'destroy'])->name('people.destroy');
    Route::get('/account/enrollments/new', [PeopleController::class, 'createEnrollment'])->name('enrollments.create');
    Route::get('/account/enrollments/employees/new', [PeopleController::class, 'createEmployeeEnrollment'])->name('enrollments.employees.create');
    Route::get('/account/enrollments/collaborators/new', [PeopleController::class, 'createCollaboratorEnrollment'])->name('enrollments.collaborators.create');
    Route::get('/account/enrollments/clients/new', [PeopleController::class, 'createClientEnrollment'])->name('enrollments.clients.create');
    Route::get('/account/enrollments/accesses/new', [PeopleController::class, 'createEnrollmentAccesses'])->name('enrollments.accesses.create');
    Route::post('/account/enrollments/accesses', [PeopleController::class, 'storeEnrollmentAccesses'])->name('enrollments.accesses.store');
    Route::get('/account/enrollments/{type}/completed', [PeopleController::class, 'enrollmentCompleted'])->name('enrollments.completed');
    Route::post('/account/enrollments', [PeopleController::class, 'storeEnrollments'])->name('enrollments.store');

    // My Stuff & Personal Dock (Matches Basecamp 4 UI)
    Route::get('/my/profile', [MyStuffController::class, 'profile'])->name('my.profile');
    Route::post('/my/profile', [MyStuffController::class, 'updateProfile'])->name('my.profile.update');
    Route::get('/my/drafts', [MyStuffController::class, 'drafts'])->name('my.drafts');
    Route::post('/my/drafts', [MyStuffController::class, 'saveDraft'])->name('my.drafts.save');
    Route::delete('/my/drafts/{id}', [MyStuffController::class, 'deleteDraft'])->name('my.drafts.delete');
    Route::get('/my/boosts', [MyStuffController::class, 'boosts'])->name('my.boosts');
    Route::post('/my/boosts', [MyStuffController::class, 'giveBoost'])->name('my.boosts.give');
    Route::get('/my/settings', [MyStuffController::class, 'settings'])->name('my.settings');
    Route::get('/settings', [MyStuffController::class, 'settings'])->name('settings.index');
    Route::post('/my/settings', [MyStuffController::class, 'updateSettings'])->name('my.settings.update');
    Route::get('/my/notifications/settings/edit', [MyStuffController::class, 'notificationSettings'])->name('my.notifications.settings');
    Route::post('/my/notifications/settings', [MyStuffController::class, 'updateNotificationSettings'])->name('my.notifications.settings.update');
    Route::post('/my/notifications/mark-all-read', [MyStuffController::class, 'markAllNotificationsRead'])->name('my.notifications.read_all');
    Route::post('/my/notifications/{id}/read', [MyStuffController::class, 'markNotificationRead'])->name('my.notifications.read');
    Route::post('/my/notifications/{id}/unread', [MyStuffController::class, 'markNotificationUnread'])->name('my.notifications.unread');
    Route::post('/my/notifications/{id}/bubble', [MyStuffController::class, 'toggleNotificationBubble'])->name('my.notifications.bubble');
    Route::post('/my/notifications/silence', [MyStuffController::class, 'toggleSilenceNotifications'])->name('my.notifications.silence');

    Route::get('/my/tasks', [MyStuffController::class, 'tasks'])->name('my.tasks');
    Route::get('/tasks/user/{userId}', [MyStuffController::class, 'tasks'])->name('my.tasks.user');
    Route::get('/my/events', [MyStuffController::class, 'events'])->name('my.events');
    Route::get('/my/bookmarks', [MyStuffController::class, 'bookmarks'])->name('my.bookmarks');
    Route::post('/my/bookmarks/toggle', [MyStuffController::class, 'toggleBookmark'])->name('my.bookmarks.toggle');
    Route::get('/my/activity', [MyStuffController::class, 'activity'])->name('my.activity');
    Route::get('/activity/all', [MyStuffController::class, 'activity'])->name('my.activity.all');
    Route::get('/activity/user/{userId}', [MyStuffController::class, 'activity'])->name('my.activity.user');
    Route::get('/activity', [MyStuffController::class, 'activity'])->name('activity.index');
    Route::get('/my/notes', [MyStuffController::class, 'notes'])->name('my.notes');
    Route::post('/my/notes', [MyStuffController::class, 'saveNotes'])->name('my.notes.save');
    Route::get('/pings', [MyStuffController::class, 'pings'])->name('my.pings');
    Route::get('/pings/{userId}/json', [MyStuffController::class, 'pingThreadJson'])->name('my.pings.json');
    Route::get('/pings/{userId}', [MyStuffController::class, 'showPing'])->name('my.pings.show');
    Route::post('/pings/{userId}', [MyStuffController::class, 'sendPing'])->name('my.pings.send');
    Route::get('/support', [MyStuffController::class, 'support'])->name('my.support');
    Route::post('/support/agent', [MyStuffController::class, 'aiSupportAgent'])->name('my.support.agent');
    Route::get('/support/agents', [MyStuffController::class, 'mayaAgents'])->name('my.support.agents.index');
    Route::post('/support/agents', [MyStuffController::class, 'storeMayaAgent'])->name('my.support.agents.store');
    Route::delete('/support/agents/{slug}', [MyStuffController::class, 'destroyMayaAgent'])->name('my.support.agents.destroy');

    // Support & HR Ticketing Dashboard (Open / Close / Assign / Maya HR Acknowledge)
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');
    Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::post('/tickets/{ticket}/acknowledge-hr', [TicketController::class, 'acknowledgeHr'])->name('tickets.acknowledge_hr');
    Route::post('/tickets/{ticket}/close', [TicketController::class, 'close'])->name('tickets.close');
    Route::post('/tickets/{ticket}/reopen', [TicketController::class, 'reopen'])->name('tickets.reopen');
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');
    Route::get('/apps', [MyStuffController::class, 'apps'])->name('my.apps');
    Route::get('/mobile', [MyStuffController::class, 'apps']);
    Route::get('/my/apps', [MyStuffController::class, 'apps']);
    Route::get('/identity/login-option', [MyStuffController::class, 'loginOption'])->name('my.login_option');
    Route::get('/identity/login_option', [MyStuffController::class, 'loginOption']);
    Route::get('/my/security', [MyStuffController::class, 'loginOption']);

    // Basecamp 5 Global Hubs: Reports, Everything, and Search
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/lineup', [ReportsController::class, 'lineup']);
    Route::get('/reports/lineup', [ReportsController::class, 'lineup'])->name('reports.lineup');
    Route::post('/reports/lineup/{projectId}', [ReportsController::class, 'updateLineupDates'])->name('reports.lineup.update');
    Route::get('/reports/gauges', [ReportsController::class, 'gauges'])->name('reports.gauges');
    Route::get('/reports/hill-chart', [ReportsController::class, 'hillChart'])->name('reports.hill_chart');
    Route::get('/reports/hill_chart', [ReportsController::class, 'hillChart']);
    Route::get('/reports/upcoming', [ReportsController::class, 'upcoming'])->name('reports.upcoming');
    Route::get('/reports/overdue', [ReportsController::class, 'overdue'])->name('reports.overdue');
    Route::get('/reports/unassigned', [ReportsController::class, 'unassigned'])->name('reports.unassigned');
    Route::post('/reports/unassigned/{taskId}/assign', [ReportsController::class, 'assignUnassigned'])->name('reports.unassigned.assign');
    Route::get('/reports/todos-progress', [ReportsController::class, 'todosProgress'])->name('reports.todos_progress');
    Route::get('/reports/todos_progress', [ReportsController::class, 'todosProgress']);
    Route::get('/reports/assignments', [ReportsController::class, 'assignments'])->name('reports.assignments');
    Route::get('/reports/activity', [ReportsController::class, 'activity'])->name('reports.activity');
    Route::get('/daylight', [ReportsController::class, 'daylight']);
    Route::get('/reports/daylight', [ReportsController::class, 'daylight'])->name('reports.daylight');

    Route::get('/everything', [EverythingController::class, 'index'])->name('everything.index');
    Route::get('/everything/messages', [EverythingController::class, 'messages'])->name('everything.messages');
    Route::get('/everything/files', [EverythingController::class, 'files'])->name('everything.files');
    Route::get('/everything/tasks', [EverythingController::class, 'tasks'])->name('everything.tasks');
    Route::get('/everything/comments', [EverythingController::class, 'comments'])->name('everything.comments');
    Route::get('/everything/checkins', [EverythingController::class, 'checkins'])->name('everything.checkins');
    Route::get('/everything/forwards', [EverythingController::class, 'forwards'])->name('everything.forwards');

    Route::get('/search', [EverythingController::class, 'search'])->name('search.index');

    // Adminland & Basecamp Import/Export (Clean hyphenated canonical routes + legacy underscore redirects)
    Route::get('/crm-activity', [CrmActivityController::class, 'index'])->name('crm.activity');
    Route::get('/adminland', [AdminlandController::class, 'index'])->name('adminland.index');
    Route::get('/account', [AdminlandController::class, 'index']);
    Route::get('/account/administrators', [AdminlandController::class, 'administrators'])->name('adminland.administrators');
    Route::post('/account/administrators', [AdminlandController::class, 'grantAdministrator'])->name('adminland.administrators.grant');
    Route::delete('/account/administrators/{userId}', [AdminlandController::class, 'revokeAdministrator'])->name('adminland.administrators.revoke');
    Route::get('/account/user-groups', [AdminlandController::class, 'userGroups'])->name('adminland.groups');
    Route::get('/account/user_groups', [AdminlandController::class, 'userGroups']);
    Route::get('/account/user-groups/new', [AdminlandController::class, 'createUserGroup'])->name('adminland.groups.create');
    Route::get('/account/user_groups/new', [AdminlandController::class, 'createUserGroup']);
    Route::get('/account/companies', [AdminlandController::class, 'companies'])->name('adminland.companies');
    Route::post('/account/companies', [AdminlandController::class, 'storeCompany'])->name('adminland.companies.store');
    Route::put('/account/companies', [AdminlandController::class, 'updateCompany'])->name('adminland.companies.update');
    Route::delete('/account/companies', [AdminlandController::class, 'destroyCompany'])->name('adminland.companies.destroy');
    Route::post('/account/rename', [AdminlandController::class, 'renameAccount'])->name('adminland.rename');
    Route::get('/account/trash', [AdminlandController::class, 'trash'])->name('adminland.trash');
    Route::post('/account/trash/{projectId}/restore', [AdminlandController::class, 'restoreTrash'])->name('adminland.trash.restore');
    Route::get('/account/storage', [AdminlandController::class, 'storage'])->name('adminland.storage');
    Route::get('/account/public-items', [AdminlandController::class, 'publicItems'])->name('adminland.public_items');
    Route::get('/account/public_items', [AdminlandController::class, 'publicItems']);
    Route::get('/account/two-factor', [AdminlandController::class, 'twoFactor'])->name('adminland.two_factor');
    Route::get('/account/two_factor', [AdminlandController::class, 'twoFactor']);
    Route::post('/account/two-factor', [AdminlandController::class, 'updateTwoFactor'])->name('adminland.two_factor.update');
    Route::post('/account/two_factor', [AdminlandController::class, 'updateTwoFactor']);
    Route::get('/account/custom-tool-names', [AdminlandController::class, 'customToolNames'])->name('adminland.tools');
    Route::get('/account/custom_tool_names', [AdminlandController::class, 'customToolNames']);
    Route::get('/account/categories', [AdminlandController::class, 'categories'])->name('adminland.categories');
    Route::get('/account/voice-notes', [AdminlandController::class, 'voiceNotes'])->name('adminland.voice_notes');
    Route::get('/account/voice_notes', [AdminlandController::class, 'voiceNotes']);
    Route::get('/account/person-merges', [AdminlandController::class, 'personMerges'])->name('adminland.person_merges');
    Route::get('/account/person_merges', [AdminlandController::class, 'personMerges']);
    Route::get('/account/todos/mass-reassignments/new', [ReportsController::class, 'assignments'])->name('adminland.mass_reassignments');
    Route::get('/account/todos/mass_reassignments/new', [ReportsController::class, 'assignments']);
    Route::get('/account/retention', [AdminlandController::class, 'retention'])->name('adminland.retention');
    Route::get('/templates', [AdminlandController::class, 'templates'])->name('templates.index');
    Route::get('/templates/new', [AdminlandController::class, 'templates'])->name('templates.create');
    Route::get('/templates/{id}', [AdminlandController::class, 'showTemplate'])->name('templates.show');
    Route::get('/template-library/todolists', [AdminlandController::class, 'templates'])->name('templates.todolists');
    Route::get('/template_library/todolists', [AdminlandController::class, 'templates']);
    Route::get('/template-library/todolists/new', [AdminlandController::class, 'templates'])->name('templates.todolists.create');
    Route::get('/template_library/todolists/new', [AdminlandController::class, 'templates']);
    Route::get('/template-library/card-tables', [AdminlandController::class, 'templates'])->name('templates.card_tables');
    Route::get('/template_library/card_tables', [AdminlandController::class, 'templates']);
    Route::get('/template-library/card-tables/new', [AdminlandController::class, 'templates'])->name('templates.card_tables.create');
    Route::get('/template_library/card_tables/new', [AdminlandController::class, 'templates']);
    Route::get('/adminland/import', [AdminlandController::class, 'importView'])->name('adminland.import');
    Route::post('/adminland/import/zip', [AdminlandController::class, 'importZip'])->name('adminland.import.zip');
    Route::post('/adminland/import/api', [AdminlandController::class, 'importApi'])->name('adminland.import.api');
    Route::post('/adminland/import/sync-delta', [AdminlandController::class, 'syncBasecampDelta'])->name('adminland.sync.delta');
    Route::post('/adminland/import/sync-json', [AdminlandController::class, 'syncBasecampJson'])->name('adminland.sync.json');
    Route::post('/adminland/import/basecamp/oauth/save', [AdminlandController::class, 'saveBasecampOAuthApp'])->name('adminland.basecamp.oauth.save');
    Route::get('/adminland/import/basecamp/oauth/start', [AdminlandController::class, 'startBasecampOAuth'])->name('adminland.basecamp.oauth.start');
    Route::get('/adminland/import/basecamp/oauth/callback', [AdminlandController::class, 'callbackBasecampOAuth'])->name('adminland.basecamp.oauth.callback');
    Route::post('/adminland/import/basecamp/oauth/sync', [AdminlandController::class, 'runBasecampOAuthSync'])->name('adminland.basecamp.oauth.sync');
    Route::post('/adminland/smtp-test', [AdminlandController::class, 'sendSmtpTest'])->name('adminland.smtp.test');
    Route::post('/adminland/export', [AdminlandController::class, 'export'])->name('adminland.export');

    // Ajath BillBook Invoicing & GST Billing Integration (https://invoice.ajath.com) — Owner & Admin only
    Route::get('/invoices', function () {
        $user = \Illuminate\Support\Facades\Auth::user();
        $orgId = session('active_org_id') ?: ($user->organizations()->first()?->id ?? 1);
        $role = strtoupper((string) \App\Models\OrganizationMember::where('organization_id', $orgId)
            ->where('user_id', $user->id)
            ->value('role'));
        if (!in_array($role, ['OWNER', 'ADMIN'], true)) {
            abort(403, 'Invoices & Billing are restricted to Workspace Owners and Administrators.');
        }
        return view('invoices.index');
    })->name('invoices.index');

    Route::get('/projects/{id}/invoices', function ($id) {
        $project = \App\Models\Project::findOrFail($id);
        $user = \Illuminate\Support\Facades\Auth::user();
        $role = strtoupper((string) \App\Models\OrganizationMember::where('organization_id', $project->organization_id)
            ->where('user_id', $user->id)
            ->value('role'));
        if (!in_array($role, ['OWNER', 'ADMIN'], true)) {
            abort(403, 'Invoices & Billing are restricted to Workspace Owners and Administrators.');
        }
        return view('invoices.index', compact('project'));
    })->name('projects.invoices');
});
