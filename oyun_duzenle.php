<?php
include 'includes/header.php';

// GÜVENLİK
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    echo "<script>window.location.href='index.php';</script>"; exit;
}

$id = (int)$_GET['id'];
$sql = "SELECT * FROM oyunlar WHERE id = $id";
$res = $conn->query($sql);
$oyun = $res->fetch_assoc();

if (!$oyun) { die("Oyun bulunamadı."); }

// GALERİ LİNKLERİ
$galeri_res = $conn->query("SELECT resim_url FROM oyun_galeri WHERE oyun_id=$id");
$mevcut_linkler = [];
while($row = $galeri_res->fetch_assoc()) { $mevcut_linkler[] = $row['resim_url']; }
$galeri_text = implode("\n", $mevcut_linkler);

$message = "";

// --------------------------------------------------------------------
// GÜNCELLEME İŞLEMİ (POST)
// --------------------------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // 1. TEMEL VERİLER
    $ad = $conn->real_escape_string($_POST["ad"]);
    $tur = $conn->real_escape_string($_POST["tur"]);
    $fiyat = (float)$_POST["fiyat"];
    $kapak = $conn->real_escape_string($_POST["kapak_resmi"]);
    $fragman = $conn->real_escape_string($_POST["fragman_url"]);
    $aciklama = $conn->real_escape_string($_POST["aciklama"]);
    
    // 2. DETAYLAR
    $gelistirici = $conn->real_escape_string($_POST["gelistirici"]);
    $yayinci = $conn->real_escape_string($_POST["yayinci"]);
    
    // 3. MAĞAZALAR
    $steam = $conn->real_escape_string($_POST["steam_url"]);
    $epic = $conn->real_escape_string($_POST["epic_url"]);
    $ps = $conn->real_escape_string($_POST["ps_url"]);
    $xbox = $conn->real_escape_string($_POST["xbox_url"]);

    // 4. BENZER OYUNLAR (İŞTE EKSİK OLAN KISIM BURASIYDI!)
    $benzer = $conn->real_escape_string($_POST["benzer_oyunlar_json"]);

    // 5. SİSTEM GEREKSİNİMLERİ
    $min_os = $conn->real_escape_string($_POST["sys_min_os"]); $min_cpu = $conn->real_escape_string($_POST["sys_min_cpu"]);
    $min_ram = $conn->real_escape_string($_POST["sys_min_ram"]); $min_gpu = $conn->real_escape_string($_POST["sys_min_gpu"]);
    $min_sto = $conn->real_escape_string($_POST["sys_min_storage"]);
    
    $rec_os = $conn->real_escape_string($_POST["sys_rec_os"]); $rec_cpu = $conn->real_escape_string($_POST["sys_rec_cpu"]);
    $rec_ram = $conn->real_escape_string($_POST["sys_rec_ram"]); $rec_gpu = $conn->real_escape_string($_POST["sys_rec_gpu"]);
    $rec_sto = $conn->real_escape_string($_POST["sys_rec_storage"]);

    $fragman_sql = empty($fragman) ? "NULL" : "'$fragman'";

    // SQL UPDATE SORGUSU (ARTIK benzer_oyunlar EKLİ)
    $sql = "UPDATE oyunlar SET 
            ad='$ad', tur='$tur', fiyat=$fiyat, kapak_resmi='$kapak', fragman_url=$fragman_sql, aciklama='$aciklama',
            steam_url='$steam', epic_url='$epic', ps_url='$ps', xbox_url='$xbox', 
            benzer_oyunlar='$benzer', 
            gelistirici='$gelistirici', yayinci='$yayinci',
            sys_min_os='$min_os', sys_min_cpu='$min_cpu', sys_min_ram='$min_ram', sys_min_gpu='$min_gpu', sys_min_storage='$min_sto',
            sys_rec_os='$rec_os', sys_rec_cpu='$rec_cpu', sys_rec_ram='$rec_ram', sys_rec_gpu='$rec_gpu', sys_rec_storage='$rec_sto'
            WHERE id=$id";

    if ($conn->query($sql)) {
        // Galeri Güncelleme
        $galeri_raw = $_POST["galeri_links"] ?? "";
        $conn->query("DELETE FROM oyun_galeri WHERE oyun_id=$id");
        if (!empty($galeri_raw)) {
            foreach (explode("\n", $galeri_raw) as $l) { if(trim($l)) $conn->query("INSERT INTO oyun_galeri (oyun_id, resim_url) VALUES ($id, '".trim($l)."')"); }
        }
        
        $message = "✅ Oyun başarıyla güncellendi!";
        echo "<script>setTimeout(function(){ window.location.href = window.location.href; }, 1500);</script>";
        
        // Veriyi tazele
        $oyun = $conn->query("SELECT * FROM oyunlar WHERE id = $id")->fetch_assoc();
    } else {
        $message = "Hata: " . $conn->error;
    }
}
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="container mt-4 pb-5">
    
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit"></i> Oyunu Düzenle: <?php echo htmlspecialchars($oyun['ad']); ?></h2>
        <a href="oyun_detay.php?id=<?php echo $id; ?>" class="btn btn-secondary">Geri Dön</a>
    </div>

    <div class="card bg-dark text-white mb-4 border-warning border-2">
        <div class="card-body d-flex align-items-center justify-content-between">
            <div><h5 class="m-0 text-warning"><i class="fas fa-magic me-2"></i> RAWG Verilerini Çek</h5></div>
            <button type="button" class="btn btn-warning fw-bold" id="btnFetchRawg">
                <span id="btnText">Verileri Çek ve Doldur</span> <span id="btnLoading" class="spinner-border spinner-border-sm d-none"></span>
            </button>
        </div>
    </div>

    <?php if ($message): ?><div class="alert alert-info"><?php echo $message; ?></div><?php endif; ?>

    <form method="POST" action="" class="card p-4 shadow-sm border-0">
        <div class="row g-3">
            
            <div class="col-12 bg-light p-3 rounded border border-danger mb-3">
                <label class="form-label text-danger fw-bold">⚠️ TEST ALANI: Benzer Oyunlar Verisi (Butona basınca burası dolmalı!)</label>
                <input type="text" id="inpBenzer" name="benzer_oyunlar_json" class="form-control" value='<?php echo $oyun['benzer_oyunlar']; ?>'>
            </div>

            <div class="col-md-6"><label class="form-label">Oyun Adı</label><input type="text" id="inpName" name="ad" class="form-control" value="<?php echo htmlspecialchars($oyun['ad']); ?>" required></div>
            <div class="col-md-3"><label class="form-label">Tür</label><input type="text" id="inpGenre" name="tur" class="form-control" value="<?php echo htmlspecialchars($oyun['tur']); ?>"></div>
            <div class="col-md-3"><label class="form-label">Fiyat (₺)</label><input type="number" step="0.01" name="fiyat" class="form-control" value="<?php echo $oyun['fiyat']; ?>"></div>

            <div class="col-md-6"><label class="form-label">Geliştirici</label><input type="text" id="inpDev" name="gelistirici" class="form-control" value="<?php echo htmlspecialchars($oyun['gelistirici']); ?>"></div>
            <div class="col-md-6"><label class="form-label">Yayıncı</label><input type="text" id="inpPub" name="yayinci" class="form-control" value="<?php echo htmlspecialchars($oyun['yayinci']); ?>"></div>
            
            <div class="col-12"><label class="form-label">Kapak Resmi</label><input type="text" id="inpImg" name="kapak_resmi" class="form-control" value="<?php echo htmlspecialchars($oyun['kapak_resmi']); ?>"></div>
            <div class="col-12"><label class="form-label">Fragman URL</label><input type="text" id="inpFragman" name="fragman_url" class="form-control" value="<?php echo htmlspecialchars($oyun['fragman_url']); ?>"></div>

            <div class="col-md-3"><label>Steam</label><input type="text" id="urlSteam" name="steam_url" class="form-control form-control-sm" value="<?php echo htmlspecialchars($oyun['steam_url']); ?>"></div>
            <div class="col-md-3"><label>Epic</label><input type="text" id="urlEpic" name="epic_url" class="form-control form-control-sm" value="<?php echo htmlspecialchars($oyun['epic_url']); ?>"></div>
            <div class="col-md-3"><label>PS</label><input type="text" id="urlPS" name="ps_url" class="form-control form-control-sm" value="<?php echo htmlspecialchars($oyun['ps_url']); ?>"></div>
            <div class="col-md-3"><label>Xbox</label><input type="text" id="urlXbox" name="xbox_url" class="form-control form-control-sm" value="<?php echo htmlspecialchars($oyun['xbox_url']); ?>"></div>

            <div class="col-12 mt-3"><label class="form-label">Galeri</label><textarea id="inpGaleri" name="galeri_links" class="form-control" rows="4"><?php echo htmlspecialchars($galeri_text); ?></textarea></div>
            <div class="col-12"><label class="form-label">Açıklama</label><textarea name="aciklama" id="summernote"><?php echo $oyun['aciklama']; ?></textarea></div>

            <div class="col-md-6"><h6 class="text-muted">Minimum</h6><input type="text" id="minOS" name="sys_min_os" class="form-control mb-1" value="<?php echo $oyun['sys_min_os']; ?>"><input type="text" id="minCPU" name="sys_min_cpu" class="form-control mb-1" value="<?php echo $oyun['sys_min_cpu']; ?>"><input type="text" id="minRAM" name="sys_min_ram" class="form-control mb-1" value="<?php echo $oyun['sys_min_ram']; ?>"><input type="text" id="minGPU" name="sys_min_gpu" class="form-control mb-1" value="<?php echo $oyun['sys_min_gpu']; ?>"><input type="text" id="minSTO" name="sys_min_storage" class="form-control mb-1" value="<?php echo $oyun['sys_min_storage']; ?>"></div>
            <div class="col-md-6"><h6 class="text-muted">Önerilen</h6><input type="text" id="recOS" name="sys_rec_os" class="form-control mb-1" value="<?php echo $oyun['sys_rec_os']; ?>"><input type="text" id="recCPU" name="sys_rec_cpu" class="form-control mb-1" value="<?php echo $oyun['sys_rec_cpu']; ?>"><input type="text" id="recRAM" name="sys_rec_ram" class="form-control mb-1" value="<?php echo $oyun['sys_rec_ram']; ?>"><input type="text" id="recGPU" name="sys_rec_gpu" class="form-control mb-1" value="<?php echo $oyun['sys_rec_gpu']; ?>"><input type="text" id="recSTO" name="sys_rec_storage" class="form-control mb-1" value="<?php echo $oyun['sys_rec_storage']; ?>"></div>

            <div class="col-12 mt-4"><button type="submit" class="btn btn-success btn-lg w-100">Güncelle</button></div>
        </div>
    </form>
</div>

<script>
    // API BUTONU
    $('#btnFetchRawg').click(function() {
        var gameName = $('#inpName').val();
        if(!gameName) { Swal.fire('Hata', 'Oyun adı girin', 'warning'); return; }

        $('#btnText').text('Aranıyor...'); $('#btnLoading').removeClass('d-none'); $(this).prop('disabled', true);

        $.ajax({
            url: 'api_fetch.php', type: 'GET', data: { game_name: gameName }, dataType: 'json',
            success: function(data) {
                if(data.success === false) { 
                    Swal.fire('Hata', data.message, 'error'); 
                } else {
                    // Diğer alanlar...
                    $('#inpName').val(data.ad); 
                    // ... (Diğer doldurma işlemleri aynen kalıyor)
                    $('#inpImg').val(data.kapak_resmi); 
                    $('#previewImg').attr('src', data.kapak_resmi).show();
                    
                    // *** BENZER OYUNLAR KONTROLÜ ***
                    if(data.similar && data.similar.length > 0) {
                        // Veriyi JSON string'e çevirip gizli kutuya yaz
                        $('#inpBenzer').val(JSON.stringify(data.similar));
                        console.log("Benzer oyunlar bulundu:", data.similar); // Konsola yaz
                    } else {
                        alert("UYARI: API bu oyun için 'Benzer Oyun' verisi bulamadı!");
                        $('#inpBenzer').val(''); // Boşalt
                    }

                    Swal.fire({ icon: 'success', title: 'Başarılı!', text: 'Kırmızı kutuyu kontrol et!', timer: 2000, showConfirmButton: false });
                }
            },
            complete: function() { $('#btnText').text('Verileri Çek'); $('#btnLoading').addClass('d-none'); $('#btnFetchRawg').prop('disabled', false); }
        });
    });
</script>
<?php include 'includes/footer.php'; ?>