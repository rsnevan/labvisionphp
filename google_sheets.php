<?php
require_once 'vendor/autoload.php';
require_once 'config.php';

/**
 * Get Google Sheets client
 */
function getGoogleClient() {
    $client = new Google_Client();
    $client->setApplicationName('Lab Management System');
    $client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
    $client->setAuthConfig(GOOGLE_CREDENTIALS_PATH);
    $client->setAccessType('offline');
    $client->setPrompt('select_account consent');
    
    // Load previously authorized token
    if (file_exists(GOOGLE_TOKEN_PATH)) {
        $accessToken = json_decode(file_get_contents(GOOGLE_TOKEN_PATH), true);
        $client->setAccessToken($accessToken);
    }
    
    // Refresh token if expired
    if ($client->isAccessTokenExpired()) {
        if ($client->getRefreshToken()) {
            $client->fetchAccessTokenWithRefreshToken($client->getRefreshToken());
        } else {
            // Need to authorize
            return null;
        }
        
        // Save the token
        if (!file_exists(dirname(GOOGLE_TOKEN_PATH))) {
            mkdir(dirname(GOOGLE_TOKEN_PATH), 0700, true);
        }
        file_put_contents(GOOGLE_TOKEN_PATH, json_encode($client->getAccessToken()));
    }
    
    return $client;
}

/**
 * Get Google Sheets service
 */
function getGoogleSheetsService() {
    $client = getGoogleClient();
    if (!$client) {
        return null;
    }
    return new Google_Service_Sheets($client);
}

/**
 * Read data from Google Sheet
 */
function readSheetData($spreadsheetId, $range) {
    try {
        $service = getGoogleSheetsService();
        if (!$service) {
            return ['error' => 'Not authenticated with Google'];
        }
        
        $response = $service->spreadsheets_values->get($spreadsheetId, $range);
        $values = $response->getValues();
        
        if (empty($values)) {
            return [];
        }
        
        // Convert to associative array
        $headers = array_shift($values);
        $data = [];
        
        foreach ($values as $row) {
            // Pad row with empty values if needed
            while (count($row) < count($headers)) {
                $row[] = '';
            }
            $data[] = array_combine($headers, $row);
        }
        
        return $data;
    } catch (Exception $e) {
        logError("Read sheet error: " . $e->getMessage());
        return ['error' => $e->getMessage()];
    }
}

/**
 * Append data to Google Sheet
 */
function appendToSheet($spreadsheetId, $range, $values) {
    try {
        $service = getGoogleSheetsService();
        if (!$service) {
            return false;
        }
        
        $body = new Google_Service_Sheets_ValueRange([
            'values' => $values
        ]);
        
        $params = [
            'valueInputOption' => 'USER_ENTERED'
        ];
        
        $result = $service->spreadsheets_values->append(
            $spreadsheetId,
            $range,
            $body,
            $params
        );
        
        return true;
    } catch (Exception $e) {
        logError("Append sheet error: " . $e->getMessage());
        return false;
    }
}

/**
 * Update sheet data
 */
function updateSheetData($spreadsheetId, $range, $values) {
    try {
        $service = getGoogleSheetsService();
        if (!$service) {
            return false;
        }
        
        $body = new Google_Service_Sheets_ValueRange([
            'values' => $values
        ]);
        
        $params = [
            'valueInputOption' => 'USER_ENTERED'
        ];
        
        $result = $service->spreadsheets_values->update(
            $spreadsheetId,
            $range,
            $body,
            $params
        );
        
        return true;
    } catch (Exception $e) {
        logError("Update sheet error: " . $e->getMessage());
        return false;
    }
}

/**
 * Get Daily Fault Reports
 */
function getDailyFaultReports($limit = 50) {
    return readSheetData(DAILY_FAULT_REPORTS_SHEET_ID, "Sheet1!A1:Z$limit");
}

/**
 * Get Hourly Lab Checks
 */
function getHourlyLabChecks($limit = 50) {
    return readSheetData(HOURLY_LAB_CHECKS_SHEET_ID, "Sheet1!A1:Z$limit");
}

/**
 * Get Test Statistics
 */
function getTestStatistics($limit = 50) {
    return readSheetData(TEST_STATISTICS_SHEET_ID, "Sheet1!A1:Z$limit");
}

/**
 * Get OAuth authorization URL
 */
function getGoogleAuthUrl() {
    $client = new Google_Client();
    $client->setApplicationName('Lab Management System');
    $client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
    $client->setAuthConfig(GOOGLE_CREDENTIALS_PATH);
    $client->setAccessType('offline');
    $client->setPrompt('select_account consent');
    $client->setRedirectUri('http://' . $_SERVER['HTTP_HOST'] . '/google_callback.php');
    
    return $client->createAuthUrl();
}

/**
 * Handle OAuth callback
 */
function handleGoogleCallback($code) {
    $client = new Google_Client();
    $client->setApplicationName('Lab Management System');
    $client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
    $client->setAuthConfig(GOOGLE_CREDENTIALS_PATH);
    $client->setAccessType('offline');
    $client->setRedirectUri('http://' . $_SERVER['HTTP_HOST'] . '/google_callback.php');
    
    // Exchange authorization code for an access token
    $accessToken = $client->fetchAccessTokenWithAuthCode($code);
    $client->setAccessToken($accessToken);
    
    // Save the token
    if (!file_exists(dirname(GOOGLE_TOKEN_PATH))) {
        mkdir(dirname(GOOGLE_TOKEN_PATH), 0700, true);
    }
    file_put_contents(GOOGLE_TOKEN_PATH, json_encode($client->getAccessToken()));
    
    return true;
}
?>