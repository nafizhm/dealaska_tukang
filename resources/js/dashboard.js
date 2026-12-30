export function initializeDashboard() {
    document.querySelectorAll('[data-dashboard-detail]').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById(`dashboard-project-detail-${button.dataset.dashboardDetail}`)?.showModal();
        });
    });
}
