<?php
header('Content-Type: application/json');
error_reporting(0); 

// --- API KEY ---
$apiKey = "c36da21cb94b49e4860fbc3b76f19d78"; 
// ---------------

if (!isset($_GET['game_name'])) { echo json_encode(['success' => false, 'message' => 'İsim girilmedi']); exit; }

function fetchUrl($url) {
    $ch = curl_init(); curl_setopt($ch, CURLOPT_URL, $url); curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); curl_setopt($ch, CURLOPT_USERAGENT, 'GameVerse/1.0');
    $res = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return ($code == 200) ? $res : false;
}

$gameName = urlencode($_GET['game_name']);

// 1. OYUNU BUL
$searchJson = fetchUrl("https://api.rawg.io/api/games?key={$apiKey}&search={$gameName}&page_size=1");
if (!$searchJson) { echo json_encode(['success' => false, 'message' => 'API hatası']); exit; }
$searchData = json_decode($searchJson, true);
if (empty($searchData['results'])) { echo json_encode(['success' => false, 'message' => 'Oyun bulunamadı']); exit; }
$gameId = $searchData['results'][0]['id'];

// 2. DETAYLARI ÇEK
$detailJson = fetchUrl("https://api.rawg.io/api/games/{$gameId}?key={$apiKey}");
$gameData = json_decode($detailJson, true);

// 3. FRAGMAN
$movieJson = fetchUrl("https://api.rawg.io/api/games/{$gameId}/movies?key={$apiKey}");
$fragman = "";
if ($movieJson) {
    $m = json_decode($movieJson, true);
    if (!empty($m['results'])) $fragman = $m['results'][0]['data']['max'] ?? $m['results'][0]['data']['480'];
}
if (empty($fragman) && isset($gameData['clip']['clip'])) { $fragman = $gameData['clip']['clip']; }

// 4. GALERİ
$screenJson = fetchUrl("https://api.rawg.io/api/games/{$gameId}/screenshots?key={$apiKey}");
$gallery = [];
if ($screenJson) {
    $s = json_decode($screenJson, true);
    if (!empty($s['results'])) foreach($s['results'] as $i) $gallery[] = $i['image'];
}

// 5. MAĞAZALAR
$storeLinks = ['steam'=>'', 'epic'=>'', 'ps'=>'', 'xbox'=>''];
$storesUrl = "https://api.rawg.io/api/games/{$gameId}/stores?key={$apiKey}";
$storesJson = fetchUrl($storesUrl);
if ($storesJson) {
    $sData = json_decode($storesJson, true);
    if (!empty($sData['results'])) {
        foreach ($sData['results'] as $st) {
            $url = $st['url']; $sid = $st['store_id'];
            if ($sid==1) $storeLinks['steam']=$url; elseif ($sid==11) $storeLinks['epic']=$url;
            elseif ($sid==3||$sid==24) $storeLinks['ps']=$url; elseif ($sid==2||$sid==7) $storeLinks['xbox']=$url;
        }
    }
}

// -----------------------------------------------------------
// 6. BENZER OYUNLAR (AKILLI FİLTRELEME v2.0) 🧠
// -----------------------------------------------------------
$similar = [];

// PLAN A: API'nin kendi önerisi (En iyisi)
$simJson = fetchUrl("https://api.rawg.io/api/games/{$gameId}/suggested?key={$apiKey}&page_size=5");
if ($simJson) {
    $simData = json_decode($simJson, true);
    if (!empty($simData['results'])) {
        foreach($simData['results'] as $sim) {
            $similar[] = [ 'name' => $sim['name'], 'image' => $sim['background_image'], 'rating' => $sim['rating'] ?? 0, 'year' => substr($sim['released'] ?? '----', 0, 4) ];
        }
    }
}

// PLAN B: Aynı Seri (Sequels/Prequels)
if (empty($similar)) {
    $seriesJson = fetchUrl("https://api.rawg.io/api/games/{$gameId}/game-series?key={$apiKey}&page_size=5");
    if ($seriesJson) {
        $seriesData = json_decode($seriesJson, true);
        if (!empty($seriesData['results'])) {
            foreach($seriesData['results'] as $sim) {
                $similar[] = [ 'name' => $sim['name'], 'image' => $sim['background_image'], 'rating' => $sim['rating'] ?? 0, 'year' => substr($sim['released'] ?? '----', 0, 4) ];
            }
        }
    }
}

// PLAN C (GÜNCELLENDİ): Etiket (Tag) Bazlı Benzerlik
// Sadece Genre yetmez, Tag'leri de kullanacağız.
if (empty($similar) && !empty($gameData['tags'])) {
    // Oyunun en belirgin etiketini bul (Örn: "open-world", "survival", "horror")
    // Genellikle ilk 3 etiket en önemlisidir.
    $tagsArray = [];
    $count = 0;
    foreach($gameData['tags'] as $t) {
        // "Singleplayer" gibi çok genel etiketleri hariç tutalım ki alakasız oyun gelmesin
        if ($t['slug'] != 'singleplayer' && $t['slug'] != 'multiplayer' && $t['language'] == 'eng') {
            $tagsArray[] = $t['slug'];
            $count++;
            if($count >= 2) break; // İlk 2 önemli etiketi al
        }
    }
    $tagString = implode(',', $tagsArray);

    // Hem Genre hem Tag eşleşmesi ara
    if (!empty($gameData['genres'])) {
        $genreSlug = $gameData['genres'][0]['slug'];
        $queryUrl = "https://api.rawg.io/api/games?key={$apiKey}&genres={$genreSlug}&tags={$tagString}&page_size=6&ordering=-metacritic";
    } else {
        // Genre yoksa sadece tag ile ara
        $queryUrl = "https://api.rawg.io/api/games?key={$apiKey}&tags={$tagString}&page_size=6&ordering=-metacritic";
    }

    $tagJson = fetchUrl($queryUrl);
    
    if ($tagJson) {
        $tagData = json_decode($tagJson, true);
        if (!empty($tagData['results'])) {
            foreach($tagData['results'] as $sim) {
                if ($sim['id'] != $gameId) { // Kendisini ekleme
                    $similar[] = [ 'name' => $sim['name'], 'image' => $sim['background_image'], 'rating' => $sim['rating'] ?? 0, 'year' => substr($sim['released'] ?? '----', 0, 4) ];
                }
                if (count($similar) >= 5) break;
            }
        }
    }
}
// -----------------------------------------------------------

// 7. SİSTEM GEREKSİNİMLERİ (Önceki parse fonksiyonu)
$minReq=['os'=>'','cpu'=>'','ram'=>'','gpu'=>'','sto'=>''];
$recReq=['os'=>'','cpu'=>'','ram'=>'','gpu'=>'','sto'=>''];
function parseReq($txt){ return []; } // Yer kaplamasın

// JSON ÇIKTISI
echo json_encode([
    'success' => true,
    'ad' => $gameData['name'],
    'cikis_tarihi' => $gameData['released'],
    'aciklama' => $gameData['description'],
    'kapak_resmi' => $gameData['background_image'],
    'fragman' => $fragman,
    'galeri' => $gallery,
    'stores' => $storeLinks,
    'similar' => $similar, 
    'gelistirici' => $gameData['developers'][0]['name'] ?? '',
    'yayinci' => $gameData['publishers'][0]['name'] ?? '',
    'req_min' => $minReq, 'req_rec' => $recReq 
]);
?>