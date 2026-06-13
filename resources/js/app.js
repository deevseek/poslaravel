import './bootstrap';

const themeStorageKey = 'theme';

const applyTheme = (theme) => {
    const root = document.documentElement;
    const isDark = theme === 'dark';
    if (isDark) {
        root.setAttribute('data-theme', 'dark');
        root.classList.add('dark');
        return;
    }

    root.removeAttribute('data-theme');
    root.classList.remove('dark');
};

const getInitialTheme = () => {
    const savedTheme = localStorage.getItem(themeStorageKey);
    if (savedTheme === 'dark') {
        return 'dark';
    }

    return 'light';
};

function toggleTheme() {
    const html = document.documentElement;
    const current = html.getAttribute('data-theme');

    if (current === 'dark') {
        html.removeAttribute('data-theme');
        html.classList.remove('dark');
        localStorage.setItem('theme', 'light');
        return 'light';
    }

    html.setAttribute('data-theme', 'dark');
    html.classList.add('dark');
    localStorage.setItem('theme', 'dark');
    return 'dark';
}

const setupThemeToggle = () => {
    const themeToggleButton = document.getElementById('theme-toggle');
    if (!themeToggleButton) return;

    const labelEl = themeToggleButton.querySelector('[data-theme-toggle-label]');
    const darkIconEl = themeToggleButton.querySelector('[data-theme-icon-dark]');
    const lightIconEl = themeToggleButton.querySelector('[data-theme-icon-light]');

    const syncThemeUI = (theme) => {
        const isDark = theme === 'dark';
        themeToggleButton.setAttribute('aria-pressed', String(isDark));
        themeToggleButton.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        if (labelEl) {
            labelEl.textContent = isDark ? 'Mode Terang' : 'Mode Gelap';
        }
        darkIconEl?.classList.toggle('hidden', isDark);
        lightIconEl?.classList.toggle('hidden', !isDark);
    };

    const initialTheme = getInitialTheme();
    applyTheme(initialTheme);
    syncThemeUI(initialTheme);

    themeToggleButton.addEventListener('click', () => {
        const nextTheme = toggleTheme();
        syncThemeUI(nextTheme);
    });
};

setupThemeToggle();


document.addEventListener('alpine:init', () => {
    Alpine.data('notificationCenter', (summaryUrl, dashboardUrl) => ({
        open: false,
        loading: false,
        error: null,
        total: 0,
        items: [],
        summaryUrl,
        dashboardUrl,

        init() {
            const pendingTenantAuthStatusEvent = window.__pendingTenantAuthStatusEvent;
            window.__pendingTenantAuthStatusEvent = null;

            this.load().finally(() => {
                if (pendingTenantAuthStatusEvent) {
                    this.addRealtimeTenantLoginNotification(pendingTenantAuthStatusEvent);
                }
            });

            setInterval(() => {
                this.load();
            }, 60000);

            window.addEventListener('notification-refresh', () => {
                this.load();
            });

            window.addEventListener('tenant-auth-status-updated', (event) => {
                this.addRealtimeTenantLoginNotification(event.detail);
            });
        },

        async load() {
            this.loading = true;
            this.error = null;

            try {
                const response = await fetch(this.summaryUrl, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (! response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const data = await response.json();

                console.log('Notification response:', data);

                this.total = Number(data.total || 0);
                this.items = Array.isArray(data.items) ? data.items : [];
            } catch (error) {
                console.error('Notification center failed:', error);

                this.total = 0;
                this.items = [];
                this.error = 'Gagal memuat notifikasi';
            } finally {
                this.loading = false;
            }
        },

        addRealtimeTenantLoginNotification(payload) {
            const log = payload?.log;
            const tenant = payload?.tenant;
            const currentTenantId = document.body?.dataset?.tenantId;
            const currentUserId = document.body?.dataset?.authUserId;
            const eventUserId = log?.user?.id ? String(log.user.id) : null;

            if (!log || log.event !== 'login' || !tenant || String(tenant.id) !== String(currentTenantId || '')) {
                return;
            }

            const isCurrentUser = eventUserId && eventUserId === String(currentUserId || '');
            const displayName = isCurrentUser ? 'Anda' : (log.user?.name || log.user?.email || 'User lain');
            const realtimeItem = {
                type: `tenant_login_${log.id || Date.now()}`,
                tone: 'info',
                icon: 'fa-right-to-bracket',
                title: `${displayName} baru login`,
                message: `${displayName} login ke tenant ini${log.occurred_at_human ? ` pada ${log.occurred_at_human}` : ''}.`,
                url: this.dashboardUrl,
                count: 1,
                status: 'Baru login',
            };

            const alreadyListed = this.items.some((item) => item.type === realtimeItem.type);

            this.items = [
                realtimeItem,
                ...this.items.filter((item) => item.type !== realtimeItem.type),
            ].slice(0, 10);
            this.total = Number(this.total || 0) + (alreadyListed ? 0 : 1);
        },

        badgeLabel() {
            if (this.total > 99) {
                return '99+';
            }

            return String(this.total);
        },
    }));
});

window.refreshDashboardWidgets = window.refreshDashboardWidgets ?? ((eventPayload) => {
    window.dispatchEvent(new CustomEvent('dashboard-realtime', { detail: eventPayload }));
    window.dispatchEvent(new CustomEvent('notification-refresh', { detail: eventPayload }));
});

window.handleModuleRealtimeUpdate = window.handleModuleRealtimeUpdate ?? ((eventPayload) => {
    window.dispatchEvent(new CustomEvent('modules-realtime', { detail: eventPayload }));
    window.dispatchEvent(new CustomEvent('notification-refresh', { detail: eventPayload }));
});

window.updateRealtimeConnectionStatus = window.updateRealtimeConnectionStatus ?? ((status) => {
    window.dispatchEvent(new CustomEvent('ws-connection-status', { detail: status }));
});

window.handleTenantAuthStatusUpdate = window.handleTenantAuthStatusUpdate ?? ((eventPayload) => {
    window.dispatchEvent(new CustomEvent('tenant-auth-status-updated', { detail: eventPayload }));
    window.dispatchEvent(new CustomEvent('notification-refresh', { detail: eventPayload }));
});

window.handleLandingGrowthUpdate = window.handleLandingGrowthUpdate ?? ((eventPayload) => {
    window.dispatchEvent(new CustomEvent('landing-growth-updated', { detail: eventPayload }));
});

const listenToModuleChannel = (channelName) => {
    window.Echo.private(channelName)
        .listen('.ModuleUpdated', (eventPayload) => {
            window.handleModuleRealtimeUpdate(eventPayload);
        });
};

if (window.Echo) {
    window.Echo.private('dashboard')
        .listen('.DashboardRealtimeEvent', (eventPayload) => {
            window.refreshDashboardWidgets(eventPayload);
        });

    window.Echo.private('landing-growth')
        .listen('.LandingGrowthUpdated', (eventPayload) => {
            window.handleLandingGrowthUpdate(eventPayload);
        });

    const tenantId = document.body?.dataset?.tenantId;
    if (tenantId) {
        window.Echo.private(`tenant.${tenantId}.dashboard`)
            .listen('.TenantAuthStatusUpdated', (eventPayload) => {
                window.handleTenantAuthStatusUpdate(eventPayload);
            });

        listenToModuleChannel(`tenant.${tenantId}.modules`);
    } else {
        listenToModuleChannel('modules');
    }

    const connection = window.Echo.connector?.pusher?.connection;
    if (connection) {
        const mapState = (state) => {
            if (state === 'connected') return { state: 'connected', label: 'Terhubung', tone: 'success' };
            if (state === 'connecting') return { state: 'connecting', label: 'Menghubungkan...', tone: 'warning' };
            return { state: 'disconnected', label: 'Terputus', tone: 'danger' };
        };

        window.updateRealtimeConnectionStatus(mapState(connection.state));

        connection.bind('state_change', ({ current }) => {
            window.updateRealtimeConnectionStatus(mapState(current));
        });

        connection.bind('error', () => {
            window.updateRealtimeConnectionStatus({ state: 'error', label: 'Gangguan Koneksi', tone: 'danger' });
        });
    }
}
