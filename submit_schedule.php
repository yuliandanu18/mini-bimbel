<?php
require 'config.php'; require_login();
require_perm('dashboard.view');
require_perm('schedule.submit');
log_action('schedule.submit', ['schedule_id'=>$id]);

if (!any_role(['kepala_akademik','admin'])) { http_response_code(403); die('Forbidden'); }
$id = (int)($_GET['id'] ?? 0);
$pdo->prepare("UPDATE teaching_schedules SET status='submitted' WHERE id=? AND status='draft'")->execute([$id]);
header('Location: schedules.php');
