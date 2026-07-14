<?php
/* YARDIMCI FONKSİYONLAR
   Bu dosya, projenin her yerinde kullanılan küçük araçları barındırır.
*/

/**
 * Uzun metinleri belli bir karakterden sonra kesip "..." ekler.
 * Örn: kisalt($aciklama, 100);
 */
function kisalt($metin, $limit = 100) {
    // HTML etiketlerini temizle (sadece düz yazı kalsın)
    $temiz_metin = strip_tags($metin);
    
    if (mb_strlen($temiz_metin) > $limit) {
        return mb_substr($temiz_metin, 0, $limit) . '...';
    }
    return $temiz_metin;
}

function tarih_formatla($tarih) {
    return date("d.m.Y", strtotime($tarih));
}

function guvenli($veri) {
    return htmlspecialchars($veri, ENT_QUOTES, 'UTF-8');
}
?>