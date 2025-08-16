<?php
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

function scrapeProgrammeDetails($id) {
    $url = "https://efiling.ur.ac.rw/programmes/" . $id;
    $html = fetchPage($url);
    if (!$html) return null;

    $dom = new DOMDocument();
    @$dom->loadHTML($html);
    $xpath = new DOMXPath($dom);

    $programNode = $xpath->query("//h2");
    $program = $programNode->length > 0 ? trim($programNode[0]->nodeValue) : "";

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
        if (stripos($label, 'Location') !== false) $details['Campus'] = $value;
        elseif (stripos($label, 'College') !== false) $details['College'] = $value;
        elseif (stripos($label, 'School') !== false) $details['School'] = $value;
        elseif (stripos($label, 'Degree Type') !== false) $details['Degree Type'] = $value;
    }

    return [
        'Program' => $program,
        'Campus' => $details['Campus'],
        'College' => $details['College'],
        'School' => $details['School'],
        'Degree Type' => $details['Degree Type']
    ];
}

// Display first 4 programs
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Program</th><th>Campus</th><th>College</th><th>School</th><th>Degree Type</th></tr>";

for ($id = 1; $id <= 4; $id++) {
    $data = scrapeProgrammeDetails($id);
    if ($data) {
        echo "<tr>";
        echo "<td>{$data['Program']}</td>";
        echo "<td>{$data['Campus']}</td>";
        echo "<td>{$data['College']}</td>";
        echo "<td>{$data['School']}</td>";
        echo "<td>{$data['Degree Type']}</td>";
        echo "</tr>";
    }
}

echo "</table>";
?>
