<?php
include 'includes/header.php';

if (!isset($_SESSION['kullanici_id'])) { echo "<script>window.location.href='login.php';</script>"; exit; }
$kullanici_id = (int)$_SESSION['kullanici_id'];

// Kullanıcı Bilgisi
$user = $conn->query("SELECT * FROM kullanicilar WHERE id = $kullanici_id")->fetch_assoc();
$avatar_letter = strtoupper(substr($user['ad'], 0, 1));

// İstatistikler
$puan_sayisi = $conn->query("SELECT COUNT(*) FROM puanlar WHERE kullanici_id = $kullanici_id")->fetch_row()[0];
$yorum_sayisi = $conn->query("SELECT COUNT(*) FROM yorumlar WHERE kullanici_id = $kullanici_id")->fetch_row()[0];
$fav_sayisi = $conn->query("SELECT COUNT(*) FROM favoriler WHERE kullanici_id = $kullanici_id")->fetch_row()[0];

// FAVORİLERİ ÇEK
$sql_fav = "SELECT f.tarih, o.id, o.ad, o.kapak_resmi, o.tur 
            FROM favoriler f 
            JOIN oyunlar o ON f.oyun_id = o.id 
            WHERE f.kullanici_id = $kullanici_id 
            ORDER BY f.tarih DESC";
$favoriler = $conn->query($sql_fav);
?>

<div class="container py-5">
    <div class="card border-0 shadow overflow-hidden mb-5">
        <div class="row g-0">
            <div class="col-md-4 bg-dark text-white p-5 d-flex flex-column align-items-center justify-content-center text-center" 
                 style="background: linear-gradient(135deg, #1e1e2f 0%, #2d2d44 100%);">
                <div class="avatar-circle mb-3 shadow" style="width: 100px; height: 100px; font-size: 3rem; background: #fff; color: #333; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                    <?php echo $avatar_letter; ?>
                </div>
                <h3 class="fw-bold mb-1"><?php echo htmlspecialchars($user['ad']); ?></h3>
                <p class="text-white-50 mb-3"><?php echo htmlspecialchars($user['email']); ?></p>
                <span class="badge <?php echo $user['rol']=='admin'?'bg-danger':'bg-success'; ?>"><?php echo strtoupper($user['rol']); ?></span>
            </div>
            <div class="col-md-8 p-5 bg-white d-flex align-items-center justify-content-around text-center">
                <div><h2 class="display-5 fw-bold text-primary mb-0"><?php echo $fav_sayisi; ?></h2><small class="text-muted text-uppercase fw-bold">Favori</small></div>
                <div><h2 class="display-5 fw-bold text-warning mb-0"><?php echo $puan_sayisi; ?></h2><small class="text-muted text-uppercase fw-bold">Puan</small></div>
                <div><h2 class="display-5 fw-bold text-success mb-0"><?php echo $yorum_sayisi; ?></h2><small class="text-muted text-uppercase fw-bold">Yorum</small></div>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4" id="profileTabs" role="tablist">
        <li class="nav-item"><button class="nav-link active fw-bold" data-bs-toggle="tab" data-bs-target="#tab-favs"><i class="fas fa-heart text-danger me-2"></i> Favorilerim</button></li>
        <li class="nav-item"><button class="nav-link fw-bold" data-bs-toggle="tab" data-bs-target="#tab-comments"><i class="fas fa-comment text-primary me-2"></i> Yorumlarım</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-favs">
            <div class="row row-cols-1 row-cols-md-3 g-4">
                <?php if ($favoriler->num_rows > 0): ?>
                    <?php while($fav = $favoriler->fetch_assoc()): ?>
                        <div class="col">
                            <div class="card h-100 border-0 shadow-sm">
                                <a href="oyun_detay.php?id=<?php echo $fav['id']; ?>" class="text-decoration-none text-dark">
                                    <img src="<?php echo htmlspecialchars($fav['kapak_resmi']); ?>" class="card-img-top" style="height: 180px; object-fit: cover;">
                                    <div class="card-body">
                                        <h6 class="card-title fw-bold mb-1"><?php echo htmlspecialchars($fav['ad']); ?></h6>
                                        <small class="text-muted"><?php echo htmlspecialchars($fav['tur']); ?></small>
                                    </div>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12"><div class="alert alert-light border">Henüz favori oyunun yok. Keşfetmeye başla!</div></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="tab-pane fade" id="tab-comments">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <?php 
                    $yorumlar = $conn->query("SELECT y.yorum_metni, y.tarih, o.ad, o.id FROM yorumlar y JOIN oyunlar o ON y.oyun_id = o.id WHERE y.kullanici_id=$kullanici_id ORDER BY y.tarih DESC");
                    if ($yorumlar->num_rows > 0):
                        while ($y = $yorumlar->fetch_assoc()): ?>
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                                <div>
                                    <a href="oyun_detay.php?id=<?php echo $y['id']; ?>" class="fw-bold text-decoration-none text-dark"><?php echo htmlspecialchars($y['ad']); ?></a>
                                    <p class="mb-0 text-muted small mt-1">"<?php echo htmlspecialchars($y['yorum_metni']); ?>"</p>
                                </div>
                                <small class="text-muted"><?php echo date("d.m.Y", strtotime($y['tarih'])); ?></small>
                            </div>
                        <?php endwhile;
                    else: echo "<p class='text-muted'>Henüz yorum yapmadın.</p>"; endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    body.dark-mode .bg-white { background-color: #1e1e1e !important; color: #fff !important; }
    body.dark-mode .nav-tabs .nav-link { color: #ccc; }
    body.dark-mode .nav-tabs .nav-link.active { background-color: #1e1e1e; color: #fff; border-color: #444; border-bottom-color: #1e1e1e; }
    body.dark-mode .text-dark { color: #fff !important; }
</style>

<?php include 'includes/footer.php'; ?>