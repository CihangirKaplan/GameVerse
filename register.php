<?php
include 'includes/header.php';

$message = "";
$alertType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $ad_raw    = $_POST["ad"] ?? "";
    $email_raw = $_POST["email"] ?? "";
    $sifre_raw = $_POST["sifre"] ?? "";

    if (trim($ad_raw) === "" || trim($email_raw) === "" || trim($sifre_raw) === "") {
        $message = "Lütfen tüm alanları doldurun.";
        $alertType = "danger";
    } else {
        $ad    = $conn->real_escape_string(trim($ad_raw));
        $email = $conn->real_escape_string(trim($email_raw));
        $sifre = password_hash($sifre_raw, PASSWORD_DEFAULT);

        // E-posta kontrolü
        $checkSql = "SELECT id FROM kullanicilar WHERE email = '$email'";
        $checkResult = $conn->query($checkSql);

        if ($checkResult->num_rows > 0) {
            $message = "Bu e-posta adresi zaten kullanılıyor.";
            $alertType = "warning";
        } else {
            $sql_ekle = "INSERT INTO kullanicilar (ad, email, sifre) VALUES ('$ad', '$email', '$sifre')";
            
            if ($conn->query($sql_ekle)) {
                $message = "Kayıt başarılı! Giriş yapabilirsiniz.";
                $alertType = "success";
                // Başarılı olunca 2 saniye sonra login sayfasına atalım
                echo "<meta http-equiv='refresh' content='2;url=login.php'>"; 
            } else {
                $message = "Hata oluştu: " . $conn->error;
                $alertType = "danger";
            }
        }
    }
}
?>

<div class="container d-flex justify-content-center align-items-center" style="min-height: 80vh;">
    <div class="card shadow-lg border-0 rounded-4" style="width: 100%; max-width: 450px;">
        <div class="card-body p-5">
            
            <div class="text-center mb-4">
                <i class="fas fa-user-plus fa-3x text-success mb-3"></i>
                <h3 class="fw-bold">Aramıza Katıl</h3>
                <p class="text-muted small">GameVerse dünyasında yerini al.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $alertType; ?>" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">AD SOYAD / KULLANICI ADI</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-user text-muted"></i></span>
                        <input type="text" name="ad" class="form-control bg-light border-start-0" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">E-POSTA ADRESİ</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control bg-light border-start-0" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">ŞİFRE BELİRLE</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                        <input type="password" name="sifre" class="form-control bg-light border-start-0" required>
                    </div>
                    <div class="form-text text-muted small">Şifrenizi kimseyle paylaşmayın.</div>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-success btn-lg shadow-sm">
                        Kayıt Ol <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </div>
            </form>

            <div class="text-center mt-4">
                <p class="small text-muted">Zaten hesabın var mı? <a href="login.php" class="text-decoration-none fw-bold text-primary">Giriş Yap</a></p>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>