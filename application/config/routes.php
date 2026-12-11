<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| URI ROUTING
| -------------------------------------------------------------------------
| This file lets you re-map URI requests to specific controller functions.
|
| Typically there is a one-to-one relationship between a URL string
| and its corresponding controller class/method. The segments in a
| URL normally follow this pattern:
|
|	example.com/class/method/id/
|
| In some instances, however, you may want to remap this relationship
| so that a different class/function is called than the one
| corresponding to the URL.
|
| Please see the user guide for complete details:
|
|	https://codeigniter.com/userguide3/general/routing.html
|
| -------------------------------------------------------------------------
| RESERVED ROUTES
| -------------------------------------------------------------------------
|
| There are three reserved routes:
|
|	$route['default_controller'] = 'welcome';
|
| This route indicates which controller class should be loaded if the
| URI contains no data. In the above example, the "welcome" class
| would be loaded.
|
|	$route['404_override'] = 'errors/page_missing';
|
| This route will tell the Router which controller/method to use if those
| provided in the URL cannot be matched to a valid route.
|
|	$route['translate_uri_dashes'] = FALSE;
|
| This is not exactly a route, but allows you to automatically route
| controller and method names that contain dashes. '-' isn't a valid
| class or method name character, so it requires translation.
| When you set this option to TRUE, it will replace ALL dashes in the
| controller and method URI segments.
|
| Examples:	my-controller/index	-> my_controller/index
|		my-controller/my-method	-> my_controller/my_method
*/
$route['default_controller'] = 'welcome';
$route['404_override'] = '';
$route['translate_uri_dashes'] = FALSE;
$route['api/ingest'] = 'api/ingest';
$route['api/status'] = 'api/status';
$route['api/weather'] = 'api/weather';
$route['api/monitor/status'] = 'api/status';
$route['login'] = 'auth/login';
$route['login/resident'] = 'auth/login';
$route['forgot-password'] = 'auth/forgot_password';
$route['reset-password'] = 'auth/reset_password';
$route['signup'] = 'auth/signup';
$route['signup/check-username'] = 'auth/check_username';
$route['verification-pending'] = 'auth/verification_pending';
$route['verification/resend'] = 'auth/resend_verification';
$route['verification/confirm'] = 'auth/verify_email_code';
$route['verify-email/(:any)'] = 'auth/verify_email/$1';
$route['register'] = 'auth/signup';
$route['logout'] = 'auth/logout';
$route['api/sync'] = 'api/sync';
$route['api/notifications'] = 'api/notifications';
$route['api/notifications/read'] = 'api/notifications_read';
$route['api/notifications/read_all'] = 'api/notifications_read_all';
$route['api/notifications/push_status'] = 'api/notifications_push_status';
$route['api/notifications/push_subscription'] = 'api/notifications_push_subscription';
$route['api/notifications/push_test'] = 'api/notifications_push_test';
$route['admin'] = 'admin';
$route['admin/forgot-password'] = 'admin/forgot_password';
$route['admin/reset-password'] = 'admin/reset_password';
$route['admin/restart-login/(:any)'] = 'admin/restart_login/$1';
$route['admin/sync'] = 'admin/sync';
$route['admin/delete_pending_readings'] = 'admin/delete_pending_readings';
$route['admin/pull_cloud_readings'] = 'admin/pull_cloud_readings';
$route['admin/pull_cloud_users'] = 'admin/pull_cloud_users';
$route['admin/auto_sync'] = 'admin/auto_sync';
$route['admin/analytics-chart-export'] = 'admin/analytics_chart_export';
$route['admin/history_export'] = 'admin/history_export';
$route['admin/history_export_pdf'] = 'admin/history_export_pdf';
$route['admin/reports_export'] = 'admin/reports_export';
$route['admin/reports_export_pdf'] = 'admin/reports_export_pdf';
$route['admin/alerts_export'] = 'admin/alerts_export';
$route['admin/residents_export'] = 'admin/residents_export';
$route['admin/residents_export_pdf'] = 'admin/residents_export_pdf';
$route['admin/community-reports'] = 'admin/community_reports';
$route['admin/community_reports_export'] = 'admin/community_reports_export';
$route['admin/community-reports-export-pdf'] = 'admin/community_reports_export_pdf';
$route['admin/family-plans'] = 'admin/family_plans';
$route['admin/community-report-photo/(:num)'] = 'admin/community_report_photo/$1';
$route['admin/resident-profile-image/(:num)'] = 'admin/resident_profile_image/$1';
$route['admin/alert_acknowledge_all'] = 'admin/alert_acknowledge_all';
$route['admin/(:any)'] = 'admin/$1';
$route['admin/(:any)/(:num)'] = 'admin/$1/$2';
$route['portal'] = 'portal';
$route['portal/announcements'] = 'portal/announcements';
$route['portal/go-bag'] = 'portal/go_bag';
$route['portal/family-plan/status'] = 'portal/family_plan_status';
$route['portal/family-plan/share'] = 'portal/family_plan_share';
$route['portal/family-plan/revoke'] = 'portal/family_plan_revoke';
$route['portal/profile'] = 'portal/profile';
$route['portal/profile-image'] = 'portal/profile_image';
$route['portal/help'] = 'portal/help';
$route['portal/evacuation-centers'] = 'portal/evacuation_centers';
$route['portal/reports'] = 'portal/reports';
$route['portal/report-photo/(:num)'] = 'portal/report_photo/$1';
$route['announcements'] = 'welcome/announcements';
$route['announcement-image/([a-f0-9]{32}\.(?:jpg|jpeg|png|webp))'] = 'welcome/announcement_image/$1';
$route['hazard-image/([a-f0-9]{32}\.(?:jpg|jpeg|png|webp))'] = 'welcome/hazard_image/$1';
$route['evacuation-center-image/([a-f0-9]{32}\.(?:jpg|jpeg|png|webp))'] = 'welcome/evacuation_center_image/$1';
$route['about'] = 'welcome/about';
