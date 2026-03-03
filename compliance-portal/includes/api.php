<?php
function apiRequest($url, $method = 'GET', $data = null, $token = null) {
    $ch = curl_init();
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($token) $headers[] = 'Authorization: Bearer ' . $token;

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    } elseif (in_array($method, ['PUT', 'PATCH', 'DELETE'])) {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($data) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);
    $result['http_code'] = $httpCode;
    return $result;
}

function complianceLogin($email, $password) {
    return apiRequest(AUTH_SERVICE_URL . '/api/auth/login', 'POST', ['email' => $email, 'password' => $password]);
}

function getAllReports($token, $params = []) {
    $query = http_build_query($params);
    return apiRequest(REPORT_SERVICE_URL . '/api/reports?' . $query, 'GET', null, $token);
}

function getReportById($id, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $id, 'GET', null, $token);
}

function updateReportStatus($id, $status, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $id . '/status', 'PATCH', ['status' => $status], $token);
}

function updateReportPriority($id, $priority, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $id . '/priority', 'PATCH', ['priority' => $priority], $token);
}

function assignReport($id, $userId, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $id . '/assign', 'PATCH', ['assigned_to' => $userId], $token);
}

function getDashboardStats($token) {
    return apiRequest(ANALYTICS_SERVICE_URL . '/api/analytics/dashboard', 'GET', null, $token);
}

function getMessages($reportId, $token) {
    return apiRequest(MESSAGING_SERVICE_URL . '/api/messages/report/' . $reportId, 'GET', null, $token);
}

function sendMessage($reportId, $message, $token, $attachmentFileId = null) {
    $data = ['report_id' => $reportId, 'message' => $message];
    if ($attachmentFileId) {
        $data['attachment_file_id'] = $attachmentFileId;
    }
    return apiRequest(MESSAGING_SERVICE_URL . '/api/messages', 'POST', $data, $token);
}

function getInternalNotes($reportId, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $reportId . '/notes', 'GET', null, $token);
}

function addInternalNote($reportId, $note, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $reportId . '/notes', 'POST', ['note' => $note], $token);
}

function getAllTags($token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/tags', 'GET', null, $token);
}

function getReportTags($reportId, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $reportId . '/tags', 'GET', null, $token);
}

function addTagToReport($reportId, $tagId, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $reportId . '/tags', 'POST', ['tag_id' => $tagId], $token);
}

function removeTagFromReport($reportId, $tagId, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $reportId . '/tags/' . $tagId, 'DELETE', null, $token);
}

function createTag($name, $color, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/tags', 'POST', ['name' => $name, 'color' => $color], $token);
}

function deleteTag($tagId, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/tags/' . $tagId, 'DELETE', null, $token);
}

function getAllUsers($token) {
    return apiRequest(USER_MANAGEMENT_SERVICE_URL . '/users', 'GET', null, $token);
}

function getEvidenceFiles($reportId, $token) {
    return apiRequest(FILE_SERVICE_URL . '/api/files/report/' . $reportId . '/evidence', 'GET', null, $token);
}

function getReportTimeline($reportId, $token) {
    return apiRequest(REPORT_SERVICE_URL . '/api/reports/' . $reportId . '/timeline', 'GET', null, $token);
}

function uploadFile($reportId, $fileData, $token) {
    // Note: File uploads need to be handled differently (multipart/form-data)
    // This will be handled via JavaScript fetch API in the frontend
    return apiRequest(FILE_SERVICE_URL . '/api/files/upload', 'POST', $fileData, $token);
}

function deleteFile($fileId, $token) {
    return apiRequest(FILE_SERVICE_URL . '/api/files/' . $fileId, 'DELETE', null, $token);
}

/**
 * Get all active companies
 */
function getAllCompanies($token) {
    $url = SETTINGS_SERVICE_URL . '/api/companies';

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

/**
 * Get all active reporter types
 */
function getAllReporterTypes($token) {
    $url = SETTINGS_SERVICE_URL . '/api/reporter-types';

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}

/**
 * Get company by ID (internal route - no auth needed)
 */
function getCompanyById($id, $token = null) {
    return apiRequest(SETTINGS_SERVICE_URL . '/api/internal/companies/' . $id, 'GET', null, null);
}

/**
 * Get reporter type by ID (internal route - no auth needed)
 */
function getReporterTypeById($id, $token = null) {
    return apiRequest(SETTINGS_SERVICE_URL . '/api/internal/reporter-types/' . $id, 'GET', null, null);
}

/**
 * Get report files/attachments
 */
function getReportFiles($reportId, $token) {
    return apiRequest(FILE_SERVICE_URL . '/api/files/report/' . $reportId, 'GET', null, $token);
}
