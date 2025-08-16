<?php
// Allow up to 20 minutes just in case
ini_set('max_execution_time', 1200);
set_time_limit(1200);

// Output CSV for download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="programme_details.csv"');

$output = fopen('php://output', 'w');
fputcsv($output, ['Campus', 'College', 'School', 'Program', 'Degree Type']);

function fetchPage($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_USERAGENT, "Mozilla/5.0");
    $response = curl_exec($ch);
    curl_close($ch);
    return $response ?: null;
}

function scrapeProgrammeDetails($id, $output) {
    $url = "https://efiling.ur.ac.rw/programmes/" . $id;
    $html = fetchPage($url);
    if (!$html) {
        return; // skip if not reachable
    }

    $dom = new DOMDocument();
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    // Program name
    $programNode = $xpath->query("//h2");
    $program = $programNode->length > 0 ? trim($programNode[0]->nodeValue) : "";

    // Details table or divs
    $details = [
        'Campus' => '',
        'College' => '',
        'School' => '',
        'Degree Type' => ''
    ];

    $labels = $xpath->query("//div[contains(@class,'programme-info')]//div[contains(@class,'label')]");
    $values = $xpath->query("//div[contains(@class,'programme-info')]//div[contains(@class,'value')]");

    for ($i = 0; $i < $labels->length; $i++) {
        $label = trim(str_replace(':', '', $labels[$i]->nodeValue));
        $value = trim($values[$i]->nodeValue ?? '');
        if (stripos($label, 'Location') !== false) {
            $details['Campus'] = $value;
        } elseif (stripos($label, 'College') !== false) {
            $details['College'] = $value;
        } elseif (stripos($label, 'School') !== false) {
            $details['School'] = $value;
        } elseif (stripos($label, 'Degree Type') !== false) {
            $details['Degree Type'] = $value;
        }
    }

    if ($program) {
        fputcsv($output, [
            $details['Campus'],
            $details['College'],
            $details['School'],
            $program,
            $details['Degree Type']
        ]);
    }
}

// Loop from 1 to 286 programmes
for ($id = 1; $id <= 286; $id++) {
    scrapeProgrammeDetails($id, $output);
    usleep(150000); // 0.15 sec delay to avoid hammering server
}

fclose($output);
?>
