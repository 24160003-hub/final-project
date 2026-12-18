
import './bootstrap';
import './ev-yemen-laravel';

if (document.body.dataset.page === 'reports') {
    import('./admin-reports-dashboard').then(({ initAdminReports }) => initAdminReports());
}
