<?php
require 'fonksiyonlar.php';
girisZorunlu(); // Giriş yoksa kayıt silinemez

// Silme sadece POST ile yapılır (linke tıklayarak yanlışlıkla silinmesin)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = $_POST['id'] ?? '';
$kayitlar = jsonOku(KAYIT_DOSYASI);

if ($kayitlar === null) {
    mesajEkle('hata', 'Kayıt dosyası okunamadı veya bozuk. Hiçbir kayıt silinmedi.');
    header('Location: index.php');
    exit;
}

$sira = kayitSirasiBul($kayitlar, $id);
if ($sira === -1) {
    mesajEkle('hata', 'Silinmek istenen kayıt bulunamadı. Hiçbir değişiklik yapılmadı.');
    header('Location: index.php');
    exit;
}

$silinen = $kayitlar[$sira];
array_splice($kayitlar, $sira, 1); // Sadece bu kaydı diziden çıkar, diğerleri kalır

if (jsonYaz(KAYIT_DOSYASI, $kayitlar)) {
    mesajEkle('basari', '"' . $silinen['baslik'] . '" kaydı silindi.');
} else {
    mesajEkle('hata', 'Kayıt silinemedi, dosyaya yazılamadı.');
}
header('Location: index.php');
exit;
