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


const notificationDebug = (message, context = {}) => {
    console.info(`[NotificationCenter] ${message}`, context);
};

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
                    this.addRealtimeTenantAuthNotification(pendingTenantAuthStatusEvent);
                }
            });

            setInterval(() => {
                this.load();
            }, 60000);

            window.addEventListener('notification-refresh', () => {
                this.load();
            });

            window.addEventListener('tenant-auth-status-updated', (event) => {
                this.addRealtimeTenantAuthNotification(event.detail);
            });
        },

        async toggleOpen() {
            this.open = !this.open;

            if (!this.open) {
                return;
            }

            await this.load();
            this.markTenantAuthNotificationsRead();
            this.markAttendanceNotificationsRead();
            this.markPricelistGatewayNotificationsRead();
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

                this.items = this.applyReadStatuses(Array.isArray(data.items) ? data.items : []);
                this.total = this.adjustTotalForReadNotifications(Number(data.total || 0), this.items);
            } catch (error) {
                this.total = 0;
                this.items = [];
                this.error = 'Gagal memuat notifikasi';
            } finally {
                this.loading = false;
            }
        },

        addRealtimeTenantAuthNotification(payload) {
            const log = payload?.log;
            const tenant = payload?.tenant;
            const currentTenantId = document.body?.dataset?.tenantId;
            const currentUserId = document.body?.dataset?.authUserId;
            const eventUserId = log?.user?.id ? String(log.user.id) : null;

            if (!log || !['login', 'logout'].includes(log.event) || !tenant || String(tenant.id) !== String(currentTenantId || '')) {
                return;
            }

            const isCurrentUser = eventUserId && eventUserId === String(currentUserId || '');
            const displayName = isCurrentUser ? 'Anda' : (log.user?.name || log.user?.email || 'User lain');
            const isLogin = log.event === 'login';
            const itemType = `tenant_auth_${log.id || Date.now()}`;
            const realtimeItem = {
                type: itemType,
                tone: isLogin ? 'info' : 'warning',
                icon: isLogin ? 'fa-right-to-bracket' : 'fa-right-from-bracket',
                title: `${displayName} baru ${isLogin ? 'login' : 'logout'}`,
                message: `${displayName} ${isLogin ? 'login ke' : 'logout dari'} tenant ini${log.occurred_at_human ? ` pada ${log.occurred_at_human}` : ''}.`,
                url: this.dashboardUrl,
                count: 1,
                status: this.isTenantAuthNotificationRead(itemType) ? 'Terbaca' : 'Belum dibaca',
            };

            const alreadyListed = this.items.some((item) => item.type === realtimeItem.type);
            const alreadyRead = this.isTenantAuthNotificationRead(realtimeItem.type);

            this.items = [
                realtimeItem,
                ...this.items.filter((item) => item.type !== realtimeItem.type),
            ].slice(0, 10);
            this.total = Number(this.total || 0) + (alreadyListed || alreadyRead ? 0 : 1);

            if (this.open) {
                this.markTenantAuthNotificationsRead();
                this.markAttendanceNotificationsRead();
                this.markPricelistGatewayNotificationsRead();
            }
        },

        tenantAuthReadStorageKey() {
            const tenantId = document.body?.dataset?.tenantId || 'central';
            const userId = document.body?.dataset?.authUserId || 'guest';

            return `tenant-auth-notifications-read:${tenantId}:${userId}`;
        },

        tenantAuthReadSet() {
            try {
                const stored = JSON.parse(localStorage.getItem(this.tenantAuthReadStorageKey()) || '[]');
                return new Set(Array.isArray(stored) ? stored : []);
            } catch (error) {
                return new Set();
            }
        },

        isTenantAuthNotification(item) {
            return typeof item?.type === 'string' && item.type.startsWith('tenant_auth_');
        },

        isTenantAuthNotificationRead(type) {
            return this.tenantAuthReadSet().has(type);
        },

        attendanceReadStorageKey() {
            const tenantId = document.body?.dataset?.tenantId || 'central';
            const userId = document.body?.dataset?.authUserId || 'guest';

            return `attendance-notifications-read:${tenantId}:${userId}`;
        },

        attendanceReadSet() {
            try {
                const stored = JSON.parse(localStorage.getItem(this.attendanceReadStorageKey()) || '[]');
                return new Set(Array.isArray(stored) ? stored : []);
            } catch (error) {
                return new Set();
            }
        },

        isAttendanceNotification(item) {
            return typeof item?.type === 'string' && item.type.startsWith('attendance_');
        },

        isAttendanceNotificationRead(type) {
            return this.attendanceReadSet().has(type);
        },

        pricelistGatewayReadStorageKey() {
            const tenantId = document.body?.dataset?.tenantId || 'central';
            const userId = document.body?.dataset?.authUserId || 'guest';

            return `pricelist-gateway-notifications-read:${tenantId}:${userId}`;
        },

        pricelistGatewayReadSet() {
            try {
                const stored = JSON.parse(localStorage.getItem(this.pricelistGatewayReadStorageKey()) || '[]');
                return new Set(Array.isArray(stored) ? stored : []);
            } catch (error) {
                return new Set();
            }
        },

        isPricelistGatewayNotification(item) {
            return typeof item?.type === 'string' && item.type.startsWith('pricelist_gateway_');
        },

        isPricelistGatewayNotificationRead(type) {
            return this.pricelistGatewayReadSet().has(type);
        },

        isReadableNotification(item) {
            return this.isTenantAuthNotification(item) || this.isAttendanceNotification(item) || this.isPricelistGatewayNotification(item);
        },

        isNotificationRead(item) {
            if (this.isTenantAuthNotification(item)) {
                return this.isTenantAuthNotificationRead(item.type);
            }

            if (this.isAttendanceNotification(item)) {
                return this.isAttendanceNotificationRead(item.type);
            }

            if (this.isPricelistGatewayNotification(item)) {
                return this.isPricelistGatewayNotificationRead(item.type);
            }

            return false;
        },

        applyReadStatuses(items) {
            return items.map((item) => {
                if (!this.isReadableNotification(item) || !this.isNotificationRead(item)) {
                    return item;
                }

                return { ...item, status: 'Terbaca' };
            });
        },

        adjustTotalForReadNotifications(total, items) {
            const readCount = items
                .filter((item) => this.isReadableNotification(item) && item.status === 'Terbaca')
                .reduce((sum, item) => sum + Number(item.count || 1), 0);

            return Math.max(0, total - readCount);
        },

        markTenantAuthNotificationsRead() {
            const readSet = this.tenantAuthReadSet();
            let newlyReadCount = 0;

            this.items = this.items.map((item) => {
                if (!this.isTenantAuthNotification(item) || readSet.has(item.type)) {
                    return item;
                }

                readSet.add(item.type);
                newlyReadCount += Number(item.count || 1);

                return { ...item, status: 'Terbaca' };
            });

            localStorage.setItem(this.tenantAuthReadStorageKey(), JSON.stringify([...readSet].slice(-100)));
            this.total = Math.max(0, Number(this.total || 0) - newlyReadCount);
        },

        markAttendanceNotificationsRead() {
            const readSet = this.attendanceReadSet();
            let newlyReadCount = 0;

            this.items = this.items.map((item) => {
                if (!this.isAttendanceNotification(item) || readSet.has(item.type)) {
                    return item;
                }

                readSet.add(item.type);
                newlyReadCount += Number(item.count || 1);

                return { ...item, status: 'Terbaca' };
            });

            localStorage.setItem(this.attendanceReadStorageKey(), JSON.stringify([...readSet].slice(-100)));
            this.total = Math.max(0, Number(this.total || 0) - newlyReadCount);
        },



        markPricelistGatewayNotificationsRead() {
            const readSet = this.pricelistGatewayReadSet();
            let newlyReadCount = 0;

            this.items = this.items.map((item) => {
                if (!this.isPricelistGatewayNotification(item) || readSet.has(item.type)) {
                    return item;
                }

                readSet.add(item.type);
                newlyReadCount += Number(item.count || 1);

                return { ...item, status: 'Terbaca' };
            });

            localStorage.setItem(this.pricelistGatewayReadStorageKey(), JSON.stringify([...readSet].slice(-100)));
            this.total = Math.max(0, Number(this.total || 0) - newlyReadCount);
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
    notificationDebug('received TenantAuthStatusUpdated broadcast', eventPayload);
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
    notificationDebug('echo bootstrap', { tenantId, echoAvailable: true });
    if (tenantId) {
        notificationDebug('subscribing tenant dashboard channel', { channel: `tenant.${tenantId}.dashboard` });
        window.Echo.private(`tenant.${tenantId}.dashboard`)
            .subscribed(() => {
                notificationDebug('tenant dashboard channel subscribed', { channel: `tenant.${tenantId}.dashboard` });
            })
            .error((error) => {
                console.error('[NotificationCenter] tenant dashboard channel subscription failed', error);
            })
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

        notificationDebug('echo connection initial state', { state: connection.state });
        window.updateRealtimeConnectionStatus(mapState(connection.state));

        connection.bind('state_change', ({ previous, current }) => {
            notificationDebug('echo connection state changed', { previous, current });
            window.updateRealtimeConnectionStatus(mapState(current));
        });

        connection.bind('error', (error) => {
            console.error('[NotificationCenter] echo connection error', error);
            window.updateRealtimeConnectionStatus({ state: 'error', label: 'Gangguan Koneksi', tone: 'danger' });
        });
    }
}
