<?php
require 'fonksiyonlar.php';
girisZorunlu(); // Giriş yapılmamışsa bu sayfa açılmaz

// ---------------- 1) VERİLERİ OKU ----------------
$kayitlar = jsonOku(KAYIT_DOSYASI);
$dosyaHatasi = ($kayitlar === null);
if ($dosyaHatasi) {
    $kayitlar = []; // Sadece ekranda göstermek için; dosyaya YAZILMAZ
}

// Sadece giriş yapan kullanıcının kayıtları gösterilir
$kullanici = $_SESSION['kullanici_adi'];
$benimKayitlarim = [];
foreach ($kayitlar as $k) {
    if ($k['kullanici'] === $kullanici) {
        $benimKayitlarim[] = $k;
    }
}
$kayitlar = $benimKayitlarim; // Bu sayfada sadece okunur, dosyaya yazılmaz

// Her kullanıcının kendi aylık limiti var
$ayarlar = jsonOku(AYAR_DOSYASI);
$aylikLimit = $ayarlar['aylik_limitler'][$kullanici] ?? 0;

// ---------------- 2) FİLTRELERİ AL (GET) ----------------
// ay   : "2026-12" gibi; boşsa bütün aylar
// tur  : hepsi / gelir / gider
// ara  : açıklamada aranacak kelime
$ay = $_GET['ay'] ?? '';
if ($ay !== '' && !ayGecerliMi($ay)) {
    $ay = '';
}
$filtre = $_GET['tur'] ?? 'hepsi';
if (!in_array($filtre, ['hepsi', 'gelir', 'gider'], true)) {
    $filtre = 'hepsi';
}
$ara = trim($_GET['ara'] ?? '');

// ---------------- 3) SEÇİLEN DÖNEMİN KAYITLARI ----------------
// Ay seçildiyse sadece o ayın kayıtları, seçilmediyse hepsi
$donemKayitlari = [];
foreach ($kayitlar as $k) {
    if ($ay === '' || substr($k['tarih'], 0, 7) === $ay) {
        $donemKayitlari[] = $k;
    }
}

// Özet kartları ve kategori grafiği için toplamlar
$toplamGelir = 0;
$toplamGider = 0;
$kategoriToplamlari = []; // ['Market' => 450.5, 'Ulaşım' => 200, ...]
foreach ($donemKayitlari as $k) {
    if ($k['tur'] === 'gelir') {
        $toplamGelir += $k['tutar'];
    } else {
        $toplamGider += $k['tutar'];
        $kategoriToplamlari[$k['kategori']] = ($kategoriToplamlari[$k['kategori']] ?? 0) + $k['tutar'];
    }
}
$bakiye = $toplamGelir - $toplamGider;
arsort($kategoriToplamlari); // En çok harcanan kategori en üstte

// ---------------- 4) AYLIK LİMİT ----------------
// Ay seçildiyse o ay, seçilmediyse içinde bulunduğumuz ay
$limitAyi = ($ay !== '') ? $ay : date('Y-m');
$limitAyiGider = 0;
foreach ($kayitlar as $k) {
    if ($k['tur'] === 'gider' && substr($k['tarih'], 0, 7) === $limitAyi) {
        $limitAyiGider += $k['tutar'];
    }
}
$limitYuzde = ($aylikLimit > 0) ? round($limitAyiGider / $aylikLimit * 100) : 0;

// ---------------- 5) TABLODA GÖSTERİLECEK KAYITLAR ----------------
$gosterilecek = [];
foreach ($donemKayitlari as $k) {
    $turUygun = ($filtre === 'hepsi' || $k['tur'] === $filtre);
    $aramaUygun = ($ara === '' || mb_stripos($k['baslik'], $ara) !== false);
    if ($turUygun && $aramaUygun) {
        $gosterilecek[] = $k;
    }
}
// Yeni tarihli kayıtlar üstte olsun
usort($gosterilecek, function ($a, $b) {
    return strcmp($b['tarih'], $a['tarih']);
});

// Filtre linklerinde diğer filtreleri korumak için
function filtreLinki($tur, $ay, $ara)
{
    return 'index.php?' . http_build_query(['tur' => $tur, 'ay' => $ay, 'ara' => $ara]);
}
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
        <div class="ust-sag">
            <button type="button" id="temaButonu" class="ikincil">🌙 Koyu Tema</button>
            <span class="kullanici">👤 <?= guvenli($_SESSION['kullanici_adi']) ?></span>
            <a href="cikis.php" class="buton ikincil">Çıkış</a>
        </div>
    </div>

    <?php mesajGoster(); ?>
    <?php if ($dosyaHatasi): ?>
        <div class="mesaj hata">Kayıt dosyası okunamadı veya bozuk. Veriler değiştirilmedi.</div>
    <?php endif; ?>

    <p class="donem">📅 Gösterilen dönem: <b><?= $ay === '' ? 'Tüm zamanlar' : ayAdi($ay) ?></b></p>

    <!-- Özet kartları -->
    <div class="ozet">
        <div class="kart gelir"><span>📈 Toplam Gelir</span><b><?= paraYaz($toplamGelir) ?></b></div>
        <div class="kart gider"><span>📉 Toplam Gider</span><b><?= paraYaz($toplamGider) ?></b></div>
        <div class="kart bakiye <?= $bakiye < 0 ? 'eksi' : '' ?>"><span>💼 Bakiye</span><b><?= paraYaz($bakiye) ?></b></div>
    </div>

    <div class="iki-sutun">
        <!-- Aylık limit -->
        <div class="panel">
            <h3>🎯 Aylık Bütçe Limiti – <?= ayAdi($limitAyi) ?></h3>
            <?php if ($aylikLimit > 0): ?>
                <p><?= paraYaz($limitAyiGider) ?> / <?= paraYaz($aylikLimit) ?> harcandı (%<?= $limitYuzde ?>)</p>
                <div class="cubuk-arka">
                    <div class="cubuk <?= $limitYuzde >= 100 ? 'kirmizi' : ($limitYuzde >= 80 ? 'turuncu' : 'yesil') ?>"
                         style="width: <?= min($limitYuzde, 100) ?>%"></div>
                </div>
                <?php if ($limitYuzde >= 100): ?>
                    <p class="uyari kirmizi-yazi">⚠️ Limit aşıldı! <?= paraYaz($limitAyiGider - $aylikLimit) ?> fazla harcandı.</p>
                <?php elseif ($limitYuzde >= 80): ?>
                    <p class="uyari turuncu-yazi">⚠️ Limitin %80'ine ulaşıldı, dikkatli olun.</p>
                <?php else: ?>
                    <p class="uyari yesil-yazi">✅ Kalan: <?= paraYaz($aylikLimit - $limitAyiGider) ?></p>
                <?php endif; ?>
            <?php else: ?>
                <p class="bos-kucuk">Henüz limit belirlenmedi.</p>
            <?php endif; ?>

            <form method="post" action="limit.php" class="satir-form">
                <input type="number" name="aylik_limit" step="0.01" min="0.01" required placeholder="Yeni limit (₺)">
                <button type="submit">Kaydet</button>
            </form>
        </div>

        <!-- Kategori grafiği -->
        <div class="panel">
            <h3>📊 Kategorilere Göre Giderler</h3>
            <?php if (count($kategoriToplamlari) === 0): ?>
                <p class="bos-kucuk">Bu dönemde gider yok.</p>
            <?php else: ?>
                <?php foreach ($kategoriToplamlari as $kategori => $tutar): ?>
                    <?php $yuzde = round($tutar / $toplamGider * 100); ?>
                    <div class="grafik-satir">
                        <span class="grafik-ad"><?= guvenli($kategori) ?></span>
                        <div class="cubuk-arka">
                            <div class="cubuk mavi" style="width: <?= $yuzde ?>%"></div>
                        </div>
                        <span class="grafik-deger"><?= paraYaz($tutar) ?> (%<?= $yuzde ?>)</span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Arama ve ay filtresi (GET ile gönderilir) -->
    <form method="get" action="index.php" class="filtre-form">
        <input type="hidden" name="tur" value="<?= guvenli($filtre) ?>">
        <input type="text" name="ara" placeholder="🔍 Açıklamada ara..." value="<?= guvenli($ara) ?>">
        <input type="month" name="ay" value="<?= guvenli($ay) ?>">
        <button type="submit">Filtrele</button>
        <a href="index.php" class="buton ikincil">Temizle</a>
    </form>

    <div class="arac-cubugu">
        <a href="ekle.php" class="buton">+ Yeni Kayıt Ekle</a>
        <div class="filtre">
            <a href="<?= guvenli(filtreLinki('hepsi', $ay, $ara)) ?>" class="<?= $filtre === 'hepsi' ? 'secili' : '' ?>">Hepsi</a>
            <a href="<?= guvenli(filtreLinki('gelir', $ay, $ara)) ?>" class="<?= $filtre === 'gelir' ? 'secili' : '' ?>">Gelirler</a>
            <a href="<?= guvenli(filtreLinki('gider', $ay, $ara)) ?>" class="<?= $filtre === 'gider' ? 'secili' : '' ?>">Giderler</a>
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
