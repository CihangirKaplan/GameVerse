<?php
include 'includes/header.php';

// KULLANICININ FAVORİLERİNİ ÇEK
$fav_ids = [];
if (isset($_SESSION['kullanici_id'])) {
    $uid = $_SESSION['kullanici_id'];
    $fav_res = $conn->query("SELECT oyun_id FROM favoriler WHERE kullanici_id = $uid");
    while($row = $fav_res->fetch_row()) { $fav_ids[] = $row[0]; }
}

// ----------------------------------------------------
// SAYFALAMA AYARLARI
// ----------------------------------------------------
$limit = 12; // Her sayfada kaç oyun görünsün?
$sayfa = isset($_GET['sayfa']) && is_numeric($_GET['sayfa']) ? (int)$_GET['sayfa'] : 1;
if ($sayfa < 1) $sayfa = 1;
$offset = ($sayfa - 1) * $limit; // Başlangıç noktası

// FİLTRELEME PARAMETRELERİ
$q_raw = $_GET['q'] ?? ''; $tur_filter = $_GET['tur'] ?? ''; $sirala = $_GET['sirala'] ?? '';
$q = trim($q_raw); $tur_filter = trim($tur_filter);

// TÜRLER
$sql_tur = "SELECT DISTINCT tur FROM oyunlar WHERE tur IS NOT NULL AND tur <> '' ORDER BY tur";
$tur_sonuc = $conn->query($sql_tur);

// WHERE KOŞULLARI
$where = [];
if ($q !== '') { $q_esc = $conn->real_escape_string($q); $where[] = "o.ad LIKE '%$q_esc%'"; }
if ($tur_filter !== '') { $tur_esc = $conn->real_escape_string($tur_filter); $where[] = "o.tur = '$tur_esc'"; }
$where_sql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// SIRALAMA
$orderby = ($sirala === 'puan') ? "ORDER BY ort_puan DESC" : "ORDER BY o.id DESC";

// ----------------------------------------------------
// 1. TOPLAM KAYIT SAYISINI BUL (Sayfalama İçin)
// ----------------------------------------------------
$sql_count = "SELECT COUNT(DISTINCT o.id) as toplam FROM oyunlar o $where_sql";
$total_result = $conn->query($sql_count)->fetch_assoc();
$total_records = $total_result['toplam'];
$total_pages = ceil($total_records / $limit);

// ----------------------------------------------------
// 2. ANA SORGU (LIMIT ve OFFSET Eklendi)
// ----------------------------------------------------
$sql = "SELECT o.id, o.ad, o.tur, o.fiyat, o.kapak_resmi, AVG(p.puan) AS ort_puan, COUNT(DISTINCT y.id) AS yorum_sayisi 
        FROM oyunlar o 
        LEFT JOIN puanlar p ON o.id = p.oyun_id 
        LEFT JOIN yorumlar y ON o.id = y.oyun_id 
        $where_sql 
        GROUP BY o.id 
        $orderby 
        LIMIT $limit OFFSET $offset"; // <-- SİHİRLİ KISIM

$sonuc = $conn->query($sql);

// SAĞ PANEL: POPÜLER OYUNLAR
$populer_sonuc = $conn->query("SELECT o.id, o.ad, o.kapak_resmi, COUNT(y.id) AS yorum_sayisi FROM oyunlar o LEFT JOIN yorumlar y ON o.id = y.oyun_id GROUP BY o.id HAVING yorum_sayisi > 0 ORDER BY yorum_sayisi DESC LIMIT 5");
?>

<style>
    /* Kalp Butonu Stili */
    .fav-btn-card {
        position: absolute; top: 10px; right: 10px; z-index: 10;
        background: rgba(0,0,0,0.6); border-radius: 50%; width: 35px; height: 35px;
        display: flex; align-items: center; justify-content: center;
        border: none; transition: 0.2s;
    }
    .fav-btn-card:hover { background: rgba(255,255,255,0.2); transform: scale(1.1); }
    .fav-btn-card i { color: #fff; transition: 0.2s; }
    .fav-btn-card i.fas { color: #ff4757; }
    .rating-badge { top: 10px; left: 10px; right: auto; }
</style>

<div class="bg-dark py-4 mb-4 border-bottom border-secondary">
    <div class="container">
        <h2 class="text-white fw-bold mb-0"><i class="fas fa-layer-group text-warning me-2"></i> Oyun Kütüphanesi</h2>
        <p class="text-white-50 mb-0">Toplam <?php echo $total_records; ?> oyun listeleniyor.</p>
    </div>
</div>

<div class="container py-4">
    <div class="row">
        <div class="col-lg-9">
            <div class="card shadow-sm mb-4 border-0 bg-dark">
                <div class="card-body">
                    <form method="GET" action="oyunlar.php" class="row g-3 align-items-center">
                        <div class="col-md-5"><input type="text" name="q" class="form-control bg-secondary text-white border-0" placeholder="Oyun ara..." value="<?php echo htmlspecialchars($q); ?>"></div>
                        <div class="col-md-3">
                            <select name="tur" class="form-select bg-secondary text-white border-0" onchange="this.form.submit()">
                                <option value="">Tüm Türler</option>
                                <?php if ($tur_sonuc) while ($t = $tur_sonuc->fetch_assoc()): ?>
                                    <option value="<?php echo htmlspecialchars($t['tur']); ?>" <?php echo ($tur_filter === $t['tur']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($t['tur']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="sirala" class="form-select bg-secondary text-white border-0" onchange="this.form.submit()">
                                <option value="">Yeni Eklenenler</option>
                                <option value="puan" <?php echo $sirala === 'puan' ? 'selected' : ''; ?>>En Yüksek Puan</option>
                            </select>
                        </div>
                        <input type="hidden" name="sayfa" value="1">
                    </form>
                </div>
            </div>

            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
                <?php if ($sonuc && $sonuc->num_rows > 0): ?>
                    <?php while ($row = $sonuc->fetch_assoc()): 
                        $is_fav = in_array($row['id'], $fav_ids); 
                    ?>
                        <div class="col">
                            <div class="card h-100 game-card shadow-sm border-0 bg-dark text-white">
                                <div class="position-relative">
                                    <a href="oyun_detay.php?id=<?php echo $row['id']; ?>">
                                        <img src="<?php echo !empty($row['kapak_resmi']) ? htmlspecialchars($row['kapak_resmi']) : 'assets/img/no-image.jpg'; ?>" class="card-img-top" alt="Kapak">
                                    </a>
                                    <?php if($row['ort_puan'] > 0): ?>
                                        <div class="rating-badge"><i class="fas fa-star text-warning"></i> <?php echo number_format($row['ort_puan'], 1); ?></div>
                                    <?php endif; ?>
                                    <button class="fav-btn-card" onclick="toggleGlobalFav(this, <?php echo $row['id']; ?>)">
                                        <i class="<?php echo $is_fav ? 'fas' : 'far'; ?> fa-heart"></i>
                                    </button>
                                </div>
                                <div class="card-body">
                                    <small class="text-info fw-bold"><?php echo htmlspecialchars($row['tur']); ?></small>
                                    <h5 class="card-title fw-bold mt-1 text-truncate">
                                        <a href="oyun_detay.php?id=<?php echo $row['id']; ?>" class="text-white text-decoration-none"><?php echo htmlspecialchars($row['ad']); ?></a>
                                    </h5>
                                    <div class="d-flex justify-content-between align-items-center mt-3 border-top border-secondary pt-3">
                                        <span class="fw-bold text-success"><?php echo $row['fiyat'] > 0 ? number_format($row['fiyat'], 2).' ₺' : 'Ücretsiz'; ?></span>
                                        <small class="text-muted"><i class="fas fa-comment"></i> <?php echo $row['yorum_sayisi']; ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12"><div class="alert alert-secondary">Kriterlere uygun oyun bulunamadı.</div></div>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1): ?>
            <div class="mt-5 d-flex justify-content-center">
                <nav aria-label="Sayfalama">
                    <ul class="pagination">
                        <li class="page-item <?php if($sayfa <= 1){ echo 'disabled'; } ?>">
                            <a class="page-link bg-dark text-white border-secondary" href="<?php if($sayfa > 1){ echo "?sayfa=".($sayfa - 1)."&q=$q&tur=$tur_filter&sirala=$sirala"; } ?>">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        </li>

                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <li class="page-item <?php if($sayfa == $i){ echo 'active'; } ?>">
                                <a class="page-link <?php echo ($sayfa == $i) ? 'bg-primary border-primary' : 'bg-dark text-white border-secondary'; ?>" 
                                   href="?sayfa=<?php echo $i; ?>&q=<?php echo $q; ?>&tur=<?php echo $tur_filter; ?>&sirala=<?php echo $sirala; ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php endfor; ?>

                        <li class="page-item <?php if($sayfa >= $total_pages){ echo 'disabled'; } ?>">
                            <a class="page-link bg-dark text-white border-secondary" href="<?php if($sayfa < $total_pages){ echo "?sayfa=".($sayfa + 1)."&q=$q&tur=$tur_filter&sirala=$sirala"; } ?>">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>

        </div>

        <div class="col-lg-3 mt-4 mt-lg-0">
            <div class="card shadow-sm border-0 bg-dark text-white">
                <div class="card-header border-bottom border-secondary bg-transparent pt-3">
                    <h5 class="fw-bold m-0"><i class="fas fa-fire text-danger"></i> Popüler</h5>
                </div>
                <div class="card-body p-0">
                    <ul class="list-group list-group-flush bg-transparent">
                        <?php if ($populer_sonuc) while ($p = $populer_sonuc->fetch_assoc()): ?>
                            <li class="list-group-item bg-transparent border-secondary text-white d-flex align-items-center py-3">
                                <img src="<?php echo htmlspecialchars($p['kapak_resmi']); ?>" class="rounded" style="width: 50px; height: 50px; object-fit: cover;">
                                <div class="ms-3">
                                    <a href="oyun_detay.php?id=<?php echo $p['id']; ?>" class="text-white text-decoration-none fw-bold d-block text-truncate" style="max-width: 120px;"><?php echo htmlspecialchars($p['ad']); ?></a>
                                    <small class="text-muted"><?php echo $p['yorum_sayisi']; ?> Yorum</small>
                                </div>
                            </li>
                        <?php endwhile; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>