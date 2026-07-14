<?php
include 'includes/header.php';

$message = "";
$alertType = ""; // Uyarı rengi

// Form gönderildi mi?
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email_raw = $_POST["email"] ?? "";
    $sifre_raw = $_POST["sifre"] ?? "";

    if (trim($email_raw) === "" || trim($sifre_raw) === "") {
        $message = "Lütfen e-posta ve şifreyi girin.";
        $alertType = "danger";
    } else {
        $email = $conn->real_escape_string(trim($email_raw));

        $sql = "SELECT id, ad, email, sifre, rol, durum FROM kullanicilar WHERE email = '$email' LIMIT 1";
        $sonuc = $conn->query($sql);

        if ($sonuc && $sonuc->num_rows > 0) {
            $kullanici = $sonuc->fetch_assoc();

            // 1. ADIM: KULLANICI BANLI MI?
            if ($kullanici['durum'] === 'banli') {
                $message = "🚫 Hesabınız yönetici tarafından askıya alınmıştır. Giriş yapamazsınız.";
                $alertType = "danger";
            }
            // 2. ADIM: ŞİFRE DOĞRU MU?
            elseif (password_verify($sifre_raw, $kullanici['sifre'])) {
                $_SESSION['kullanici_id']  = $kullanici['id'];
                $_SESSION['kullanici_ad']  = $kullanici['ad'];
                $_SESSION['email']         = $kullanici['email'];
                $_SESSION['rol']           = $kullanici['rol'];
                
                echo "<script>window.location.href='index.php';</script>";
                exit;
            } else {
                $message = "Hatalı şifre girdiniz.";
                $alertType = "danger";
            }
        } else {
            $message = "Bu e-posta adresiyle kayıtlı üye bulunamadı.";
            $alertType = "warning";
        }
    }
}
?>

<div class="container d-flex justify-content-center align-items-center" style="min-height: 70vh;">
    <div class="card shadow-lg border-0 rounded-4" style="width: 100%; max-width: 400px;">
        <div class="card-body p-5">
            
            <div class="text-center mb-4">
                <i class="fas fa-gamepad fa-3x text-primary mb-3"></i>
                <h3 class="fw-bold">Tekrar Hoş Geldin!</h3>
            </div>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $alertType; ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">E-POSTA ADRESİ</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-envelope text-muted"></i></span>
                        <input type="email" name="email" class="form-control bg-light border-start-0" placeholder="ornek@site.com" required autocomplete="off">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-muted small fw-bold">ŞİFRE</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="fas fa-lock text-muted"></i></span>
                        <input type="password" name="sifre" class="form-control bg-light border-start-0" placeholder="******" required autocomplete="new-password">
                    </div>
                </div>

                <div class="d-grid gap-2 mt-4">
                    <button type="submit" class="btn btn-primary btn-lg shadow-sm">
                        Giriş Yap <i class="fas fa-sign-in-alt ms-2"></i>
                    </button>
                </div>
            </form>

            <div class="text-center mt-4">
                <p class="small text-muted">Hesabın yok mu? <a href="register.php" class="text-decoration-none fw-bold">Hemen Kayıt Ol</a></p>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>