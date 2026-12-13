<?php
require 'fonksiyonlar.php';
girisZorunlu(); // Giriş yoksa kayıt düzenlenemez

$id = $_GET['id'] ?? '';
$kayitlar = jsonOku(KAYIT_DOSYASI);

if ($kayitlar === null) {
    mesajEkle('hata', 'Kayıt dosyası okunamadı veya bozuk. Değişiklik yapılmadı.');
    header('Location: index.php');
    exit;
}

// Kaydı id ile bul (listedeki sırası ile değil)
$sira = kayitSirasiBul($kayitlar, $id);
if ($sira === -1) {
    mesajEkle('hata', 'Düzenlenmek istenen kayıt bulunamadı. Hiçbir değişiklik yapılmadı.');
    header('Location: index.php');
    exit;
}

$form = $kayitlar[$sira]; // Form ilk açıldığında mevcut değerlerle dolu gelsin
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = $_POST;
    $hatalar = kayitKontrol($form);

    if (empty($hatalar)) {
        // Aynı id korunarak kaydın üzerine yazılır, yeni kayıt (kopya) oluşmaz
        $kayitlar[$sira] = formdanKayit($form, $kayitlar[$sira]['id']);

        if (jsonYaz(KAYIT_DOSYASI, $kayitlar)) {
            mesajEkle('basari', '"' . $kayitlar[$sira]['baslik'] . '" kaydı güncellendi.');
            header('Location: index.php');
            exit;
        }
        $hatalar[] = 'Değişiklik dosyaya yazılamadı.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kaydı Düzenle - Bütçe Takip</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
<div class="kutu dar">
    <h1>Kaydı Düzenle</h1>
    <?php include 'kayit_formu.php'; ?>
</div>
<script src="tercih.js"></script>
</body>
</html>
