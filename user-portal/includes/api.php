<?php
// API Helper Functions

/**
 * Make HTTP request to API
 */
function apiRequest($url, $method = 'GET', $data = null, $token = null) {
    $ch = curl_init();

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json'
    ];

    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    } elseif ($method === 'PUT' || $method === 'PATCH' || $method === 'DELETE') {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);

    curl_close($ch);

    if ($error) {
        return [
            'success' => false,
            'error' => $error
        ];
    }

    $result = json_decode($response, true);
    $result['http_code'] = $httpCode;

    return $result;
}

/**
 * Get active form from Form Builder Service
 *
 * @param string $language Language code from session (default: 'en')
 * @return array API response
 */
function getActiveForm($language = 'en') {
    $url = FORM_BUILDER_SERVICE_URL . '/api/forms/active?language=' . urlencode($language);
    return apiRequest($url, 'GET');
}

/**
 * Create report credentials
 */
function createReportCredentials($password) {
    $url = AUTH_SERVICE_URL . '/api/auth/create-credentials';
    return apiRequest($url, 'POST', ['password' => $password]);
}

/**
 * Reporter login
 */
function reporterLogin($reportNumber, $password) {
    $url = AUTH_SERVICE_URL . '/api/auth/reporter-login';
    return apiRequest($url, 'POST', [
        'report_number' => $reportNumber,
        'password' => $password
    ]);
}

/**
 * Create new report
 */
function createReport($formId, $language, $answers, $reportNumber, $companyId = null, $reporterTypeId = null, $companyOtherText = null) {
    $url = REPORT_SERVICE_URL . '/api/reports';
    return apiRequest($url, 'POST', [
        'form_id' => $formId,
        'language' => $language,
        'answers' => $answers,
        'report_number' => $reportNumber,
        'company_id' => $companyId,
        'company_other_text' => $companyOtherText,
        'reporter_type_id' => $reporterTypeId
    ]);
}

/**
 * Get report details
 */
function getReport($reportNumber, $token) {
    $url = REPORT_SERVICE_URL . '/api/reports/number/' . $reportNumber;
    return apiRequest($url, 'GET', null, $token);
}

/**
 * Get messages for report
 */
function getMessages($reportId, $token) {
    $url = MESSAGING_SERVICE_URL . '/api/messages/report/' . $reportId;
    return apiRequest($url, 'GET', null, $token);
}

/**
 * Send message
 */
function sendMessage($reportId, $message, $token, $attachmentFileId = null) {
    $url = MESSAGING_SERVICE_URL . '/api/messages';
    $data = [
        'report_id' => $reportId,
        'message' => $message
    ];

    if ($attachmentFileId) {
        $data['attachment_file_id'] = $attachmentFileId;
    }

    return apiRequest($url, 'POST', $data, $token);
}

/**
 * Send verification code to email
 */
function sendVerificationCode($email, $code) {
    $url = NOTIFICATION_SERVICE_URL . '/api/notifications/send-verification-code';
    return apiRequest($url, 'POST', [
        'email' => $email,
        'code' => $code
    ]);
}

/**
 * Send report details email (one-time, no storage)
 */
function sendReportDetailsEmail($email, $reportNumber, $password) {
    $url = NOTIFICATION_SERVICE_URL . '/api/notifications/send-report-details';
    return apiRequest($url, 'POST', [
        'email' => $email,
        'report_number' => $reportNumber,
        'password' => $password
    ]);
}

/**
 * Generate strong password
 */
function generateStrongPassword($length = 12) {
    $uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $lowercase = 'abcdefghijklmnopqrstuvwxyz';
    $numbers = '0123456789';
    $special = '!@#$%^&*';

    $all = $uppercase . $lowercase . $numbers . $special;

    $password = '';
    $password .= $uppercase[random_int(0, strlen($uppercase) - 1)];
    $password .= $lowercase[random_int(0, strlen($lowercase) - 1)];
    $password .= $numbers[random_int(0, strlen($numbers) - 1)];
    $password .= $special[random_int(0, strlen($special) - 1)];

    for ($i = 4; $i < $length; $i++) {
        $password .= $all[random_int(0, strlen($all) - 1)];
    }

    return str_shuffle($password);
}

/**
 * Get all active companies
 */
function getActiveCompanies() {
    $url = SETTINGS_SERVICE_URL . '/api/public/companies';
    return apiRequest($url, 'GET');
}

/**
 * Get all active reporter types
 */
function getActiveReporterTypes() {
    $url = SETTINGS_SERVICE_URL . '/api/public/reporter-types';
    return apiRequest($url, 'GET');
}
