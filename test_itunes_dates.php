<?php
$json = file_get_contents('https://itunes.apple.com/us/rss/topalbums/limit=100/json');
$data = json_decode($json, true);
$entries = $data['feed']['entry'];

$upcoming = [];
$new = [];
$now = new DateTime();

foreach ($entries as $track) {
    if (!isset($track['im:releaseDate']['label'])) continue;
    
    $dateStr = $track['im:releaseDate']['label'];
    $date = new DateTime($dateStr);
    
    $name = $track['im:name']['label'];
    
    if ($date > $now) {
        $upcoming[] = $name . " - " . $dateStr;
    } else {
        $new[] = ['name' => $name, 'date' => $dateStr, 'ts' => $date->getTimestamp()];
    }
}

usort($new, function($a, $b) {
    return $b['ts'] <=> $a['ts'];
});

echo "Upcoming:\n";
print_r($upcoming);
echo "\nNew (top 5):\n";
for($i=0; $i<min(5, count($new)); $i++) {
    echo $new[$i]['name'] . " - " . $new[$i]['date'] . "\n";
}
