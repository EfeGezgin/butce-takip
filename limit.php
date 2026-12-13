<?php
require 'fonksiyonlar.php';
girisZorunlu(); // Giriş yoksa limit değiştirilemez

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// PHP tarafında kontrol: limit boş olamaz, sayı olmalı, 0'dan büyük olmalı
$limit = trim($_POST['aylik_limit'] ?? '');
if ($limit === '') {
    mesajEkle('hata', 'Aylık limit boş bırakılamaz.');
} elseif (!is_numeric($limit)) {
    mesajEkle('hata', 'Aylık limit bir sayı olmalıdır.');
} elseif ((float)$limit <= 0) {
    mesajEkle('hata', 'Aylık limit 0\'dan büyük olmalıdır.');
} else {
    $ayarlar = jsonOku(AYAR_DOSYASI);
    if ($ayarlar === null) {
        mesajEkle('hata', 'Ayar dosyası okunamadı veya bozuk. Limit kaydedilmedi.');
    } else {
        // Limit, giriş yapan kullanıcının adıyla saklanır
        $kullanici = $_SESSION['kullanici_adi'];
        $ayarlar['aylik_limitler'][$kullanici] = round((float)$limit, 2);
        if (jsonYaz(AYAR_DOSYASI, $ayarlar)) {
            mesajEkle('basari', 'Aylık bütçe limiti ' . paraYaz($ayarlar['aylik_limitler'][$kullanici]) . ' olarak kaydedildi.');
        } else {
            mesajEkle('hata', 'Limit dosyaya yazılamadı.');
        }
    }
}

header('Location: index.php');
exit;
