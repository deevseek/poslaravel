import './bootstrap';

window.refreshDashboardWidgets = window.refreshDashboardWidgets ?? ((eventPayload) => {
    window.dispatchEvent(new CustomEvent('dashboard-realtime', { detail: eventPayload }));
});

if (window.Echo) {
    window.Echo.private('dashboard')
        .listen('.DashboardRealtimeEvent', (eventPayload) => {
            window.refreshDashboardWidgets(eventPayload);
        });
}
