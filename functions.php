<?php
require_once 'vendor/autoload.php'; // For Composer packages

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Login to the LabVision portal
 */
function login($username, $password) {
    try {
        $cookieJar = new CookieJar();
        $client = new Client([
            'cookies' => $cookieJar,
            'verify' => false,
            'allow_redirects' => true
        ]);
        
        // First, get the login page to establish session
        $client->get('https://upnet.up.ac.za/veralab/login');
        
        // Attempt login
        $response = $client->post('https://upnet.up.ac.za/veralab/j_security_check', [
            'form_params' => [
                'j_username' => $username,
                'j_password' => $password
            ]
        ]);
        
        // Check if login was successful
        $finalUrl = (string) $response->getHeaderLine('X-Guzzle-Effective-Url');
        if (strpos($finalUrl, 'login_error') !== false) {
            logError("Login failed for user: $username");
            return false;
        }
        
        logError("Login successful for user: $username");
        
        // Store cookies in session for later use
        $_SESSION['cookies'] = $cookieJar->toArray();
        
        return true;
    } catch (Exception $e) {
        logError("Login exception: " . $e->getMessage());
        return false;
    }
}

/**
 * Scrape data from the stats page
 */
function scrapeData($username, $password) {
    try {
        // Recreate cookie jar from session
        $cookieJar = CookieJar::fromArray(
            array_column($_SESSION['cookies'] ?? [], 'Value', 'Name'),
            'upnet.up.ac.za'
        );
        
        $client = new Client([
            'cookies' => $cookieJar,
            'verify' => false,
            'allow_redirects' => true
        ]);
        
        // Fetch the stats page
        $response = $client->get('https://upnet.up.ac.za/veralab/self-service-stats');
        $html = (string) $response->getBody();
        
        // Save debug HTML
        file_put_contents('debug_page.html', $html);
        logError("Saved debug HTML to debug_page.html");
        
        // Parse HTML
        $crawler = new Crawler($html);
        
        // Extract lab status data
        $labStatusData = [];
        try {
            $labStatusTable = $crawler->filter('h3:contains("Lab Status")')->nextAll()->filter('table')->first();
            $labStatusData = extractTableData($labStatusTable);
        } catch (Exception $e) {
            logError("Could not find Lab Status table: " . $e->getMessage());
        }
        
        // Extract open shifts data
        $openShiftsData = [];
        try {
            $openShiftsTable = $crawler->filter('h3:contains("Users with Open Shifts")')->nextAll()->filter('table')->first();
            $openShiftsData = extractTableData($openShiftsTable);
        } catch (Exception $e) {
            logError("Could not find Open Shifts table: " . $e->getMessage());
        }
        
        // Save to database
        saveDataToDb($labStatusData, $openShiftsData);
        
        return [
            'lab_status' => $labStatusData,
            'open_shifts' => $openShiftsData
        ];
        
    } catch (Exception $e) {
        logError("Scraping exception: " . $e->getMessage());
        return [
            'lab_status' => [],
            'open_shifts' => []
        ];
    }
}

/**
 * Extract data from HTML table
 */
function extractTableData(Crawler $table) {
    $data = [];
    $headers = [];
    
    try {
        // Extract headers
        $table->filter('thead tr th')->each(function (Crawler $th) use (&$headers) {
            $text = $th->filter('a')->count() > 0 
                ? $th->filter('a')->text() 
                : ($th->filter('span')->count() > 0 
                    ? $th->filter('span')->text() 
                    : $th->text());
            $headers[] = trim($text);
        });
        
        // Extract rows
        $table->filter('tbody tr')->each(function (Crawler $tr) use (&$data, $headers) {
            $rowData = [];
            $tr->filter('td')->each(function (Crawler $td, $i) use (&$rowData, $headers) {
                if ($i < count($headers)) {
                    $text = $td->filter('span')->count() > 0 
                        ? $td->filter('span')->text() 
                        : $td->text();
                    $rowData[$headers[$i]] = trim($text);
                }
            });
            if (!empty($rowData)) {
                $data[] = $rowData;
            }
        });
    } catch (Exception $e) {
        logError("Error extracting table data: " . $e->getMessage());
    }
    
    return $data;
}

/**
 * Save scraped data to database
 */
function saveDataToDb($labStatusData, $openShiftsData) {
    try {
        $db = new PDO('sqlite:' . DB_PATH);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $timestamp = date('Y-m-d H:i:s');
        
        // Save lab status data
        $stmt = $db->prepare("
            INSERT INTO lab_status 
            (room, vacant, occupied, connected, offline, unavailable, total, timestamp) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($labStatusData as $lab) {
            $stmt->execute([
                $lab['Room'] ?? '',
                intval($lab['Vacant'] ?? 0),
                intval($lab['Occupied'] ?? 0),
                intval($lab['Connected'] ?? 0),
                intval($lab['Offline'] ?? 0),
                intval($lab['Unavailable'] ?? 0),
                intval($lab['Total'] ?? 0),
                $timestamp
            ]);
        }
        
        // Save open shifts data
        $stmt = $db->prepare("
            INSERT INTO open_shifts 
            (username, first_name, last_name, ip_address, shift_started, timestamp) 
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($openShiftsData as $shift) {
            $stmt->execute([
                $shift['Username'] ?? '',
                $shift['First Name'] ?? '',
                $shift['Last Name'] ?? '',
                $shift['Sign On IP Address'] ?? '',
                $shift['Shift Started'] ?? '',
                $timestamp
            ]);
        }
        
        logError("Data saved to database successfully");
    } catch (PDOException $e) {
        logError("Database save error: " . $e->getMessage());
    }
}
?>