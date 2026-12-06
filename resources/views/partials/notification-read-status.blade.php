@if (!($notificationReadAvailable ?? false))
    <p class="workspace-notification-caption" role="status">Read status unavailable. Refresh to try again.</p>
@endif
<p class="workspace-notification-read-status" data-notification-read-status role="status" aria-live="polite"></p>
