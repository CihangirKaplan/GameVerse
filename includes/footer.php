</main> <footer class="bg-dark text-white pt-5 pb-4 mt-auto border-top border-secondary">
    <div class="container">
        <div class="row">
            <div class="col-md-4 col-lg-4 mb-4">
                <h5 class="text-uppercase mb-4 font-weight-bold text-warning"><i class="fas fa-gamepad"></i> GameVerse</h5>
                <p class="small text-white-50">
                    Oyun dünyasındaki en güncel incelemeler, tarafsız yorumlar ve detaylı analizler için doğru adrestesiniz.
                    Topluluğumuza katılın ve oyun tutkusunu paylaşın.
                </p>
                <div class="mt-3">
                    <a href="#" class="btn btn-outline-light btn-sm btn-floating m-1 rounded-circle border-0 bg-secondary"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm btn-floating m-1 rounded-circle border-0 bg-secondary"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm btn-floating m-1 rounded-circle border-0 bg-secondary"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="btn btn-outline-light btn-sm btn-floating m-1 rounded-circle border-0 bg-secondary"><i class="fab fa-discord"></i></a>
                </div>
            </div>

            <div class="col-md-3 col-lg-3 col-xl-3 mx-auto mb-4">
                <h6 class="text-uppercase fw-bold mb-4 text-info">Hızlı Erişim</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php" class="text-white-50 text-decoration-none hover-white">Ana Sayfa</a></li>
                    <li class="mb-2"><a href="oyunlar.php" class="text-white-50 text-decoration-none hover-white">Oyun Kütüphanesi</a></li>
                    <?php if(!isset($_SESSION['kullanici_id'])): ?>
                        <li class="mb-2"><a href="login.php" class="text-white-50 text-decoration-none hover-white">Giriş Yap</a></li>
                        <li class="mb-2"><a href="register.php" class="text-white-50 text-decoration-none hover-white">Kayıt Ol</a></li>
                    <?php else: ?>
                        <li class="mb-2"><a href="profil.php" class="text-white-50 text-decoration-none hover-white">Profilim</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="col-md-4 col-lg-3 col-xl-3 mx-auto mb-md-0 mb-4">
                <h6 class="text-uppercase fw-bold mb-4 text-info">İletişim</h6>
                <p class="small text-white-50"><i class="fas fa-map-marker-alt me-3 text-warning"></i> İstanbul, Türkiye</p>
                <p class="small text-white-50"><i class="fas fa-envelope me-3 text-warning"></i> info@gameverse.com</p>
                <p class="small text-white-50"><i class="fas fa-phone me-3 text-warning"></i> +90 555 123 45 67</p>
            </div>
        </div>
        
        <div class="row align-items-center border-top border-secondary pt-3 mt-3">
            <div class="col-md-7 col-lg-8 text-center text-md-start">
                <div class="p-3 small text-white-50">
                    © <?php echo date("Y"); ?> Copyright: <strong class="text-white">GameVerse</strong>
                </div>
            </div>
            <div class="col-md-5 col-lg-4 ml-lg-0 text-center text-md-end">
                <a class="text-white-50 text-decoration-none mx-2 small hover-white" href="#">Gizlilik</a>
                <a class="text-white-50 text-decoration-none small hover-white" href="#">Kullanım Şartları</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    
    /* --- 1. DARK MODE MANTIĞI --- */
    const body = document.body;
    const btn = document.getElementById('darkToggle');
    const icon = btn ? btn.querySelector('i') : null;

    // Cookie okuma fonksiyonu
    function getCookie(name) {
        const value = `; ${document.cookie}`;
        const parts = value.split(`; ${name}=`);
        if (parts.length === 2) return parts.pop().split(';').shift();
    }

    // Başlangıç kontrolü
    const isDark = getCookie('darkMode') === 'on' || localStorage.getItem('darkMode') === 'on';
    
    if (isDark) {
        body.classList.add('dark-mode');
        if(icon) { icon.classList.remove('fa-moon'); icon.classList.add('fa-sun'); }
    }

    if (btn) {
        btn.addEventListener('click', function() {
            body.classList.toggle('dark-mode');
            const modeActive = body.classList.contains('dark-mode');
            
            // İkonu değiştir
            if (modeActive) {
                icon.classList.remove('fa-moon'); icon.classList.add('fa-sun');
            } else {
                icon.classList.remove('fa-sun'); icon.classList.add('fa-moon');
            }

            // Kaydet
            const val = modeActive ? 'on' : 'off';
            localStorage.setItem('darkMode', val);
            document.cookie = "darkMode=" + val + "; path=/; max-age=" + (60*60*24*365);
        });
    }
});

/* --- 2. GLOBAL FAVORİ FONKSİYONU --- */
// Bu fonksiyon hem küçük kalplerde hem büyük butonlarda çalışır
function toggleGlobalFav(btn, oyunId) {
    // Giriş kontrolü
    <?php if(!isset($_SESSION['kullanici_id'])): ?>
        Swal.fire({
            icon: 'warning',
            title: 'Giriş Yapmalısın',
            text: 'Favorilere eklemek için lütfen giriş yapın.',
            confirmButtonText: 'Giriş Yap',
            showCancelButton: true,
            background: '#1e1e1e', color: '#fff'
        }).then((result) => {
            if (result.isConfirmed) { window.location.href = 'login.php'; }
        });
        return;
    <?php endif; ?>

    // Butonun içindeki ikonu bul (i etiketi)
    var icon = $(btn).find('i');

    $.ajax({
        url: 'ajax_favori.php',
        type: 'POST',
        data: { oyun_id: oyunId },
        dataType: 'json',
        success: function(response) {
            if (response.status === 'added') {
                // EKLENDİ: Kalbi doldur
                icon.removeClass('far').addClass('fas'); 
                
                // Detay sayfasındaki büyük butonsa rengini ve yazısını değiştir
                if($(btn).hasClass('btn-primary')) {
                    $(btn).removeClass('btn-primary').addClass('btn-danger');
                    $(btn).find('span').text('Favorilerden Çıkar');
                }
                
                // Bildirim
                const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 1500, timerProgressBar: false, background: '#28a745', color: '#fff' });
                Toast.fire({ icon: 'success', title: 'Favorilere eklendi ❤️' });

            } else if (response.status === 'removed') {
                // SİLİNDİ: Kalbi boşalt
                icon.removeClass('fas').addClass('far');
                
                // Detay sayfasındaki büyük butonsa eski haline getir
                if($(btn).hasClass('btn-danger')) {
                    $(btn).removeClass('btn-danger').addClass('btn-primary');
                    $(btn).find('span').text('İstek Listesine Ekle');
                }

                // Bildirim
                const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 1500, timerProgressBar: false, background: '#dc3545', color: '#fff' });
                Toast.fire({ icon: 'info', title: 'Listeden çıkarıldı' });
            } else {
                Swal.fire({ icon: 'error', title: 'Hata', text: response.message, background: '#1e1e1e', color: '#fff' });
            }
        },
        error: function() {
            Swal.fire({ icon: 'error', title: 'Bağlantı Hatası', text: 'Sunucuya ulaşılamadı.', background: '#1e1e1e', color: '#fff' });
        }
    });
}
</script>

<style>
    .hover-white:hover { color: #fff !important; text-decoration: underline !important; }
</style>
<div id="cookieBanner" class="fixed-bottom bg-dark text-white p-3 shadow-lg border-top border-secondary" style="display: none; z-index: 9999;">
    <div class="container">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center">
            <div class="mb-2 mb-md-0">
                <i class="fas fa-cookie-bite text-warning me-2" style="font-size: 1.5rem;"></i>
                <span>
                    Daha iyi bir deneyim sunmak için çerezleri (cookies) kullanıyoruz. 
                    Detaylı bilgi için <a href="gizlilik.php" class="text-info text-decoration-underline">Gizlilik Politikamızı</a> inceleyebilirsiniz.
                </span>
            </div>
            <button onclick="acceptCookies()" class="btn btn-warning btn-sm fw-bold px-4">
                Tamam, Kabul Et
            </button>
        </div>
    </div>
</div>

<script>
    // Sayfa Yüklendiğinde Kontrol Et
    document.addEventListener("DOMContentLoaded", function() {
        // Eğer kullanıcı daha önce kabul etmediyse banner'ı göster
        if (!localStorage.getItem("cookiesAccepted")) {
            setTimeout(function() {
                $("#cookieBanner").fadeIn(); // JQuery ile yumuşak geçiş
            }, 1000); // 1 saniye sonra çıksın
        }
    });

    // Kabul Et Butonuna Basınca
    function acceptCookies() {
        // Tarayıcı hafızasına (LocalStorage) kaydet
        localStorage.setItem("cookiesAccepted", "true");
        
        // Banner'ı gizle
        $("#cookieBanner").fadeOut();
        
        // Ufak bir teşekkür mesajı (Opsiyonel)
        const Toast = Swal.mixin({ toast: true, position: 'bottom-end', showConfirmButton: false, timer: 2000 });
        Toast.fire({ icon: 'success', title: 'Tercihiniz kaydedildi!' });
    }
</script>
</body>
</html>