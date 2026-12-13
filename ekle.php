<?php
require 'fonksiyonlar.php';
girisZorunlu(); // Giriş yoksa kayıt eklenemez

$form = [];
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = $_POST;
    $hatalar = kayitKontrol($form); // PHP tarafında kontrol

    if (empty($hatalar)) {
        $kayitlar = jsonOku(KAYIT_DOSYASI);
        if ($kayitlar === null) {
            $hatalar[] = 'Kayıt dosyası okunamadı veya bozuk. Kayıt eklenmedi.';
        } else {
            $yeniKayit = formdanKayit($form, yeniId($kayitlar));
            $kayitlar[] = $yeniKayit;

            if (jsonYaz(KAYIT_DOSYASI, $kayitlar)) {
                mesajEkle('basari', '"' . $yeniKayit['baslik'] . '" kaydı başarıyla eklendi.');
                header('Location: index.php');
                exit;
            }
            $hatalar[] = 'Kayıt dosyaya yazılamadı.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yeni Kayıt - Bütçe Takip</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
<div class="kutu dar">
    <h1>Yeni Kayıt Ekle</h1>
    <?php include 'kayit_formu.php'; ?>
</div>
<script src="tercih.js"></script>
</body>
</html>
