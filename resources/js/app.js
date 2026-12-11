import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import monitoringAndAnalyticDashboard from './components/monitoring-and-analytic-dashboard';
import monitoringAndAnalyticMaintenanceReport from './components/monitoring-and-analytic-maintenance-report';
import usersNotifications from './components/users-notifications';
import supportingFeedback from './components/supporting-feedback';
import reportingReportEvidence from './components/reporting-report-evidence';
import materialRepeater from './components/repair-materials';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('monitoringAndAnalyticDashboard', monitoringAndAnalyticDashboard);
Alpine.data('monitoringAndAnalyticMaintenanceReport', monitoringAndAnalyticMaintenanceReport);
Alpine.data('usersNotifications', usersNotifications);
Alpine.data('supportingFeedback', supportingFeedback);
Alpine.data('reportingReportEvidence', reportingReportEvidence);
Alpine.data('materialRepeater', materialRepeater);

Alpine.start();
