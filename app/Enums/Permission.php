<?php

namespace App\Enums;

enum Permission: string
{
    case MonitoringDashboardView = 'monitoring.dashboard.view';
    case MonitoringMaintenanceReportView = 'monitoring.maintenance-report.view';
    case MonitoringMaintenanceReportExport = 'monitoring.maintenance-report.export';
    case MonitoringSlaView = 'monitoring.sla-monitoring.view';

    case FacilityBuildingsView = 'facility.buildings.view';
    case FacilityBuildingsManage = 'facility.buildings.manage';
    case FacilityRoomsView = 'facility.rooms.view';
    case FacilityRoomsManage = 'facility.rooms.manage';
    case FacilityFacilitiesView = 'facility.facilities.view';
    case FacilityFacilitiesManage = 'facility.facilities.manage';

    case LocationLocationsView = 'location-and-category.locations.view';
    case LocationLocationsManage = 'location-and-category.locations.manage';
    case LocationFacilityCategoriesView = 'location-and-category.facility-categories.view';
    case LocationFacilityCategoriesManage = 'location-and-category.facility-categories.manage';
    case LocationDamageCategoriesView = 'location-and-category.damage-categories.view';
    case LocationDamageCategoriesManage = 'location-and-category.damage-categories.manage';

    case ReportingReportsView = 'reporting.reports.view';
    case ReportingReportsViewAll = 'reporting.reports.view-all';
    case ReportingReportsCreate = 'reporting.reports.create';
    case ReportingReportsManageAll = 'reporting.reports.manage-all';
    case ReportingReportsVerify = 'reporting.reports.verify';
    case ReportingReportEvidenceView = 'reporting.report-evidence.view';
    case ReportingPrioritiesView = 'reporting.report-priorities.view';
    case ReportingPrioritiesManage = 'reporting.report-priorities.manage';

    case MaintenanceOfficersView = 'maintenance.officers.view';
    case MaintenanceOfficersManage = 'maintenance.officers.manage';
    case MaintenanceAssignmentsView = 'maintenance.assignments.view';
    case MaintenanceAssignmentsViewAll = 'maintenance.assignments.view-all';
    case MaintenanceAssignmentsManage = 'maintenance.assignments.manage';
    case MaintenanceSchedulesView = 'maintenance.schedules.view';

    case RepairRepairsView = 'repair.repairs.view';
    case RepairRepairsViewAll = 'repair.repairs.view-all';
    case RepairRepairsManage = 'repair.repairs.manage';
    case RepairRepairsDelete = 'repair.repairs.delete';
    case RepairMaterialsView = 'repair.materials.view';
    case RepairMaterialsManage = 'repair.materials.manage';
    case RepairCostsView = 'repair.costs.view';

    case SupportingAnnouncementsView = 'supporting.announcements.view';
    case SupportingAnnouncementsManage = 'supporting.announcements.manage';
    case SupportingFeedbackView = 'supporting.feedback.view';
    case SupportingFeedbackCreate = 'supporting.feedback.create';
    case SupportingFeedbackRespond = 'supporting.feedback.respond';
    case SupportingFeedbackDeleteAny = 'supporting.feedback.delete-any';
    case SupportingCampaignsView = 'supporting.campaigns.view';
    case SupportingCampaignsManage = 'supporting.campaigns.manage';

    case UsersAndAccessUsersManage = 'users-and-access.users.manage';
    case UsersAndAccessRolesManage = 'users-and-access.roles.manage';
    case UsersAndAccessAddressesManage = 'users-and-access.user-addresses.manage';
}
