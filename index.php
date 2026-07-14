<?php
include 'includes/header.php';

/* --- VERİTABANI SORGULARI --- */

// 1. HERO BÖLÜMÜ (Rastgele bir popüler oyun getir)
// Fragmanı olan ve puanı yüksek bir oyunu öncelikli seçelim
$sql_hero = "
    SELECT o.*, AVG(p.puan) as ort_puan 
    FROM oyunlar o
    LEFT JOIN puanlar p ON o.id = p.oyun_id
    WHERE o.kapak_resmi IS NOT NULL AND o.kapak_resmi != ''
    GROUP BY o.id
    ORDER BY RAND() 
    LIMIT 1
";
$hero = $conn->query($sql_hero)->fetch_assoc();

// 2. YENİ EKLENENLER (Son 6)
$sql_new = "
    SELECT o.*, AVG(p.puan) as ort_puan, COUNT(y.id) as yorum_sayisi
    FROM oyunlar o
    LEFT JOIN puanlar p ON o.id = p.oyun_id
    LEFT JOIN yorumlar y ON o.id = y.oyun_id
    GROUP BY o.id
    ORDER BY o.id DESC LIMIT 6
";
$new_games = $conn->query($sql_new);

// 3. TRENDLER (En çok yorum alan 6)
$sql_trend = "
    SELECT o.*, AVG(p.puan) as ort_puan, COUNT(y.id) as yorum_sayisi
    FROM oyunlar o
    LEFT JOIN puanlar p ON o.id = p.oyun_id
    LEFT JOIN yorumlar y ON o.id = y.oyun_id
    GROUP BY o.id
    HAVING yorum_sayisi > 0
    ORDER BY yorum_sayisi DESC LIMIT 6
";
$trend_games = $conn->query($sql_trend);

// 4. TÜR LİSTESİ (Kategoriler)
$sql_genres = "SELECT DISTINCT tur FROM oyunlar WHERE tur IS NOT NULL AND tur != '' LIMIT 10";
$genres = $conn->query($sql_genres);
?>

<?php if ($hero): ?>
<div class="hero-section position-relative overflow-hidden text-white" 
     style="background-image: linear-gradient(to right, rgba(15, 23, 42, 0.9) 0%, rgba(15, 23, 42, 0.4) 100%), url('<?php echo htmlspecialchars($hero['kapak_resmi']); ?>');">
    <div class="container h-100">
        <div class="row h-100 align-items-center">
            <div class="col-lg-7 py-5 hero-content-wrapper">
                <span class="badge bg-warning text-dark mb-3 px-3 py-2 fw-bold animate__animated animate__fadeInDown">
                    <i class="fas fa-star"></i> Editörün Seçimi
                </span>
                <h1 class="display-3 fw-bold mb-3 animate__animated animate__fadeInLeft" style="text-shadow: 2px 2px 10px rgba(0,0,0,0.8);">
                    <?php echo htmlspecialchars($hero['ad']); ?>
                </h1>
                
                <div class="d-flex align-items-center mb-4 animate__animated animate__fadeInUp">
                    <div class="me-4">
                        <i class="fas fa-gamepad text-info"></i> 
                        <span class="ms-1"><?php echo htmlspecialchars($hero['tur']); ?></span>
                    </div>
                    <?php if($hero['ort_puan'] > 0): ?>
                    <div class="me-4">
                        <i class="fas fa-star text-warning"></i> 
                        <span class="fw-bold"><?php echo number_format($hero['ort_puan'], 1); ?>/10</span>
                    </div>
                    <?php endif; ?>
                    <div>
                        <i class="fas fa-calendar text-muted"></i> 
                        <span class="ms-1"><?php echo date("Y", strtotime($hero['cikis_tarihi'])); ?></span>
                    </div>
                </div>

                <p class="lead text-light opacity-75 mb-5 d-none d-md-block" style="max-width: 600px;">
                    <?php echo mb_substr(strip_tags($hero['aciklama']), 0, 160) . '...'; ?>
                </p>

                <div class="d-flex gap-3 animate__animated animate__fadeInUp delay-1">
                    <a href="oyun_detay.php?id=<?php echo $hero['id']; ?>" class="btn btn-primary btn-lg px-5 rounded-pill shadow-lg hover-scale">
                        <i class="fas fa-play me-2"></i> İncelemeyi Oku
                    </a>
                    <?php if(!empty($hero['fragman_url'])): ?>
                        <a href="<?php echo htmlspecialchars($hero['fragman_url']); ?>" target="_blank" class="btn btn-outline-light btn-lg px-4 rounded-pill hover-scale">
                            <i class="fas fa-video me-2"></i> Fragman
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="position-absolute bottom-0 start-0 w-100" style="height: 100px; background: linear-gradient(to top, var(--dark-bg), transparent);"></div>
</div>
<?php endif; ?>

<div class="container mt-n5 position-relative" style="z-index: 10;">
    <div class="card border-0 shadow-lg rounded-4 overflow-hidden bg-glass">
        <div class="card-body p-4">
            <div class="row align-items-center">
                <div class="col-md-8 d-flex flex-wrap gap-2">
                    <span class="fw-bold text-muted align-self-center me-2">Popüler Türler:</span>
                    <?php while($g = $genres->fetch_assoc()): ?>
                        <a href="oyunlar.php?tur=<?php echo urlencode($g['tur']); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            <?php echo htmlspecialchars($g['tur']); ?>
                        </a>
                    <?php endwhile; ?>
                </div>
                <div class="col-md-4 mt-3 mt-md-0">
                    <form action="oyunlar.php" method="GET" class="position-relative">
                        <input type="text" name="q" class="form-control rounded-pill ps-4 py-2" placeholder="Oyun ara...">
                        <button class="btn position-absolute top-50 end-0 translate-middle-y me-2 text-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">
    
    <div class="d-flex justify-content-between align-items-end mb-4">
        <div>
            <h2 class="fw-bold display-6 section-title">Oyun Kütüphanesi</h2>
            <p class="text-muted mb-0">En son incelemeler, trendler ve daha fazlası.</p>
        </div>
        
        <ul class="nav nav-pills" id="pills-tab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill fw-bold" id="pills-new-tab" data-bs-toggle="pill" data-bs-target="#pills-new" type="button">
                    <i class="fas fa-clock me-2"></i> Yeni Eklenenler
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill fw-bold" id="pills-trend-tab" data-bs-toggle="pill" data-bs-target="#pills-trend" type="button">
                    <i class="fas fa-fire me-2"></i> Trendler
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content" id="pills-tabContent">
        
        <div class="tab-pane fade show active" id="pills-new">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php while($row = $new_games->fetch_assoc()): include 'includes/game_card_template.php'; endwhile; ?>
            </div>
        </div>

        <div class="tab-pane fade" id="pills-trend">
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php while($row = $trend_games->fetch_assoc()): include 'includes/game_card_template.php'; endwhile; ?>
            </div>
        </div>

    </div>
    
    <div class="text-center mt-5">
        <a href="oyunlar.php" class="btn btn-outline-primary btn-lg px-5 rounded-pill">
            Tüm Oyunları Keşfet <i class="fas fa-arrow-right ms-2"></i>
        </a>
    </div>
</div>

<div class="py-5 bg-dark text-white mt-5 position-relative overflow-hidden">
    <div class="container position-relative z-1">
        <div class="row text-center">
            <div class="col-md-4 mb-4 mb-md-0">
                <i class="fas fa-gamepad fa-3x text-primary mb-3"></i>
                <h3 class="fw-bold"><?php echo $conn->query("SELECT COUNT(*) FROM oyunlar")->fetch_row()[0]; ?></h3>
                <p class="text-white-50">İncelenen Oyun</p>
            </div>
            <div class="col-md-4 mb-4 mb-md-0">
                <i class="fas fa-users fa-3x text-warning mb-3"></i>
                <h3 class="fw-bold"><?php echo $conn->query("SELECT COUNT(*) FROM kullanicilar")->fetch_row()[0]; ?></h3>
                <p class="text-white-50">Kayıtlı Oyuncu</p>
            </div>
            <div class="col-md-4">
                <i class="fas fa-comment-dots fa-3x text-success mb-3"></i>
                <h3 class="fw-bold"><?php echo $conn->query("SELECT COUNT(*) FROM yorumlar")->fetch_row()[0]; ?></h3>
                <p class="text-white-50">Yapılan Yorum</p>
            </div>
        </div>
    </div>
    <div class="position-absolute top-0 start-0 w-100 h-100" style="background: url('assets/img/pattern.png'); opacity: 0.1;"></div>
</div>

<?php include 'includes/footer.php'; ?>