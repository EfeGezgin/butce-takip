<?php
require 'fonksiyonlar.php';
girisZorunlu(); // Giriş yapılmamışsa bu sayfa açılmaz

$kayitlar = jsonOku(KAYIT_DOSYASI);
$dosyaHatasi = ($kayitlar === null);
if ($dosyaHatasi) {
    $kayitlar = []; // Sadece ekranda göstermek için; dosyaya YAZILMAZ
}

// Toplamlar (filtreden bağımsız, bütün kayıtlar)
$toplamGelir = 0;
$toplamGider = 0;
foreach ($kayitlar as $k) {
    if ($k['tur'] === 'gelir') {
        $toplamGelir += $k['tutar'];
    } else {
        $toplamGider += $k['tutar'];
    }
}
$bakiye = $toplamGelir - $toplamGider;

// Filtre: ?tur=gelir veya ?tur=gider
$filtre = $_GET['tur'] ?? 'hepsi';
if (!in_array($filtre, ['hepsi', 'gelir', 'gider'], true)) {
    $filtre = 'hepsi';
}
$gosterilecek = [];
foreach ($kayitlar as $k) {
    if ($filtre === 'hepsi' || $k['tur'] === $filtre) {
        $gosterilecek[] = $k;
    }
}

// Yeni tarihli kayıtlar üstte olsun
usort($gosterilecek, function ($a, $b) {
    return strcmp($b['tarih'], $a['tarih']);
});
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bütçe Takip</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>
<div class="kutu">
    <div class="ust">
        <h1>💰 Bütçe Takip Sistemi</h1>
        <div>
            <button type="button" id="temaButonu" class="ikincil">🌙 Koyu Tema</button>
            <span class="kullanici">👤 <?= guvenli($_SESSION['kullanici_adi']) ?></span>
            <a href="cikis.php" class="buton ikincil">Çıkış</a>
        </div>
    </div>

    <?php mesajGoster(); ?>
    <?php if ($dosyaHatasi): ?>
        <div class="mesaj hata">Kayıt dosyası okunamadı veya bozuk. Veriler değiştirilmedi.</div>
    <?php endif; ?>

    <div class="ozet">
        <div class="kart gelir">Toplam Gelir<br><b><?= paraYaz($toplamGelir) ?></b></div>
        <div class="kart gider">Toplam Gider<br><b><?= paraYaz($toplamGider) ?></b></div>
        <div class="kart">Bakiye<br><b><?= paraYaz($bakiye) ?></b></div>
    </div>

    <div class="arac-cubugu">
        <a href="ekle.php" class="buton">+ Yeni Kayıt Ekle</a>
        <div class="filtre">
            Göster:
            <a href="index.php?tur=hepsi" class="<?= $filtre === 'hepsi' ? 'secili' : '' ?>">Hepsi</a>
            <a href="index.php?tur=gelir" class="<?= $filtre === 'gelir' ? 'secili' : '' ?>">Gelirler</a>
            <a href="index.php?tur=gider" class="<?= $filtre === 'gider' ? 'secili' : '' ?>">Giderler</a>
        </div>
    </div>

    <?php if (count($kayitlar) === 0): ?>
        <p class="bos">Henüz kayıt eklenmedi.</p>
    <?php elseif (count($gosterilecek) === 0): ?>
        <p class="bos">Uygun kayıt bulunamadı.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Tarih</th>
                <th>Açıklama</th>
                <th>Kategori</th>
                <th>Tür</th>
                <th>Tutar</th>
                <th>İşlemler</th>
            </tr>
            <?php foreach ($gosterilecek as $k): ?>
                <tr>
                    <td><?= guvenli(date('d.m.Y', strtotime($k['tarih']))) ?></td>
                    <td><?= guvenli($k['baslik']) ?></td>
                    <td><?= guvenli($k['kategori']) ?></td>
                    <td><span class="etiket <?= $k['tur'] ?>"><?= $k['tur'] === 'gelir' ? 'Gelir' : 'Gider' ?></span></td>
                    <td class="<?= $k['tur'] ?>"><?= ($k['tur'] === 'gelir' ? '+' : '-') . paraYaz($k['tutar']) ?></td>
                    <td class="islemler">
                        <a href="duzenle.php?id=<?= (int)$k['id'] ?>" class="buton kucuk">Düzenle</a>
                        <form method="post" action="sil.php" onsubmit="return confirm('Bu kaydı silmek istediğinize emin misiniz?');">
                            <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">
                            <button type="submit" class="kucuk tehlike">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
<script src="tercih.js"></script>
</body>
</html>
