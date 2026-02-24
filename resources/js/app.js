import './bootstrap';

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
