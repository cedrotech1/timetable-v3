<?php
// Configuration
ini_set('max_execution_time', 0);
set_time_limit(0);
date_default_timezone_set('Africa/Kigali');
ob_implicit_flush(true);
ob_end_flush();

// Error reporting - suppress deprecation warnings
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', 1);

// HTML Header
echo "<!DOCTYPE html><html><head>
    <title>UR Programme Scraper</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .success { color: green; }
        .warning { color: orange; }
        .error { color: red; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; }
    </style>
</head><body>";
echo "<h1>University of Rwanda Programme Scraper</h1>";
echo "<p>Started at: " . date('Y-m-d H:i:s') . "</p>";
echo "<pre>";

function debugLog($message, $type = 'info') {
    $prefix = "[" . date('H:i:s') . "] ";
    switch ($type) {
        case 'error': $prefix .= "ERROR: "; break;
        case 'warning': $prefix .= "WARNING: "; break;
        case 'success': $prefix .= "SUCCESS: "; break;
    }
    echo $prefix . $message . "\n";
}

function fetchPage($url) {
    $ch = curl_init();
    $options = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 20, // Reduced timeout
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Safari/537.36",
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_FAILONERROR => true,
        CURLOPT_HTTPHEADER => [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
            'Accept-Language: en-US,en;q=0.5',
            'Cache-Control: no-cache'
        ]
    ];
    
    curl_setopt_array($ch, $options);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    if ($response === false || $httpCode !== 200) {
        $error = curl_error($ch);
        curl_close($ch);
        debugLog("Failed to fetch: $error", 'error');
        return null;
    }
    
    curl_close($ch);
    return $response;
}

function extractProgramDetails($html, $id) {
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    
    // Improved HTML loading without deprecated mb_convert_encoding
    $html = preg_replace('/<meta[^>]+charset=[^>]+>/i', '<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">', $html);
    $loaded = $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    
    if (!$loaded) {
        return ['error' => 'Failed to parse HTML'];
    }

    $xpath = new DOMXPath($dom);
    
    // More precise program title extraction
    $program = 'N/A';
    
    // First try: Look for the most likely heading structure
    $titleNodes = $xpath->query("//h1[not(contains(@class, 'page-title'))] | //h2[not(contains(@class, 'page-title'))]");
    
    // Second try: Look for text that appears to be a degree name
    if ($titleNodes->length === 0) {
        $titleNodes = $xpath->query("//*[contains(translate(text(), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'bsc') or 
                                    contains(translate(text(), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'bachelor') or
                                    contains(translate(text(), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'master') or
                                    contains(translate(text(), 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz'), 'phd')]");
    }
    
    // Filter results to get the most likely title
    foreach ($titleNodes as $node) {
        $text = trim($node->nodeValue);
        if (strlen($text) > 5 && 
            !preg_match('/page|home|welcome|for candidates|programme details/i', $text)) {
            $program = $text;
            break;
        }
    }

    // Extract other details
    $details = [
        'ID' => $id,
        'Program' => $program,
        'College' => 'N/A',
        'School' => 'N/A',
        'Campus' => 'N/A',
        'Degree_Type' => 'N/A',
        'URL' => "https://efiling.ur.ac.rw/programmes/$id"
    ];

    // Extract all label-value pairs
    $rows = $xpath->query("//div[contains(@class, 'row') or contains(@class, 'info-item')]");
    foreach ($rows as $row) {
        $label = $xpath->query(".//*[contains(@class, 'label') or contains(@class, 'key')]", $row);
        $value = $xpath->query(".//*[contains(@class, 'value') or contains(@class, 'val')]", $row);
        
        if ($label->length > 0 && $value->length > 0) {
            $labelText = trim(str_replace(':', '', $label[0]->nodeValue));
            $valueText = trim($value[0]->nodeValue);
            
            // Map labels to our fields (case-insensitive)
            $mapping = [
                '/college|faculty/i' => 'College',
                '/school|department/i' => 'School',
                '/location|campus/i' => 'Campus',
                '/degree[\s_-]?type|diploma/i' => 'Degree_Type',
                '/format|mode/i' => 'Format',
                '/fee|tuition/i' => 'Tuition_Fee'
            ];
            
            foreach ($mapping as $pattern => $field) {
                if (preg_match($pattern, strtolower($labelText))) {
                    $details[$field] = $valueText;
                    break;
                }
            }
        }
    }

    return $details;
}

// CSV Data Storage
$data = [];
$headers = ['ID', 'Program', 'College', 'School', 'Campus', 'Degree_Type', 'URL'];
$data[] = $headers;

// Main scraping loop with improved error handling
$startTime = time();
$successCount = 0;
$failCount = 0;
$retryIds = [];
$maxId = 286;
$delay = 3; // seconds between requests

for ($id = 1; $id <= $maxId; $id++) {
    $url = "https://efiling.ur.ac.rw/programmes/" . $id;
    debugLog("Processing ID $id... ");
    
    $html = fetchPage($url);
    
    if (!$html) {
        debugLog("❌ Failed to fetch - will retry later", 'error');
        $retryIds[] = $id;
        $data[] = [$id, 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', $url];
        $failCount++;
        sleep($delay);
        continue;
    }
    
    // Save HTML for debugging
    file_put_contents("debug_$id.html", $html);
    
    $details = extractProgramDetails($html, $id);
    
    if (isset($details['error'])) {
        debugLog("⚠ {$details['error']}", 'warning');
        $data[] = [$id, 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', $url];
        $failCount++;
    } else {
        debugLog("✅ {$details['Program']}", 'success');
        $data[] = [
            $details['ID'],
            $details['Program'],
            $details['College'],
            $details['School'],
            $details['Campus'],
            $details['Degree_Type'],
            $details['URL']
        ];
        $successCount++;
    }
    
    sleep($delay);
}

// Retry failed IDs with longer delay
if (!empty($retryIds)) {
    debugLog("\nRetrying failed IDs: " . implode(', ', $retryIds), 'warning');
    $retryDelay = 5; // Longer delay for retries
    
    foreach ($retryIds as $id) {
        $url = "https://efiling.ur.ac.rw/programmes/" . $id;
        debugLog("Retrying ID $id... ");
        
        $html = fetchPage($url);
        
        if (!$html) {
            debugLog("❌ Failed again", 'error');
            sleep($retryDelay);
            continue;
        }
        
        $details = extractProgramDetails($html, $id);
        
        if (isset($details['error'])) {
            debugLog("⚠ {$details['error']}", 'warning');
        } else {
            debugLog("✅ {$details['Program']}", 'success');
            // Update the previously failed row
            foreach ($data as &$row) {
                if ($row[0] == $id) {
                    $row = [
                        $details['ID'],
                        $details['Program'],
                        $details['College'],
                        $details['School'],
                        $details['Campus'],
                        $details['Degree_Type'],
                        $details['URL']
                    ];
                    $successCount++;
                    $failCount--;
                    break;
                }
            }
        }
        
        sleep($retryDelay);
    }
}

// Generate CSV
$filename = 'ur_programmes_' . date('Y-m-d_His') . '.csv';
$fp = fopen($filename, 'w');
fprintf($fp, "\xEF\xBB\xBF"); // UTF-8 BOM
foreach ($data as $row) {
    fputcsv($fp, $row);
}
fclose($fp);

// Summary
$totalTime = time() - $startTime;
debugLog("\nScraping Complete!", 'success');
debugLog("Total time: " . gmdate("H:i:s", $totalTime), 'info');
debugLog("Successfully scraped: $successCount programs", 'success');
debugLog("Failed to scrape: $failCount programs", $failCount > 0 ? 'error' : 'success');
debugLog("Download results: <a href='$filename' target='_blank'>$filename</a>", 'info');

echo "</pre></body></html>";