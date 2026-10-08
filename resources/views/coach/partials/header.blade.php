@php
    $coachFirstProgramId = \App\Models\Program::query()
        ->where('tenant_id', $tenant->id)
        ->orderBy('sort_order')
        ->value('id');
    $teamMembershipRole = auth()->user()?->memberships()->where('tenant_id', $tenant->id)->value('role');
    $canManageTeam = in_array($teamMembershipRole, \App\Enums\TenantRole::ownerOrAdminValues(), true);
    $navMenu = 'absolute left-0 z-[60] mt-2 min-w-[14rem] origin-top-left rounded-2xl border border-stone-200/90 bg-white py-1 shadow-xl';
    $navItem = 'block px-4 py-2 text-sm text-stone-700 hover:bg-stone-50';
@endphp
<div class="mb-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-medium uppercase tracking-wide text-teal-700">Coach console</p>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $tenant->name }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-sm">
            <a href="{{ route('learn.dashboard', $tenant) }}" class="font-medium text-teal-800 hover:underline">My Space</a>
            <a href="{{ route('my-learning') }}" class="font-medium text-stone-600 hover:text-teal-800">My learning</a>
            <a href="{{ route('my-coaching') }}" class="font-medium text-stone-600 hover:text-teal-800">My coaching</a>
            <a href="{{ route('public.book', $tenant) }}" class="font-medium text-teal-800 hover:underline">View booking page</a>
        </div>
    </div>
    <nav class="mt-4 flex flex-wrap items-center gap-2 border-b border-stone-200 pb-3 text-sm" aria-label="Coach sections">
        <details class="pc-nav-dropdown group relative">
            <summary class="pc-ring-focus cursor-pointer list-none rounded-full border border-teal-200 bg-teal-50 px-4 py-1.5 font-semibold text-teal-900 hover:bg-teal-100">
                Create new
            </summary>
            <div class="{{ $navMenu }}" role="menu">
                <a href="{{ route('coach.programs.create', $tenant) }}" class="{{ $navItem }}" role="menuitem">Program</a>
                <a href="{{ route('coach.courses.standalone.create', $tenant) }}" class="{{ $navItem }}" role="menuitem">Single course</a>
                @if ($coachFirstProgramId)
                    <a href="{{ route('coach.courses.create', ['tenant' => $tenant, 'program_id' => $coachFirstProgramId]) }}" class="{{ $navItem }}" role="menuitem">Course in program</a>
                @endif
                <a href="{{ route('coach.lessons.index', $tenant) }}" class="{{ $navItem }}" role="menuitem">Lessons (pick module or course)</a>
            </div>
        </details>
        <details class="pc-nav-dropdown group relative">
            <summary class="pc-ring-focus cursor-pointer list-none rounded-full border border-amber-200 bg-amber-50 px-4 py-1.5 font-semibold text-amber-950 hover:bg-amber-100">
                Coach tools
            </summary>
            <div class="{{ $navMenu }}" role="menu">
                <a href="{{ route('coach.reflections.index', $tenant) }}" class="{{ $navItem }}" role="menuitem">Reflections</a>
                <a href="{{ route('coach.announcements.index', $tenant) }}" class="{{ $navItem }}" role="menuitem">Announcements</a>
                <a href="{{ route('coach.learner-submissions.index', $tenant) }}" class="{{ $navItem }}" role="menuitem">Learner submissions</a>
                <a href="{{ route('coach.course-reviews.index', $tenant) }}" class="{{ $navItem }}" role="menuitem">Course reviews</a>
                <a href="{{ route('coach.bookings.index', $tenant) }}" class="{{ $navItem }}" role="menuitem">Bookings</a>
                @if ($canManageTeam)
                    <a href="{{ route('coach.team.index', $tenant) }}" class="{{ $navItem }}" role="menuitem">Team</a>
                @endif
            </div>
        </details>
        <a href="{{ route('coach.programs.index', $tenant) }}" class="rounded-full px-3 py-1.5 hover:bg-stone-100 {{ request()->routeIs('coach.programs.*', 'coach.courses.*', 'coach.modules.*', 'coach.lessons.*') ? 'bg-stone-100 font-medium text-stone-900' : 'text-stone-600' }}">Curriculum</a>
        <a href="{{ route('public.catalog', $tenant) }}" class="rounded-full px-3 py-1.5 text-stone-600 hover:bg-stone-100" title="Public catalog">Public catalog</a>
    </nav>
</div>
