document.querySelectorAll('[data-notification-url]').forEach(dropdown => {
    let loading = false;
    let loadedAt = 0;
    let saving = false;
    let revision = 0;
    let readOnOpen = false;
    let sourceReady = false;
    let unreadCount = null;
    // Track previously observed IDs per account, never names, scores, or credentials.
    const storageKey = dropdown.dataset.notificationOwner ? `zri-notification-activity:${dropdown.dataset.notificationOwner}` : null;
    let observedKeys = null;
    try {
        const stored = storageKey && JSON.parse(localStorage.getItem(storageKey));
        if (Array.isArray(stored) && stored.every(key => typeof key === 'string')) observedKeys = stored.slice(-100);
    } catch { /* Storage may be unavailable; comparison still works during this page visit. */ }
    const render = data => {
        const active = document.activeElement;
        const restoreFocus = dropdown.contains(active);
        const focusKey = active.closest('[data-notification-key]')?.dataset.notificationKey;
        const focusClose = active.matches('[data-navigation-close]');
        const focusFooter = active.matches('.workspace-notification-footer');
        const focusHeading = active.matches('.workspace-notification-heading h2');
        const wasOpen = dropdown.open;
        // Same-origin, authenticated Blade markup escapes all notification content.
        dropdown.innerHTML = data.html;
        dropdown.open = wasOpen;
        if (restoreFocus) {
            const row = focusKey && [...dropdown.querySelectorAll('[data-notification-key]')].find(item => item.dataset.notificationKey === focusKey);
            const target = focusClose ? dropdown.querySelector('[data-navigation-close]')
                : focusFooter ? dropdown.querySelector('.workspace-notification-footer')
                    : row?.querySelector('a') || (focusHeading && dropdown.querySelector('.workspace-notification-heading h2'));
            (target || dropdown.querySelector('summary'))?.focus({ preventScroll: true });
        }
        const rows = [...dropdown.querySelectorAll('[data-notification-key]')];
        if (observedKeys !== null) {
            const known = new Set(observedKeys);
            const fresh = rows.filter(row => !known.has(row.dataset.notificationKey) && !row.classList.contains('is-read'));
            fresh.forEach(row => row.classList.add('motion-notice-new'));
            if (fresh.length) dropdown.querySelector('.workspace-notification-count')?.classList.add('motion-badge-new');
        }
        observedKeys = [...new Set([...(observedKeys || []), ...rows.map(row => row.dataset.notificationKey)])].slice(-100);
        try { if (storageKey) localStorage.setItem(storageKey, JSON.stringify(observedKeys)); } catch { /* Optional browser storage. */ }
        sourceReady = true;
        unreadCount = typeof data.unread_count === 'number' ? data.unread_count : null;
        if (data.role === 'teacher') {
            // Pending requests remain pending even when their notifications have been read.
            document.querySelectorAll('[data-application-count]').forEach(badge => {
                badge.hidden = !(data.count > 0);
                badge.textContent = data.count > 99 ? '99+' : String(data.count ?? '');
                badge.setAttribute('aria-label', `${data.count ?? 0} pending applications`);
            });
        }
    };
    const load = async (force = false) => {
        if (loading || saving || (!force && Date.now() - loadedAt < 30000)) return;
        // Avoid replacing a link while someone is navigating the open panel by keyboard.
        const panel = dropdown.querySelector('.workspace-notification-panel');
        if (!force && panel?.contains(document.activeElement)) return;
        loading = true;
        const version = revision;
        dropdown.setAttribute('aria-busy', 'true');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(dropdown.dataset.notificationUrl, {
                credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal,
            });
            if (!response.ok || response.redirected) throw new Error('Notifications unavailable');
            const data = await response.json();
            if (typeof data.html !== 'string') throw new Error('Invalid notification response');
            if (version !== revision) return;
            render(data);
            loadedAt = Date.now();
        } catch {
            if (version !== revision) return;
            readOnOpen = false;
            dropdown.querySelector('[data-notification-skeleton]')?.remove();
            const status = dropdown.querySelector('[data-notification-status]') || document.createElement('p');
            status.className = 'workspace-notification-caption';
            status.dataset.notificationStatus = '';
            status.setAttribute('role', 'status');
            status.textContent = 'Updates could not be loaded. You can retry or use the link below.';
            if (!status.isConnected) dropdown.querySelector('.workspace-notification-panel')?.prepend(status);
            if (!dropdown.querySelector('[data-notification-retry]')) {
                const retry = document.createElement('button');
                retry.type = 'button'; retry.className = 'text-button'; retry.dataset.notificationRetry = '';
                retry.textContent = 'Retry notifications';
                status.after(retry);
            }
        } finally {
            clearTimeout(timeout);
            dropdown.removeAttribute('aria-busy');
            loading = false;
            readOpenedNotifications();
        }
    };
    const markRead = async () => {
        if (saving || !dropdown.dataset.notificationReadUrl) return;
        saving = true;
        revision++;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 20000);
        try {
            const response = await fetch(dropdown.dataset.notificationReadUrl, {
                method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
                headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': dropdown.dataset.notificationToken },
                body: JSON.stringify({ all: true }),
            });
            if (!response.ok || response.redirected) throw new Error('Could not save read status');
            const data = await response.json();
            if (typeof data.html !== 'string') throw new Error('Invalid notification response');
            render(data);
            loadedAt = Date.now();
            const status = dropdown.querySelector('[data-notification-read-status]');
            if (status && data.unread_count === null) status.textContent = 'Read status could not be refreshed. Reopen notifications to retry.';
        } catch {
            const status = dropdown.querySelector('[data-notification-read-status]');
            if (status) status.textContent = 'Could not save read status. Reopen notifications to retry.';
        } finally {
            clearTimeout(timeout);
            saving = false;
            readOpenedNotifications();
        }
    };
    const readOpenedNotifications = () => {
        if (!readOnOpen || !dropdown.open || loading || saving || !sourceReady) return;
        readOnOpen = false;
        // A background refresh never reads notifications. Only an explicit opening does.
        if (unreadCount > 0) markRead();
    };
    dropdown.addEventListener('toggle', () => {
        readOnOpen = dropdown.open;
        if (dropdown.open) {
            load();
            readOpenedNotifications();
        }
    });
    dropdown.addEventListener('click', event => {
        if (event.target.closest('[data-notification-retry]')) {
            readOnOpen = dropdown.open;
            load(true);
        }
    });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) load(); });
    const schedule = () => {
        if ('requestIdleCallback' in window) window.requestIdleCallback(() => load(), { timeout: 1500 });
        else setTimeout(() => load(), 0);
    };
    if (document.readyState === 'complete') schedule();
    else window.addEventListener('load', schedule, { once: true });
});
