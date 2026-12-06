@props(['role', 'links'])
@php
    $identity = session('firebase_user', []);
    $fullName = $identity['name'] ?? 'Account';
    $roleLabel = $role === 'admin' ? 'Administrator' : ucfirst($role);
    $accountActive = $role !== 'admin' && request()->routeIs($role.'.account*');
    $initials = collect(preg_split('/\s+/u', trim($fullName)))->filter()->take(2)->map(fn ($part) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($part, 0, 1)))->implode('');
    $mainLinks = array_values(array_filter($links, fn ($link) => !($link['primary'] ?? false) && !($link['tool'] ?? false)));
    $toolLinks = array_values(array_filter($links, fn ($link) => $link['tool'] ?? false));
    $primaryLinks = array_values(array_filter($links, fn ($link) => $link['primary'] ?? false));
@endphp
<header class="workspace-navbar" data-workspace-role="{{ $role }}">
    <nav class="workspace-navbar-inner" aria-label="{{ $roleLabel }} navigation">
        <a class="workspace-brand" href="{{ route('dashboard') }}" aria-label="ZeroRiskInitiative {{ strtolower($roleLabel) }} home">
            <span class="workspace-brand-mark" aria-hidden="true"><img src="{{ asset('images/logo1.png').'?v='.filemtime(public_path('images/logo1.png')) }}" width="38" height="40" alt="" decoding="async"></span>
            <span class="workspace-brand-copy"><strong>ZeroRisk<span>Initiative</span></strong><small>{{ $roleLabel }} workspace</small></span>
        </a>
        <div class="workspace-desktop-links workspace-links">
            @include('partials.workspace-links', ['links' => $mainLinks])
            @if ($toolLinks)
                <details class="workspace-class-tools" data-navigation-dropdown>
                    <summary class="workspace-tools-toggle {{ collect($toolLinks)->contains('active', true) ? 'is-active' : '' }}">Class tools <span class="workspace-count" data-application-count hidden></span><svg class="navigation-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m5 7 5 5 5-5"/></svg></summary>
                    <div class="workspace-tools-panel"><x-panel-close /><p class="workspace-tools-heading">Class management</p><div class="workspace-links">@include('partials.workspace-links', ['links' => $toolLinks, 'descriptions' => true])</div></div>
                </details>
            @endif
        </div>
        <div class="workspace-utilities">
        @if ($primaryLinks)<div class="workspace-primary-action workspace-links">@include('partials.workspace-links', ['links' => $primaryLinks])</div>@endif
        @if (in_array($role, ['student', 'teacher']))
            <details class="workspace-notification-dropdown" data-navigation-dropdown data-notification-url="{{ route('notifications') }}" data-notification-read-url="{{ route('notifications.read') }}" data-notification-token="{{ csrf_token() }}" data-notification-owner="{{ hash('sha256', ($identity['uid'] ?? '').'|'.$role) }}" @if ($role === 'teacher') data-application-notifications @else data-student-notifications @endif>
                @include('partials.notification-content', ['loading' => true])
            </details>
        @endif
        <details class="workspace-account" data-navigation-dropdown>
            <summary class="workspace-account-toggle {{ $accountActive ? 'is-active' : '' }}" aria-label="Open account menu for {{ $fullName }}">
                <span class="workspace-avatar" aria-hidden="true">{{ $initials }}</span>
                <span class="workspace-account-name"><strong>{{ $fullName }}</strong><small>{{ $roleLabel }}</small></span>
                <svg class="navigation-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 7 5 5 5-5"/></svg>
            </summary>
            <div class="workspace-account-panel">
                <x-panel-close />
                <div class="workspace-account-heading"><strong>{{ $fullName }}</strong><span>{{ $roleLabel }} account</span></div>
                @if ($role !== 'admin')
                    <a class="workspace-account-link {{ $accountActive ? 'is-active' : '' }}" href="{{ route($role.'.account') }}" @if ($accountActive) aria-current="page" @endif><x-nav-icon name="user" />Account Information</a>
                @endif
                <button type="button" class="workspace-account-link workspace-theme-toggle" role="switch" aria-checked="false" aria-label="Dark mode" data-theme-toggle>
                    <x-nav-icon name="moon" />
                    <span>Dark mode</span>
                    <span class="workspace-theme-state" data-theme-status aria-hidden="true">Off</span>
                    <span class="workspace-theme-switch" aria-hidden="true"><span></span></span>
                </button>
                <form action="{{ route('logout') }}" method="POST" class="{{ $role === 'admin' ? 'admin-nav-logout' : 'portal-logout' }}">
                    @csrf
                    <button type="submit" class="workspace-account-link workspace-signout"><x-nav-icon name="logout" />Log Out</button>
                </form>
            </div>
        </details>
        <x-navigation-menu :label="$roleLabel.' navigation'" :caption="$roleLabel.' navigation'" class="workspace-mobile-menu">
            <div class="workspace-links">@include('partials.workspace-links', ['links' => $mainLinks, 'descriptions' => true])</div>
            @if ($toolLinks)<p class="workspace-mobile-group">Class tools</p><div class="workspace-links">@include('partials.workspace-links', ['links' => $toolLinks, 'descriptions' => true])</div>@endif
            @if ($primaryLinks)<div class="workspace-mobile-primary workspace-links">@include('partials.workspace-links', ['links' => $primaryLinks])</div>@endif
        </x-navigation-menu>
        </div>
    </nav>
</header>
<div class="workspace-menu-backdrop" aria-hidden="true"></div>
