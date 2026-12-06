@if ($loading ?? false)
    <summary class="workspace-notifications" aria-label="Open notifications" title="Notifications"><x-nav-icon name="bell" /></summary>
    <section class="workspace-notification-panel" aria-label="Notifications">
        <x-panel-close />
        <div class="workspace-notification-heading"><h2>Notifications</h2></div>
        <p class="workspace-notification-caption" data-notification-status role="status">Loading your updates…</p>
        <div class="notification-skeleton" data-notification-skeleton aria-hidden="true">
            @foreach (range(1, 3) as $placeholder)<div class="notification-skeleton-row"><span class="notification-skeleton-avatar"></span><span class="notification-skeleton-copy"><span></span><span></span></span></div>@endforeach
        </div>
        <noscript><p class="workspace-notification-caption">Open {{ $role === 'teacher' ? 'Block Applications' : 'your scoreboard or account information' }} to view updates.</p></noscript>
        <a class="workspace-notification-footer" href="{{ route($role === 'teacher' ? 'teacher.applications' : 'student.scoreboard') }}">{{ $role === 'teacher' ? 'View block applications' : 'View scoreboard' }} &rarr;</a>
    </section>
@else
        @php($notificationUnreadCount = $notificationUnreadCount ?? null)
        @if ($role === 'teacher')
            @php($notificationLabel = $pendingApplicationCount === null ? 'Block application notifications unavailable. Open applications to retry.' : ($pendingApplicationCount > 0 ? $pendingApplicationCount.' pending block '.\Illuminate\Support\Str::plural('application', $pendingApplicationCount).'. Review applications.' : 'No pending block applications. View applications.'))
                <summary class="workspace-notifications" aria-label="Open notifications. {{ $notificationUnreadCount === null ? 'Unread status unavailable.' : $notificationUnreadCount.' unread.' }} {{ $notificationLabel }}" title="Notifications">
                    <x-nav-icon name="bell" />
                    @if ($notificationUnreadCount === null || $pendingApplicationCount === null || $notificationUnreadCount > 0)<span class="workspace-notification-count" aria-hidden="true">{{ $notificationUnreadCount === null || $pendingApplicationCount === null ? '!' : ($notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount) }}</span>@endif
                </summary>
                <section class="workspace-notification-panel" aria-label="Block application notifications">
                    <x-panel-close />
                    <div class="workspace-notification-heading"><h2 tabindex="-1">Notifications</h2><span>{{ $notificationUnreadCount === null ? 'Unavailable' : $notificationUnreadCount.' unread' }}</span></div>
                    @include('partials.notification-read-status')
                    @if ($pendingApplicationCount === null)
                        <p class="workspace-notification-empty">Notifications are temporarily unavailable. Open Block Applications to try again.</p>
                    @elseif ($pendingApplicationCount === 0)
                        <div class="workspace-notification-empty"><x-nav-icon name="inbox" /><strong>You're all caught up</strong><p>No pending block applications right now.</p></div>
                    @else
                        <p class="workspace-notification-caption">{{ $pendingApplicationCount }} pending block applications</p>
                        <ul class="workspace-notification-list">
                            @foreach ($applicationNotifications as $notification)
                                @php($notificationKey = 'application-'.$notification['id'])
                                @php($isRead = in_array($notificationKey, $notificationReadKeys ?? [], true))
                                <li class="{{ $isRead ? 'is-read' : 'is-unread' }}" data-notification-key="{{ $notificationKey }}"><a href="{{ route('teacher.applications') }}#application-{{ rawurlencode($notification['id']) }}"><span class="workspace-notification-avatar" aria-hidden="true"><x-nav-icon name="user" /></span><span><strong>{{ $notification['name'] }}</strong><span>wants to join <strong>{{ $notification['block'] }}</strong></span><small>Pending your review</small></span><span class="workspace-notification-dot" aria-hidden="true"></span></a>
                                </li>
                            @endforeach
                        </ul>
                        @if ($pendingApplicationCount > count($applicationNotifications))<p class="workspace-notification-caption">Showing the latest {{ count($applicationNotifications) }} of {{ $pendingApplicationCount }} requests.</p>@endif
                    @endif
                    <a class="workspace-notification-footer" href="{{ route('teacher.applications') }}">View all block applications <span aria-hidden="true">&rarr;</span></a>
                </section>
        @endif
        @if ($role === 'student')
                <summary class="workspace-notifications" aria-label="Open student notifications. {{ $notificationUnreadCount === null ? 'Unread status unavailable.' : $notificationUnreadCount.' unread.' }}" title="Notifications">
                    <x-nav-icon name="bell" />
                    @if ($notificationUnreadCount > 0)<span class="workspace-notification-count" aria-hidden="true">{{ $notificationUnreadCount > 99 ? '99+' : $notificationUnreadCount }}</span>@elseif ($notificationUnreadCount === null || !empty($studentNotifications['unavailable']))<span class="workspace-notification-count" aria-hidden="true">!</span>@endif
                </summary>
                <section class="workspace-notification-panel" aria-label="Your block and level notifications">
                    <x-panel-close />
                    <div class="workspace-notification-heading"><h2 tabindex="-1">Notifications</h2><span>{{ $notificationUnreadCount === null ? 'Unavailable' : $notificationUnreadCount.' unread' }}</span></div>
                    @include('partials.notification-read-status')
                    @foreach ($studentNotifications['unavailable'] ?? [] as $message)<p class="workspace-notification-caption">{{ $message }} Refresh this page to try again.</p>@endforeach
                    @if (!empty($studentNotifications['items']))
                        <p class="workspace-notification-caption">Your recent game activity and block updates</p>
                        <ul class="workspace-notification-list">
                            @foreach ($studentNotifications['items'] as $notification)
                                @php($notificationKey = $notification['id'] ?? hash('sha256', $notification['title'].$notification['message'].($notification['recorded_at'] ?? '')))
                                @php($isRead = in_array($notificationKey, $notificationReadKeys ?? [], true))
                                <li class="{{ $isRead ? 'is-read' : 'is-unread' }}" data-notification-key="{{ $notificationKey }}"><a href="{{ $notification['url'] }}"><span class="workspace-notification-avatar" aria-hidden="true"><x-nav-icon :name="$notification['icon']" /></span><span><strong>{{ $notification['title'] }}</strong><span>{{ $notification['message'] }}</span>@if (!empty($notification['recorded_at']))<small>{{ $notification['recorded_at'] }}</small>@endif<small>{{ $notification['icon'] === 'trophy' ? 'View scoreboard' : 'View your block' }}</small></span><span class="workspace-notification-dot" aria-hidden="true"></span></a>
                                </li>
                            @endforeach
                        </ul>
                    @elseif (empty($studentNotifications['unavailable']))
                        <div class="workspace-notification-empty"><x-nav-icon name="inbox" /><strong>No updates yet</strong><p>Your block acceptance and finished game attempts will appear here.</p></div>
                    @endif
                    <p class="workspace-notification-caption">Latest 10 updates &middot; New game activity may take 30 seconds to appear.</p>
                    <a class="workspace-notification-footer" href="{{ route('student.scoreboard') }}">View scoreboard <span aria-hidden="true">&rarr;</span></a>
                </section>
        @endif
@endif
