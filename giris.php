<?php
require 'fonksiyonlar.php';

// Zaten giriş yapılmışsa listeye gönder
if (girisYapildiMi()) {
    header('Location: index.php');
    exit;
}

$hata = '';
$kullaniciAdi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullaniciAdi = trim($_POST['kullanici_adi'] ?? '');
    $parola = $_POST['parola'] ?? '';

    if ($kullaniciAdi === '' || $parola === '') {
        $hata = 'Kullanıcı adı ve parola boş bırakılamaz.';
    } else {
        $kullanicilar = jsonOku(KULLANICI_DOSYASI);
        if ($kullanicilar === null) {
            $hata = 'Kullanıcı dosyası okunamadı.';
        } else {
            $bulunan = null;
            foreach ($kullanicilar as $k) {
                if ($k['kullanici_adi'] === $kullaniciAdi) {
                    $bulunan = $k;
                    break;
                }
            }
            // password_verify: girilen parolayı kayıtlı hash ile karşılaştırır
            if ($bulunan !== null && password_verify($parola, $bulunan['parola_hash'])) {
                session_regenerate_id(true);
                $_SESSION['kullanici_adi'] = $bulunan['kullanici_adi'];
                mesajEkle('basari', 'Hoş geldiniz, ' . $bulunan['kullanici_adi'] . '!');
                header('Location: index.php');
                exit;
            } else {
                $hata = 'Kullanıcı adı veya parola hatalı.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş - Bütçe Takip</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
<div class="kutu dar">
    <h1>💰 Bütçe Takip Sistemi</h1>
    <h2>Giriş Yap</h2>

    <?php mesajGoster(); ?>
    <?php if ($hata !== ''): ?>
        <div class="mesaj hata"><?= guvenli($hata) ?></div>
    <?php endif; ?>

    <form method="post" action="giris.php">
        <label>Kullanıcı adı
            <input type="text" name="kullanici_adi" value="<?= guvenli($kullaniciAdi) ?>" required>
        </label>
        <label>Parola
            <input type="password" name="parola" required>
        </label>
        <button type="submit">Giriş Yap</button>
    </form>
    <p class="not">Hesabın yok mu? <a href="kayit_ol.php">Kayıt ol</a></p>
    <p class="not">Deneme hesabı: <b>demo</b> / <b>demo123</b></p>
</div>
<script src="tercih.js"></script>
</body>
</html>
