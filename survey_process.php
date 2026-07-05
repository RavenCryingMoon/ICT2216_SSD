<?php
ob_start();
header('Content-Type: application/json');
require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';
require_once 'error_helper.php';

requireCsrf();

$response = ['success' => false, 'message' => ''];

try {
    $db = Database::getInstance()->getConnection();

    $usage    = trim($_POST['usage'] ?? '');
    $budget   = trim($_POST['budget'] ?? '');
    $priority = trim($_POST['priority'] ?? '');
    $os       = trim($_POST['os'] ?? '');

    $allowed_usage    = ['creator','gaming','business','student','minimal'];
    $allowed_budget   = ['value','mid','premium'];
    $allowed_priority = ['camera','battery','performance','portability'];
    $allowed_os       = ['android','ios','flexible'];

    if (!in_array($usage,    $allowed_usage))    throw new Exception('Invalid usage value.');
    if (!in_array($budget,   $allowed_budget))   throw new Exception('Invalid budget value.');
    if (!in_array($priority, $allowed_priority)) throw new Exception('Invalid priority value.');
    if (!in_array($os,       $allowed_os))       throw new Exception('Invalid OS value.');

    // Generate recommendation (same logic as survey.js but server-side)
    $headline    = 'Balanced everyday pick';
    $suggestions = ['Samsung Galaxy S series', 'Xiaomi T series'];

    if ($usage === 'creator')  { $headline = 'Creator ready flagship';    $suggestions = ['Samsung Galaxy Ultra', 'Huawei Mate series']; }
    if ($usage === 'gaming')   { $headline = 'Performance focused';        $suggestions = ['Xiaomi T Pro', 'Samsung Galaxy S series']; }
    if ($usage === 'business') { $headline = 'Productivity focused';       $suggestions = ['Samsung Galaxy S series', 'Apple iPhone Pro']; }
    if ($usage === 'student')  { $headline = 'Value with versatility';     $suggestions = ['Samsung Galaxy A series', 'Xiaomi T series']; }
    if ($usage === 'minimal')  { $headline = 'Simple and efficient';       $suggestions = ['Apple iPhone', 'Samsung Galaxy A series']; }
    if ($budget === 'value')   { $suggestions = array_map(fn($s) => "$s (value tier)", $suggestions); }
    if ($budget === 'premium') { $suggestions = array_map(fn($s) => "$s (premium tier)", $suggestions); }

    $suggestions_json = json_encode($suggestions);

    // Save to DB (nullable user_id for guests)
    $user_id = isLoggedIn() ? getCurrentUserId() : null;
    $stmt = $db->prepare("INSERT INTO survey_responses (user_id, usage_type, budget, priority, os_preference, headline, suggestions) VALUES (?,?,?,?,?,?,?)");
    $stmt->bind_param('issssss', $user_id, $usage, $budget, $priority, $os, $headline, $suggestions_json);
    $stmt->execute();

    $response = [
        'success'     => true,
        'headline'    => $headline,
        'suggestions' => $suggestions,
        'priority'    => $priority,
        'os'          => $os,
    ];
} catch (Exception $e) {
    error_log("survey_process: " . $e->getMessage());
    $response['message'] = safeErrorMessage($e);
}

ob_end_clean();
echo json_encode($response); // nosemgrep: php.lang.security.injection.echoed-request.echoed-request
