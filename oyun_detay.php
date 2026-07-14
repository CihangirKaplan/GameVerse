<?php
include 'includes/header.php';

// ID KONTROLÜ
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Geçersiz oyun ID.</div></div>";
    include 'includes/footer.php'; exit;
}

$oyun_id = (int)$_GET['id'];
$kullanici_id = $_SESSION['kullanici_id'] ?? null;
$message = "";

// YORUM SİLME
if (isset($_GET['yorum_sil']) && isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin') {
    $sil_id = (int)$_GET['yorum_sil'];
    $conn->query("DELETE FROM yorumlar WHERE id = $sil_id");
    echo "<script>window.location.href='oyun_detay.php?id=$oyun_id';</script>"; exit;
}

// 1) OYUN BİLGİLERİ
$sql = "SELECT * FROM oyunlar WHERE id = $oyun_id";
$oyunSonuc = $conn->query($sql);
if (!$oyunSonuc || $oyunSonuc->num_rows === 0) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Oyun bulunamadı.</div></div>";
    include 'includes/footer.php'; exit;
}
$oyun = $oyunSonuc->fetch_assoc();

// 2) FAVORİ KONTROLÜ (Kullanıcı giriş yaptıysa)
$is_fav = false;
if ($kullanici_id) {
    $fav_check = $conn->query("SELECT id FROM favoriler WHERE kullanici_id=$kullanici_id AND oyun_id=$oyun_id");
    if ($fav_check->num_rows > 0) { $is_fav = true; }
}

// 3) GALERİ
$sql_galeri = "SELECT * FROM oyun_galeri WHERE oyun_id = $oyun_id";
$galeri = $conn->query($sql_galeri);

// 4) PUAN & YORUM
if ($_SERVER["REQUEST_METHOD"] === "POST" && $kullanici_id) {
    if (isset($_POST['puan'])) {
        $puan = (int)$_POST['puan'];
        if ($puan >= 1 && $puan <= 10) {
            $sqlCheck = "SELECT id FROM puanlar WHERE kullanici_id=$kullanici_id AND oyun_id=$oyun_id";
            if ($conn->query($sqlCheck)->num_rows > 0) {
                $conn->query("UPDATE puanlar SET puan=$puan WHERE kullanici_id=$kullanici_id AND oyun_id=$oyun_id");
            } else {
                $conn->query("INSERT INTO puanlar (kullanici_id, oyun_id, puan) VALUES ($kullanici_id, $oyun_id, $puan)");
            }
        }
    }
    if (!empty($_POST['yorum'])) {
        $yorum = $conn->real_escape_string($_POST['yorum']);
        $conn->query("INSERT INTO yorumlar (kullanici_id, oyun_id, yorum_metni) VALUES ($kullanici_id, $oyun_id, '$yorum')");
        echo "<script>window.location.href='oyun_detay.php?id=$oyun_id';</script>";
    }
}

// İSTATİSTİK
$avg = $conn->query("SELECT AVG(puan) AS ort, COUNT(*) AS sayi FROM puanlar WHERE oyun_id=$oyun_id")->fetch_assoc();
$ortalama_puan = $avg['ort'] ? number_format($avg['ort'], 1) : "N/A";
$sqlComments = "SELECT y.id AS yorum_id, y.yorum_metni, y.tarih, k.ad FROM yorumlar y JOIN kullanicilar k ON y.kullanici_id = k.id WHERE y.oyun_id=$oyun_id ORDER BY y.tarih DESC";
$yorumlar = $conn->query($sqlComments);
?>

<style>
    .steam-container { background-color: #1b2838; color: #c6d4df; min-height: 100vh; padding-bottom: 50px; }
    .game-title { color: #fff; font-family: 'Poppins', sans-serif; font-weight: 700; letter-spacing: 1px; }
    .carousel-item img, .carousel-item iframe, .carousel-item video { height: 450px; object-fit: cover; border-radius: 5px; width: 100%; }
    .carousel-indicators [data-bs-target] { background-color: #fff; height: 4px; }
    .game-sidebar-card { background-color: rgba(0,0,0,0.2); border: none; padding: 15px; }
    .sidebar-cover { width: 100%; border-radius: 5px; margin-bottom: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.5); }
    .dev-info { font-size: 0.9rem; margin-bottom: 5px; }
    .dev-info span { color: #8f98a0; }
    .dev-info a { color: #66c0f4; text-decoration: none; }
    .content-box { font-size: 1rem; line-height: 1.6; color: #acb2b8; }
    .content-box h2, .content-box h3 { color: #fff; border-bottom: 1px solid #3c4551; padding-bottom: 5px; margin-top: 20px; font-size: 1.5rem; }
    .sys-req-table { width: 100%; font-size: 0.85rem; margin-top: 10px; }
    .sys-req-table td { padding: 4px 8px; vertical-align: top; color: #acb2b8; }
    .sys-label { color: #66c0f4; font-weight: bold; width: 100px; }
    .sys-req-table tr { border-bottom: 1px solid rgba(255,255,255,0.05); }
    .avatar-circle { display: flex; align-items: center; justify-content: center; background: #3a4b5e; color: #fff; border-radius: 4px; font-weight: bold; width: 40px; height: 40px; }
    .similar-game-row:hover { background-color: rgba(255,255,255,0.1); border-radius: 5px; transition: 0.2s; }
</style>

<div class="container-fluid steam-container pt-4">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-secondary text-decoration-none">Anasayfa</a></li>
                <li class="breadcrumb-item"><a href="oyunlar.php" class="text-secondary text-decoration-none">Oyunlar</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page"><?php echo htmlspecialchars($oyun['ad']); ?></li>
            </ol>
        </nav>
        
        <h1 class="display-4 mb-4 game-title"><?php echo htmlspecialchars($oyun['ad']); ?></h1>

        <div class="row">
            <div class="col-lg-8">
                <div id="gameCarousel" class="carousel slide mb-4 shadow bg-black rounded" data-bs-ride="carousel">
                    <div class="carousel-inner">
                        <?php 
                        $isActive = true; 
                        if (!empty($oyun['fragman_url'])): 
                            $url = $oyun['fragman_url'];
                            $isYoutube = (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false);
                            $embedUrl = "";
                            if ($isYoutube) {
                                preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $url, $matches);
                                $youtubeID = $matches[1] ?? '';
                                if($youtubeID) { $embedUrl = "https://www.youtube.com/embed/$youtubeID?rel=0"; }
                            }
                        ?>
                            <div class="carousel-item <?php echo $isActive ? 'active' : ''; ?>">
                                <?php if ($isYoutube && !empty($embedUrl)): ?>
                                    <iframe class="d-block w-100" style="height: 450px;" src="<?php echo $embedUrl; ?>" title="YouTube video" frameborder="0" allowfullscreen></iframe>
                                <?php else: ?>
                                    <video class="d-block w-100" controls playsinline style="height: 450px; background:#000;"><source src="<?php echo htmlspecialchars($url); ?>"></video>
                                <?php endif; ?>
                            </div>
                        <?php $isActive = false; endif; ?>

                        <?php if ($galeri->num_rows > 0): while($resim = $galeri->fetch_assoc()): ?>
                            <div class="carousel-item <?php echo $isActive ? 'active' : ''; ?>"><img src="<?php echo $resim['resim_url']; ?>" class="d-block w-100" alt="Oyun Resmi"></div>
                        <?php $isActive = false; endwhile; elseif ($isActive): ?>
                             <div class="carousel-item active"><img src="<?php echo $oyun['kapak_resmi']; ?>" class="d-block w-100" alt="Kapak"></div>
                        <?php endif; ?>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#gameCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                    <button class="carousel-control-next" type="button" data-bs-target="#gameCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
                </div>

                <div class="card bg-dark border-0 mb-4 shadow-sm">
                    <div class="card-body content-box"><h2><i class="fas fa-info-circle text-primary"></i> Oyun Hakkında</h2><?php echo $oyun['aciklama']; ?></div>
                </div>

                <div class="card bg-dark border-0 mb-4 shadow-sm">
                    <div class="card-body content-box">
                        <h2><i class="fas fa-microchip text-warning"></i> Sistem Gereksinimleri</h2>
                        <div class="row">
                            <div class="col-md-6"><h5 class="text-white border-bottom pb-2">Minimum</h5><table class="sys-req-table"><tr><td class="sys-label">OS:</td><td><?php echo $oyun['sys_min_os'] ?: '-'; ?></td></tr><tr><td class="sys-label">İşlemci:</td><td><?php echo $oyun['sys_min_cpu'] ?: '-'; ?></td></tr><tr><td class="sys-label">Bellek:</td><td><?php echo $oyun['sys_min_ram'] ?: '-'; ?></td></tr><tr><td class="sys-label">Ekran Kartı:</td><td><?php echo $oyun['sys_min_gpu'] ?: '-'; ?></td></tr><tr><td class="sys-label">Depolama:</td><td><?php echo $oyun['sys_min_storage'] ?: '-'; ?></td></tr></table></div>
                            <div class="col-md-6 mt-4 mt-md-0"><h5 class="text-white border-bottom pb-2">Önerilen</h5><table class="sys-req-table"><tr><td class="sys-label">OS:</td><td><?php echo $oyun['sys_rec_os'] ?: '-'; ?></td></tr><tr><td class="sys-label">İşlemci:</td><td><?php echo $oyun['sys_rec_cpu'] ?: '-'; ?></td></tr><tr><td class="sys-label">Bellek:</td><td><?php echo $oyun['sys_rec_ram'] ?: '-'; ?></td></tr><tr><td class="sys-label">Ekran Kartı:</td><td><?php echo $oyun['sys_rec_gpu'] ?: '-'; ?></td></tr><tr><td class="sys-label">Depolama:</td><td><?php echo $oyun['sys_rec_storage'] ?: '-'; ?></td></tr></table></div>
                        </div>
                    </div>
                </div>

                <div class="card bg-dark border-0">
                    <div class="card-body">
                        <h3 class="text-white mb-4">Kullanıcı İncelemeleri (<?php echo $yorumlar->num_rows; ?>)</h3>
                        <?php if ($kullanici_id): ?>
                        <div class="mb-4 p-3 rounded" style="background: rgba(255,255,255,0.05);"><form method="POST"><div class="row g-2 align-items-center mb-2"><div class="col-auto"><label class="text-white fw-bold">Puanın:</label></div><div class="col-auto"><input type="number" name="puan" min="1" max="10" class="form-control form-control-sm bg-secondary text-white border-0" style="width: 70px;" value="10"></div></div><textarea name="yorum" class="form-control bg-secondary text-white border-0 mb-2" rows="3" placeholder="Görüşlerini yaz..."></textarea><button class="btn btn-primary btn-sm">İncelemeyi Yayınla</button></form></div>
                        <?php else: ?><div class="alert alert-secondary">Yorum yapmak için <a href="login.php" class="alert-link">giriş yapmalısın.</a></div><?php endif; ?>
                        <?php while ($y = $yorumlar->fetch_assoc()): ?>
                            <div class="d-flex mb-3 border-bottom border-secondary pb-3"><div class="me-3 text-center"><div class="avatar-circle"><?php echo strtoupper(substr($y['ad'], 0, 1)); ?></div></div><div class="w-100"><div class="mb-1 d-flex justify-content-between"><div><span class="fw-bold text-info"><?php echo htmlspecialchars($y['ad']); ?></span> <small class="text-muted ms-2"><?php echo date("d.m.Y", strtotime($y['tarih'])); ?></small></div><?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?><a href="?id=<?php echo $oyun_id; ?>&yorum_sil=<?php echo $y['yorum_id']; ?>" class="text-danger small text-decoration-none" onclick="return confirm('Silmek istiyor musun?');"><i class="fas fa-trash"></i> Sil</a><?php endif; ?></div><p class="mb-0 text-light"><?php echo nl2br(htmlspecialchars($y['yorum_metni'])); ?></p></div></div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="game-sidebar-card rounded sticky-sidebar" style="top: 20px;">
                    <img src="<?php echo $oyun['kapak_resmi']; ?>" class="sidebar-cover">
                    <div class="mb-3"><div class="dev-info"><span>Geliştirici:</span> <a href="#"><?php echo htmlspecialchars($oyun['gelistirici']); ?></a></div><div class="dev-info"><span>Yayıncı:</span> <a href="#"><?php echo htmlspecialchars($oyun['yayinci']); ?></a></div><div class="dev-info"><span>Çıkış Tarihi:</span> <?php echo date("d M, Y", strtotime($oyun['cikis_tarihi'])); ?></div></div>
                    <div class="p-3 mb-3 rounded" style="background: rgba(0,0,0,0.3);"><div class="d-flex justify-content-between align-items-center mb-2"><span class="text-white">Kullanıcı Puanı:</span><span class="badge bg-success fs-5"><?php echo $ortalama_puan; ?> / 10</span></div><div class="d-flex justify-content-between align-items-center"><span class="text-white">Fiyat:</span><span class="fs-4 text-warning fw-bold"><?php echo number_format($oyun['fiyat'], 2); ?> ₺</span></div></div>

                    <button class="btn btn-success w-100 btn-lg mb-2"><i class="fas fa-shopping-cart"></i> Sepete Ekle</button>
                    
                    <button id="favBtn" class="btn <?php echo $is_fav ? 'btn-danger' : 'btn-primary'; ?> w-100 mb-3" 
        onclick="toggleGlobalFav(this, <?php echo $oyun_id; ?>)">
    
    <i class="<?php echo $is_fav ? 'fas' : 'far'; ?> fa-heart"></i> 
    
    <span><?php echo $is_fav ? 'Favorilerden Çıkar' : 'İstek Listesine Ekle'; ?></span>
</button>

                    <div class="d-grid gap-2 mb-3">
                        <?php if(!empty($oyun['steam_url'])): ?><a href="<?php echo htmlspecialchars($oyun['steam_url']); ?>" target="_blank" class="btn btn-dark text-start border-secondary"><i class="fab fa-steam me-2"></i> Steam'den Al</a><?php endif; ?>
                        <?php if(!empty($oyun['epic_url'])): ?><a href="<?php echo htmlspecialchars($oyun['epic_url']); ?>" target="_blank" class="btn btn-dark text-start border-secondary"><i class="fas fa-bolt me-2 text-warning"></i> Epic Games</a><?php endif; ?>
                        <?php if(!empty($oyun['ps_url'])): ?><a href="<?php echo htmlspecialchars($oyun['ps_url']); ?>" target="_blank" class="btn btn-primary text-start border-0"><i class="fab fa-playstation me-2"></i> PS Store</a><?php endif; ?>
                        <?php if(!empty($oyun['xbox_url'])): ?><a href="<?php echo htmlspecialchars($oyun['xbox_url']); ?>" target="_blank" class="btn btn-success text-start border-0"><i class="fab fa-xbox me-2"></i> Xbox Store</a><?php endif; ?>
                    </div>

                    <?php if (isset($_SESSION['rol']) && $_SESSION['rol'] === 'admin'): ?><a href="oyun_duzenle.php?id=<?php echo $oyun['id']; ?>" class="btn btn-warning w-100 mt-2"><i class="fas fa-edit"></i> Oyunu Düzenle</a><?php endif; ?>

                    <?php if (!empty($oyun['benzer_oyunlar']) && $oyun['benzer_oyunlar'] != 'null'): ?>
                        <?php 
                            $raw_data = $oyun['benzer_oyunlar'];
                            $benzerler = json_decode($raw_data, true);
                            if (!$benzerler) { $benzerler = json_decode(stripslashes($raw_data), true); }
                            if (!$benzerler) { $benzerler = json_decode(html_entity_decode($raw_data), true); }
                        ?>
                        <?php if ($benzerler && is_array($benzerler)): ?>
                            <div class="mt-4 p-3 rounded" style="background: rgba(0,0,0,0.2);">
                                <h6 class="text-white border-bottom border-secondary pb-2 mb-3"><i class="fas fa-random text-info me-2"></i> Benzer Oyunlar</h6>
                                <?php foreach ($benzerler as $b): ?>
                                    <div class="d-flex align-items-center mb-3 position-relative similar-game-row p-1 rounded">
                                        <img src="<?php echo htmlspecialchars($b['image']); ?>" style="width: 50px; height: 65px; object-fit: cover; border-radius: 4px;" class="me-3 bg-dark">
                                        <div style="line-height: 1.2;">
                                            <a href="oyunlar.php?q=<?php echo urlencode($b['name']); ?>" class="text-decoration-none text-white fw-bold d-block text-truncate" style="max-width: 170px; font-size: 0.9rem;"><?php echo htmlspecialchars($b['name']); ?></a>
                                            <div class="text-muted small mt-1"><span class="text-warning" style="font-size: 0.8rem;"><i class="fas fa-star"></i> <?php echo $b['rating']; ?></span> <span class="text-secondary ms-1">• <?php echo $b['year']; ?></span></div>
                                        </div>
                                        <a href="oyunlar.php?q=<?php echo urlencode($b['name']); ?>" class="stretched-link"></a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function toggleFavori(oyunId) {
    $.ajax({
        url: 'ajax_favori.php',
        type: 'POST',
        data: { oyun_id: oyunId },
        dataType: 'json',
        success: function(response) {
            if (response.status === 'error') {
                Swal.fire({ icon: 'warning', title: 'Dikkat', text: response.message, background: '#1e1e1e', color: '#fff' });
            } else if (response.status === 'added') {
                $('#favBtn').removeClass('btn-primary').addClass('btn-danger');
                $('#favBtn i').removeClass('fa-heart').addClass('fa-heart-broken');
                $('#favText').text('Favorilerden Çıkar');
                const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2000, timerProgressBar: true });
                Toast.fire({ icon: 'success', title: 'İstek listesine eklendi' });
            } else if (response.status === 'removed') {
                $('#favBtn').removeClass('btn-danger').addClass('btn-primary');
                $('#favBtn i').removeClass('fa-heart-broken').addClass('fa-heart');
                $('#favText').text('İstek Listesine Ekle');
                const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2000, timerProgressBar: true });
                Toast.fire({ icon: 'info', title: 'Listeden çıkarıldı' });
            }
        },
        error: function() {
            Swal.fire('Hata', 'Bir sorun oluştu.', 'error');
        }
    });
}
</script>

<?php include 'includes/footer.php'; ?>