@foreach ($links as $link)
    <a href="{{ $link['url'] }}" class="{{ $role === 'admin' ? 'admin-nav-link' : 'portal-nav-link' }} {{ $link['active'] ? ($role === 'admin' ? 'is-active' : 'active') : '' }}" @if ($link['active']) aria-current="page" @endif @if ($link['icon'] === 'download') data-download-link @endif @if ($link['primary'] ?? false) data-navigation-primary @endif>
        <x-nav-icon :name="$link['icon']" />
        <span class="workspace-link-copy">{{ $link['label'] }}@if (($descriptions ?? false) && !($link['primary'] ?? false))<small>{{ $link['description'] ?? '' }}</small>@endif</span>
        @if ($role === 'teacher' && $link['icon'] === 'inbox')<span class="workspace-count" data-application-count hidden></span>@endif
    </a>
@endforeach
