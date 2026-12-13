<?php
require 'fonksiyonlar.php';

// Zaten giriş yapılmışsa listeye gönder
if (girisYapildiMi()) {
    header('Location: index.php');
    exit;
}

$hatalar = [];
$kullaniciAdi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullaniciAdi = trim($_POST['kullanici_adi'] ?? '');
    $parola = $_POST['parola'] ?? '';
    $parolaTekrar = $_POST['parola_tekrar'] ?? '';

    // ---- PHP tarafında kontroller ----
    if ($kullaniciAdi === '') {
        $hatalar[] = 'Kullanıcı adı boş bırakılamaz.';
    } elseif (strlen($kullaniciAdi) < 3 || strlen($kullaniciAdi) > 20) {
        $hatalar[] = 'Kullanıcı adı 3 ile 20 karakter arasında olmalıdır.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $kullaniciAdi)) {
        $hatalar[] = 'Kullanıcı adında sadece İngilizce harf, rakam ve _ kullanılabilir.';
    }

    if (strlen($parola) < 6) {
        $hatalar[] = 'Parola en az 6 karakter olmalıdır.';
    } elseif ($parola !== $parolaTekrar) {
        $hatalar[] = 'Parolalar birbiriyle aynı değil.';
    }

    if (empty($hatalar)) {
        $kullanicilar = jsonOku(KULLANICI_DOSYASI);
        if ($kullanicilar === null) {
            $hatalar[] = 'Kullanıcı dosyası okunamadı. Kayıt yapılmadı.';
        } else {
            // Aynı kullanıcı adı daha önce alınmış mı? (büyük/küçük harf fark etmez)
            foreach ($kullanicilar as $k) {
                if (strtolower($k['kullanici_adi']) === strtolower($kullaniciAdi)) {
                    $hatalar[] = 'Bu kullanıcı adı zaten alınmış.';
                    break;
                }
            }
        }

        if (empty($hatalar)) {
            // Parola düz metin olarak DEĞİL, password_hash ile hashlenerek saklanır
            $kullanicilar[] = [
                'id'            => yeniId($kullanicilar),
                'kullanici_adi' => $kullaniciAdi,
                'parola_hash'   => password_hash($parola, PASSWORD_DEFAULT),
            ];

            if (jsonYaz(KULLANICI_DOSYASI, $kullanicilar)) {
                mesajEkle('basari', 'Kayıt başarılı! Şimdi giriş yapabilirsiniz.');
                header('Location: giris.php');
                exit;
            }
            $hatalar[] = 'Kullanıcı dosyaya yazılamadı.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol - Bütçe Takip</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
<div class="kutu dar">
    <h1>💰 Bütçe Takip Sistemi</h1>
    <h2>Kayıt Ol</h2>

    <?php if (!empty($hatalar)): ?>
        <div class="mesaj hata">
            Lütfen aşağıdaki bilgileri düzeltin:
            <ul>
                <?php foreach ($hatalar as $h): ?>
                    <li><?= guvenli($h) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="kayit_ol.php">
        <label>Kullanıcı adı
            <input type="text" name="kullanici_adi" minlength="3" maxlength="20" required value="<?= guvenli($kullaniciAdi) ?>">
        </label>
        <label>Parola (en az 6 karakter)
            <input type="password" name="parola" minlength="6" required>
        </label>
        <label>Parola tekrar
            <input type="password" name="parola_tekrar" minlength="6" required>
        </label>
        <button type="submit">Kayıt Ol</button>
    </form>
    <p class="not">Zaten hesabın var mı? <a href="giris.php">Giriş yap</a></p>
</div>
<script src="tercih.js"></script>
</body>
</html>
