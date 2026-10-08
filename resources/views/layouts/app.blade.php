<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f766e">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.design-tokens')
    @include('partials.nav-dropdown-styles')
    @stack('head')
</head>
<body class="pc-shell font-sans antialiased text-slate-900">
    <header class="pc-header-glass sticky top-0 z-50 backdrop-blur-md">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-4 py-3.5">
            <a href="{{ auth()->check() ? (auth()->user()->coachesAnySpace() ? route('my-coaching') : route('my-learning')) : route('home') }}" class="shrink-0 text-lg font-bold tracking-tight text-[var(--pc-brand)]">
                {{ config('app.name') }}
            </a>
            @auth
                <form method="GET" action="{{ route('search.courses') }}" role="search" class="order-3 min-w-0 flex-1 basis-full sm:order-none sm:basis-[14rem] md:basis-72" title="Discover courses and spaces">
                    <label for="pc-header-search" class="sr-only">Search your courses</label>
                    <input id="pc-header-search" type="search" name="q" value="{{ request()->routeIs('search.*') ? request('q') : '' }}" placeholder="Discover courses & spaces…" autocomplete="off"
                        class="pc-ring-focus w-full rounded-full border border-slate-200/90 bg-white/90 px-4 py-2 text-sm text-slate-900 shadow-inner placeholder:text-slate-400 focus:border-[color-mix(in_srgb,var(--pc-accent)_45%,#cbd5e1)]">
                </form>
            @endauth
            <nav class="ml-auto flex flex-wrap items-center gap-1.5 text-sm font-medium text-slate-600 md:gap-2">
                @auth
                    @php($navActive = 'inline-flex items-center rounded-full bg-[var(--pc-brand)] px-4 py-2 text-sm font-semibold text-white shadow-md transition hover:brightness-110')
                    @php($navIdle = 'pc-ring-focus inline-flex cursor-pointer list-none items-center gap-1 rounded-full px-3 py-2 hover:bg-white/80 hover:text-[var(--pc-brand)]')
                    @php($navMenu = 'absolute right-0 z-[60] mt-2 min-w-[12rem] origin-top-right rounded-2xl border border-slate-200/90 bg-white/95 py-1 shadow-xl backdrop-blur-sm')
                    @php($navItem = 'block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50')
                    @php($learningActive = request()->routeIs('my-learning') || request()->routeIs('learn.dashboard'))
                    <details class="pc-nav-dropdown group relative shrink-0">
                        <summary class="{{ $learningActive ? $navActive : $navIdle }}">
                            My learning
                            <svg class="hidden h-3.5 w-3.5 opacity-80 group-open:rotate-180 sm:inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </summary>
                        <div class="{{ $navMenu }}" role="menu">
                            <a href="{{ route('my-learning') }}" class="{{ $navItem }}" role="menuitem">My learning hub</a>
                            @if(isset($headerContextTenant))
                                <a href="{{ route('learn.dashboard', $headerContextTenant) }}" class="{{ $navItem }}" role="menuitem">My Space — {{ $headerContextTenant->name }}</a>
                                <a href="{{ route('public.book', $headerContextTenant) }}" class="{{ $navItem }}" role="menuitem">Book a session</a>
                            @elseif(isset($headerLearnerSpaces) && $headerLearnerSpaces->isNotEmpty())
                                @foreach($headerLearnerSpaces->take(5) as $space)
                                    <a href="{{ route('learn.dashboard', $space) }}" class="{{ $navItem }}" role="menuitem">My Space — {{ $space->name }}</a>
                                @endforeach
                            @endif
                        </div>
                    </details>
                    @if(auth()->user()->coachesAnySpace())
                        @php($coachingActive = request()->routeIs('my-coaching') || request()->routeIs('coach.*'))
                        <details class="pc-nav-dropdown group relative shrink-0">
                            <summary class="{{ $coachingActive ? $navActive : $navIdle }}">
                                My coaching
                                <svg class="hidden h-3.5 w-3.5 opacity-80 group-open:rotate-180 sm:inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                            </summary>
                            <div class="{{ $navMenu }}" role="menu">
                                <a href="{{ route('my-coaching') }}" class="{{ $navItem }}" role="menuitem">Coach hub</a>
                                @if(isset($headerContextTenant) && auth()->user()->memberships()->where('tenant_id', $headerContextTenant->id)->whereIn('role', \App\Enums\TenantRole::staffValues())->exists())
                                    <a href="{{ route('coach.home', $headerContextTenant) }}" class="{{ $navItem }}" role="menuitem">Coach console — {{ $headerContextTenant->name }}</a>
                                @elseif(isset($headerCoachSpaces) && $headerCoachSpaces->isNotEmpty())
                                    @foreach($headerCoachSpaces->take(5) as $space)
                                        <a href="{{ route('coach.home', $space) }}" class="{{ $navItem }}" role="menuitem">Coach console — {{ $space->name }}</a>
                                    @endforeach
                                @endif
                            </div>
                        </details>
                    @endif
                    @if(auth()->user()->is_super_admin)
                        <a href="{{ route('platform.tenants.index') }}" class="rounded-full px-3 py-2 hover:bg-white/80 hover:text-[var(--pc-brand)]">Platform</a>
                    @endif
                    <div id="pc-notifications-bell" class="relative shrink-0" data-unread-url="{{ route('notifications.unread-count') }}" data-list-url="{{ route('notifications.index') }}" data-read-all-url="{{ route('notifications.read-all') }}" data-read-one-base="{{ url('/notifications') }}">
                        <button type="button" class="pc-ring-focus relative inline-flex h-10 w-10 items-center justify-center rounded-full text-slate-600 hover:bg-white/80 hover:text-[var(--pc-brand)]" aria-label="Notifications" aria-expanded="false" aria-haspopup="true" data-bell-toggle>
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.73 21a2 2 0 0 1-3.46 0" />
                            </svg>
                            <span class="pointer-events-none absolute -right-0.5 -top-0.5 hidden h-5 min-w-5 items-center justify-center rounded-full bg-[var(--pc-accent)] px-1 text-[10px] font-bold leading-none text-white shadow-sm" data-unread-badge></span>
                        </button>
                        {{-- Do not add Tailwind "hidden" here: it uses !important and blocks toggling via the HTML hidden attribute / JS. --}}
                        <div class="absolute right-0 z-[60] mt-2 w-[min(22rem,calc(100vw-2rem))] origin-top-right rounded-2xl border border-slate-200/90 bg-white/95 py-2 shadow-xl backdrop-blur-sm" data-bell-panel hidden role="menu">
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 pb-2">
                                <p class="text-sm font-semibold text-slate-800">Notifications</p>
                                <button type="button" class="text-xs font-semibold text-[var(--pc-accent)] hover:underline disabled:opacity-40" data-mark-all-read>Mark all as read</button>
                            </div>
                            <ul class="max-h-[min(24rem,70vh)] overflow-y-auto" data-bell-list role="none"></ul>
                            <p class="hidden px-3 py-6 text-center text-sm text-slate-500" data-bell-empty>You're all caught up.</p>
                        </div>
                    </div>
                    <details id="pc-user-menu" class="group relative shrink-0">
                        <summary class="pc-ring-focus inline-flex max-w-[min(14rem,calc(100vw-10rem))] cursor-pointer list-none items-center gap-2 truncate rounded-full border border-transparent px-2.5 py-1.5 text-slate-700 marker:content-none hover:border-slate-200/80 hover:bg-white/80 hover:text-[var(--pc-brand)] md:max-w-[16rem] [&::-webkit-details-marker]:hidden" title="{{ auth()->user()->email }}" aria-label="Account menu">
                            @if (auth()->user()->resolvedAvatarUrl())
                                <img src="{{ auth()->user()->resolvedAvatarUrl() }}" alt="" class="h-8 w-8 shrink-0 rounded-full object-cover ring-1 ring-slate-200/80">
                            @else
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-600 ring-1 ring-slate-200/80">
                                    <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                                    </svg>
                                </span>
                            @endif
                            <span class="truncate text-sm font-medium">{{ auth()->user()->name ?: auth()->user()->email }}</span>
                            <svg class="hidden h-4 w-4 shrink-0 text-slate-400 transition group-open:rotate-180 sm:block" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </summary>
                        <div class="absolute right-0 z-[60] mt-2 w-48 origin-top-right rounded-2xl border border-slate-200/90 bg-white/95 py-1 shadow-xl backdrop-blur-sm" role="menu">
                            <a href="{{ route('profile') }}" class="block px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">Profile</a>
                            <form method="POST" action="{{ route('logout') }}" role="none">
                                @csrf
                                <button type="submit" class="block w-full px-4 py-2.5 text-left text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900" role="menuitem">Log out</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a href="{{ route('login') }}" class="rounded-full px-3 py-2 hover:bg-white/80 hover:text-[var(--pc-brand)]">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-full px-3 py-2 hover:bg-white/80 hover:text-[var(--pc-brand)]">Sign up</a>
                    <a href="{{ route('create-space') }}" class="rounded-full border border-slate-200/80 bg-white/90 px-4 py-2 shadow-sm hover:border-[var(--pc-accent)] hover:text-[var(--pc-brand)]">Create a space</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <p class="mb-6 rounded-2xl border border-[color-mix(in_srgb,var(--pc-accent)_28%,#99f6e4)] bg-[color-mix(in_srgb,var(--pc-accent)_12%,white)] px-4 py-3 text-sm text-slate-800 shadow-sm">{{ session('status') }}</p>
        @endif

        @if (session('warning'))
            <p class="mb-6 rounded-2xl border border-amber-200/90 bg-amber-50 px-4 py-3 text-sm text-amber-950 shadow-sm">{{ session('warning') }}</p>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900 shadow-sm">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
