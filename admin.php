<?php
include 'includes/header.php';
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') { echo "<script>window.location.href='index.php';</script>"; exit; }
$message = "";

// OYUN SİLME
if (isset($_GET['sil_oyun_id'])) {
    $conn->query("DELETE FROM oyunlar WHERE id=".(int)$_GET['sil_oyun_id']);
    echo "<script>window.location.href='admin.php?tab=liste';</script>";
}

// OYUN EKLEME
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['oyun_ekle_form'])) {
    // Verileri Al
    $ad = $conn->real_escape_string($_POST["ad"]);
    $tur = $conn->real_escape_string($_POST["tur"]);
    $cikis = $_POST["cikis_tarihi"] ?: "NULL";
    $fiyat = (float)$_POST["fiyat"];
    $kapak = $conn->real_escape_string($_POST["kapak_resmi"]);
    $fragman = $conn->real_escape_string($_POST["fragman_url"]);
    $aciklama = $conn->real_escape_string($_POST["aciklama"]);
    $galeri_raw = $_POST["galeri_links"] ?? "";
    $steam = $conn->real_escape_string($_POST["steam_url"]);
    $epic = $conn->real_escape_string($_POST["epic_url"]);
    $ps = $conn->real_escape_string($_POST["ps_url"]);
    $xbox = $conn->real_escape_string($_POST["xbox_url"]);
    $gelistirici = $conn->real_escape_string($_POST["gelistirici"]);
    $yayinci = $conn->real_escape_string($_POST["yayinci"]);
    
    // *** KRİTİK KISIM: BENZER OYUNLAR ***
    $benzer = $conn->real_escape_string($_POST["benzer_oyunlar_json"]);

    // Sistem Gereksinimleri
    $min_os = $conn->real_escape_string($_POST["sys_min_os"]); $min_cpu = $conn->real_escape_string($_POST["sys_min_cpu"]);
    $min_ram = $conn->real_escape_string($_POST["sys_min_ram"]); $min_gpu = $conn->real_escape_string($_POST["sys_min_gpu"]); $min_sto = $conn->real_escape_string($_POST["sys_min_storage"]);
    $rec_os = $conn->real_escape_string($_POST["sys_rec_os"]); $rec_cpu = $conn->real_escape_string($_POST["sys_rec_cpu"]);
    $rec_ram = $conn->real_escape_string($_POST["sys_rec_ram"]); $rec_gpu = $conn->real_escape_string($_POST["sys_rec_gpu"]); $rec_sto = $conn->real_escape_string($_POST["sys_rec_storage"]);

    $tarih_sql = ($cikis !== "NULL") ? "'$cikis'" : "NULL";
    $kapak_sql = $kapak ? "'$kapak'" : "NULL";
    $fragman_sql = $fragman ? "'$fragman'" : "NULL";

    $sql = "INSERT INTO oyunlar (ad, tur, cikis_tarihi, fiyat, aciklama, kapak_resmi, fragman_url, steam_url, epic_url, ps_url, xbox_url, benzer_oyunlar, gelistirici, yayinci, sys_min_os, sys_min_cpu, sys_min_ram, sys_min_gpu, sys_min_storage, sys_rec_os, sys_rec_cpu, sys_rec_ram, sys_rec_gpu, sys_rec_storage) 
            VALUES ('$ad', '$tur', $tarih_sql, $fiyat, '$aciklama', $kapak_sql, $fragman_sql, '$steam', '$epic', '$ps', '$xbox', '$benzer', '$gelistirici', '$yayinci', '$min_os', '$min_cpu', '$min_ram', '$min_gpu', '$min_sto', '$rec_os', '$rec_cpu', '$rec_ram', '$rec_gpu', '$rec_sto')";

    if ($conn->query($sql)) {
        $yeni_id = $conn->insert_id;
        if (!empty($galeri_raw)) {
            foreach (explode("\n", $galeri_raw) as $l) { if(trim($l)) $conn->query("INSERT INTO oyun_galeri (oyun_id, resim_url) VALUES ($yeni_id, '".trim($l)."')"); }
        }
        $message = "✅ Oyun başarıyla eklendi!";
    } else { $message = "Hata: " . $conn->error; }
}
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="container mt-4 mb-5">
    <h2 class="mb-4">Admin Paneli</h2>
    
    <ul class="nav nav-tabs mb-4" id="adminTab" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#oyun-ekle">🎮 Yeni Oyun Ekle</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#oyun-listesi">📝 Oyun Listesi</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#kullanicilar">👥 Kullanıcılar</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="oyun-ekle">
            <div class="card bg-dark text-white mb-4 border-warning border-2">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div><h5 class="m-0 text-warning"><i class="fas fa-magic me-2"></i> RAWG Otomatik Doldur</h5></div>
                    <button type="button" class="btn btn-warning fw-bold" id="btnFetchRawg"><span id="btnText">Verileri Çek</span> <span id="btnLoading" class="spinner-border spinner-border-sm d-none"></span></button>
                </div>
            </div>
            
            <?php if ($message): ?><div class="alert alert-info"><?php echo $message; ?></div><?php endif; ?>

            <div class="card p-4 shadow-sm border-0">
                <form method="POST" action="" class="row g-3">
                    <input type="hidden" name="oyun_ekle_form" value="1">
                    
                    <input type="hidden" id="inpBenzer" name="benzer_oyunlar_json">

                    <h5 class="text-primary border-bottom pb-2">Oyun Bilgileri</h5>
                    <div class="col-md-6"><label class="form-label">Oyun Adı</label><input type="text" id="inpName" name="ad" class="form-control" required></div>
                    <div class="col-md-3"><label class="form-label">Tür</label><input type="text" id="inpGenre" name="tur" class="form-control"></div>
                    <div class="col-md-3"><label class="form-label">Tarih</label><input type="date" id="inpDate" name="cikis_tarihi" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Fiyat</label><input type="number" step="0.01" name="fiyat" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Geliştirici</label><input type="text" id="inpDev" name="gelistirici" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Yayıncı</label><input type="text" id="inpPub" name="yayinci" class="form-control"></div>
                    
                    <div class="col-12"><label class="form-label">Kapak</label><input type="text" id="inpImg" name="kapak_resmi" class="form-control"><div class="mt-2"><img id="previewImg" src="" style="height: 100px; display:none;"></div></div>
                    <div class="col-12"><label class="form-label">Fragman</label><input type="text" id="inpFragman" name="fragman_url" class="form-control"></div>
                    
                    <h5 class="text-info border-bottom pb-2 mt-4">Mağazalar</h5>
                    <div class="col-md-3"><input type="text" id="urlSteam" name="steam_url" class="form-control form-control-sm" placeholder="Steam"></div>
                    <div class="col-md-3"><input type="text" id="urlEpic" name="epic_url" class="form-control form-control-sm" placeholder="Epic"></div>
                    <div class="col-md-3"><input type="text" id="urlPS" name="ps_url" class="form-control form-control-sm" placeholder="PS"></div>
                    <div class="col-md-3"><input type="text" id="urlXbox" name="xbox_url" class="form-control form-control-sm" placeholder="Xbox"></div>

                    <div class="col-12 mt-3"><label class="form-label">Galeri Linkleri</label><textarea id="inpGaleri" name="galeri_links" class="form-control" rows="3"></textarea></div>
                    <div class="col-12"><label class="form-label">Açıklama</label><textarea name="aciklama" id="summernote"></textarea></div>

                    <h5 class="text-warning border-bottom pb-2 mt-4">Sistem</h5>
                    <div class="col-md-6"><h6 class="text-muted">Minimum</h6><input type="text" id="minOS" name="sys_min_os" class="form-control mb-1" placeholder="OS"><input type="text" id="minGPU" name="sys_min_gpu" class="form-control mb-1" placeholder="GPU"><input type="text" id="minCPU" name="sys_min_cpu" class="form-control mb-1" placeholder="CPU"><input type="text" id="minRAM" name="sys_min_ram" class="form-control mb-1" placeholder="RAM"><input type="text" id="minSTO" name="sys_min_storage" class="form-control mb-1" placeholder="Storage"></div>
                    <div class="col-md-6"><h6 class="text-muted">Önerilen</h6><input type="text" id="recOS" name="sys_rec_os" class="form-control mb-1" placeholder="OS"><input type="text" id="recGPU" name="sys_rec_gpu" class="form-control mb-1" placeholder="GPU"><input type="text" id="recCPU" name="sys_rec_cpu" class="form-control mb-1" placeholder="CPU"><input type="text" id="recRAM" name="sys_rec_ram" class="form-control mb-1" placeholder="RAM"><input type="text" id="recSTO" name="sys_rec_storage" class="form-control mb-1" placeholder="Storage"></div>

                    <div class="col-12 mt-3"><button type="submit" class="btn btn-success btn-lg w-100">Kaydet</button></div>
                </form>
            </div>
        </div>

        <div class="tab-pane fade" id="oyun-listesi">
            <div class="card p-3 border-0 shadow-sm">
                <table class="table table-hover">
                    <thead class="table-dark"><tr><th>ID</th><th>Oyun</th><th>İşlem</th></tr></thead>
                    <tbody>
                        <?php $oRes=$conn->query("SELECT id,ad FROM oyunlar ORDER BY id DESC"); while($o=$oRes->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $o['id']; ?></td>
                            <td><?php echo htmlspecialchars($o['ad']); ?></td>
                            <td>
                                <a href="oyun_duzenle.php?id=<?php echo $o['id']; ?>" class="btn btn-sm btn-primary">Düzenle</a>
                                <a href="admin.php?sil_oyun_id=<?php echo $o['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Silinsin mi?')">Sil</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-pane fade" id="kullanicilar">
            <div class="alert alert-secondary">Kullanıcı yönetimi kodları buraya...</div>
        </div>
    </div>
</div>

<script>
    $('#summernote').summernote({ height: 200 });
    $('#inpImg').on('input', function() { var url = $(this).val(); if(url) $('#previewImg').attr('src', url).show(); });

    $('#btnFetchRawg').click(function() {
        var gameName = $('#inpName').val();
        if(!gameName) { Swal.fire('Hata', 'Oyun adı girin', 'warning'); return; }
        $('#btnText').text('Aranıyor...'); $('#btnLoading').removeClass('d-none'); $(this).prop('disabled', true);

        $.ajax({
            url: 'api_fetch.php', type: 'GET', data: { game_name: gameName }, dataType: 'json',
            success: function(data) {
                if(data.success === false) { Swal.fire('Hata', data.message, 'error'); }
                else {
                    $('#inpName').val(data.ad); $('#inpDate').val(data.cikis_tarihi); $('#inpDev').val(data.gelistirici);
                    $('#inpPub').val(data.yayinci); $('#inpImg').val(data.kapak_resmi); $('#previewImg').attr('src', data.kapak_resmi).show();
                    $('#inpFragman').val(data.fragman);
                    $('#summernote').summernote('code', data.aciklama);
                    if(data.galeri) $('#inpGaleri').val(data.galeri.join('\n'));
                    if(data.stores) { $('#urlSteam').val(data.stores.steam); $('#urlEpic').val(data.stores.epic); $('#urlPS').val(data.stores.ps); $('#urlXbox').val(data.stores.xbox); }
                    
                    // *** KRİTİK: BENZER OYUNLARI DOLDUR ***
                    if(data.similar) { $('#inpBenzer').val(JSON.stringify(data.similar)); }

                    $('#minOS').val(data.req_min.os); $('#minGPU').val(data.req_min.gpu); $('#minCPU').val(data.req_min.cpu); $('#minRAM').val(data.req_min.ram); $('#minSTO').val(data.req_min.sto);
                    $('#recOS').val(data.req_rec.os); $('#recGPU').val(data.req_rec.gpu); $('#recCPU').val(data.req_rec.cpu); $('#recRAM').val(data.req_rec.ram); $('#recSTO').val(data.req_rec.sto);
                    
                    Swal.fire('Başarılı', 'Veriler çekildi!', 'success');
                }
            },
            complete: function() { $('#btnText').text('Verileri Çek'); $('#btnLoading').addClass('d-none'); $('#btnFetchRawg').prop('disabled', false); }
        });
    });
</script>
<?php include 'includes/footer.php'; ?>