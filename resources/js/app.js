import './bootstrap';

const themeStorageKey = 'pos-theme';

const applyTheme = (theme) => {
    const root = document.documentElement;
    const isDark = theme === 'dark';
    root.classList.toggle('dark', isDark);
    root.setAttribute('data-theme', theme);
};

const getInitialTheme = () => {
    const savedTheme = localStorage.getItem(themeStorageKey);
    if (savedTheme === 'dark' || savedTheme === 'light') {
        return savedTheme;
    }

    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
};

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
        const currentTheme = document.documentElement.classList.contains('dark') ? 'dark' : 'light';
        const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';

        applyTheme(nextTheme);
        localStorage.setItem(themeStorageKey, nextTheme);
        syncThemeUI(nextTheme);
    });
};

setupThemeToggle();

window.refreshDashboardWidgets = window.refreshDashboardWidgets ?? ((eventPayload) => {
    window.dispatchEvent(new CustomEvent('dashboard-realtime', { detail: eventPayload }));
});

window.handleModuleRealtimeUpdate = window.handleModuleRealtimeUpdate ?? ((eventPayload) => {
    window.dispatchEvent(new CustomEvent('modules-realtime', { detail: eventPayload }));
});

window.updateRealtimeConnectionStatus = window.updateRealtimeConnectionStatus ?? ((status) => {
    window.dispatchEvent(new CustomEvent('ws-connection-status', { detail: status }));
});

window.handleTenantAuthStatusUpdate = window.handleTenantAuthStatusUpdate ?? ((eventPayload) => {
    window.dispatchEvent(new CustomEvent('tenant-auth-status-updated', { detail: eventPayload }));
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
        })
        .listen('.TenantAuthStatusUpdated', (eventPayload) => {
            window.handleTenantAuthStatusUpdate(eventPayload);
        });

    const tenantId = document.body?.dataset?.tenantId;
    if (tenantId) {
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
