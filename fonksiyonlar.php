<?php
// Bütün sayfaların ortak kullandığı fonksiyonlar burada.
session_start();

define('KAYIT_DOSYASI', __DIR__ . '/veri/kayitlar.json');
define('KULLANICI_DOSYASI', __DIR__ . '/veri/kullanicilar.json');
define('AYAR_DOSYASI', __DIR__ . '/veri/ayarlar.json'); // Aylık bütçe limiti burada

// Formda gösterilen ve PHP'de kontrol edilen sabit kategori listesi
$KATEGORILER = ['Maaş', 'Burs', 'Market', 'Kira', 'Fatura', 'Ulaşım', 'Eğlence', 'Diğer'];

// ---------------- JSON OKUMA / YAZMA ----------------

// JSON dosyasını okur. Sorun varsa null döner (boş liste DEĞİL),
// böylece bozuk dosya yanlışlıkla boş listeyle ezilmez.
function jsonOku($dosya)
{
    if (!file_exists($dosya)) {
        return []; // Dosya hiç yoksa henüz kayıt yok demektir
    }
    $icerik = file_get_contents($dosya);
    if ($icerik === false) {
        return null; // Dosya okunamadı
    }
    if (trim($icerik) === '') {
        return [];
    }
    $veri = json_decode($icerik, true);
    if (!is_array($veri)) {
        return null; // JSON bozuk
    }
    return $veri;
}

// Diziyi JSON olarak dosyaya yazar. Başarılıysa true döner.
function jsonYaz($dosya, $veri)
{
    $json = json_encode($veri, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return file_put_contents($dosya, $json, LOCK_EX) !== false;
}

// ---------------- OTURUM ----------------

function girisYapildiMi()
{
    return isset($_SESSION['kullanici_adi']);
}

// Korunan her sayfanın en başında çağrılır. Giriş yoksa giriş sayfasına yollar.
function girisZorunlu()
{
    if (!girisYapildiMi()) {
        mesajEkle('hata', 'Bu sayfayı görmek için giriş yapmalısınız.');
        header('Location: giris.php');
        exit;
    }
}

// ---------------- MESAJLAR ----------------

// Bir sonraki sayfada gösterilecek mesajı oturuma koyar.
function mesajEkle($tip, $metin)
{
    $_SESSION['mesaj'] = ['tip' => $tip, 'metin' => $metin];
}

// Mesaj varsa ekrana basar ve siler (bir kez gösterilir).
function mesajGoster()
{
    if (isset($_SESSION['mesaj'])) {
        $m = $_SESSION['mesaj'];
        echo '<div class="mesaj ' . $m['tip'] . '">' . guvenli($m['metin']) . '</div>';
        unset($_SESSION['mesaj']);
    }
}

// Kullanıcıdan gelen yazıyı HTML'e basarken güvenli hale getirir.
function guvenli($metin)
{
    return htmlspecialchars((string)$metin, ENT_QUOTES, 'UTF-8');
}

// ---------------- KAYIT İŞLEMLERİ ----------------

// id'ye göre kaydın dizideki sırasını bulur. Yoksa -1 döner.
// Kayıt başka bir kullanıcıya aitse de -1 döner; böylece kimse
// başkasının kaydını düzenleyemez veya silemez.
function kayitSirasiBul($kayitlar, $id)
{
    foreach ($kayitlar as $sira => $kayit) {
        if ($kayit['id'] == $id && $kayit['kullanici'] === $_SESSION['kullanici_adi']) {
            return $sira;
        }
    }
    return -1;
}

// Yeni kayıt (veya kullanıcı) için benzersiz id üretir: en büyük id + 1.
// Silinen kaydın id'si tekrar kullanılmaz çünkü sıra numarası değil, en büyük id baz alınır.
function yeniId($kayitlar)
{
    $enBuyuk = 0;
    foreach ($kayitlar as $kayit) {
        if ($kayit['id'] > $enBuyuk) {
            $enBuyuk = $kayit['id'];
        }
    }
    return $enBuyuk + 1;
}

// Formdan gelen veriyi PHP tarafında kontrol eder.
// Hata mesajlarının listesini döner. Liste boşsa veri geçerlidir.
function kayitKontrol($form)
{
    global $KATEGORILER;
    $hatalar = [];

    $baslik = trim($form['baslik'] ?? '');
    if ($baslik === '') {
        $hatalar[] = 'Açıklama boş bırakılamaz.';
    } elseif (mb_strlen($baslik) > 100) {
        $hatalar[] = 'Açıklama en fazla 100 karakter olabilir.';
    }

    $tur = $form['tur'] ?? '';
    if ($tur !== 'gelir' && $tur !== 'gider') {
        $hatalar[] = 'Tür "Gelir" veya "Gider" olmalıdır.';
    }

    $tutar = trim($form['tutar'] ?? '');
    if ($tutar === '') {
        $hatalar[] = 'Tutar boş bırakılamaz.';
    } elseif (!is_numeric($tutar)) {
        $hatalar[] = 'Tutar bir sayı olmalıdır (örnek: 150 veya 99.90).';
    } elseif ((float)$tutar <= 0) {
        $hatalar[] = 'Tutar 0\'dan büyük olmalıdır, negatif olamaz.';
    } elseif ((float)$tutar > 10000000) {
        $hatalar[] = 'Tutar çok büyük (en fazla 10.000.000).';
    }

    $kategori = $form['kategori'] ?? '';
    if (!in_array($kategori, $KATEGORILER, true)) {
        $hatalar[] = 'Lütfen listeden geçerli bir kategori seçin.';
    }

    $tarih = $form['tarih'] ?? '';
    $parca = explode('-', $tarih);
    if (count($parca) !== 3 || !checkdate((int)$parca[1], (int)$parca[2], (int)$parca[0])) {
        $hatalar[] = 'Geçerli bir tarih girin (gün/ay/yıl).';
    }

    return $hatalar;
}

// Formdaki veriden kaydedilecek kaydı oluşturur.
function formdanKayit($form, $id)
{
    return [
        'id'       => (int)$id,
        'baslik'   => trim($form['baslik']),
        'tur'      => $form['tur'],
        'tutar'    => round((float)$form['tutar'], 2),
        'kategori' => $form['kategori'],
        'tarih'    => $form['tarih'],
        'kullanici' => $_SESSION['kullanici_adi'], // Kaydın sahibi
    ];
}

// "2026-12" gibi bir ay değerinin geçerli olup olmadığını kontrol eder.
function ayGecerliMi($ay)
{
    $parca = explode('-', $ay);
    return count($parca) === 2 && checkdate((int)$parca[1], 1, (int)$parca[0]);
}

// "2026-12" -> "Aralık 2026"
function ayAdi($ay)
{
    $aylar = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran',
              'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $parca = explode('-', $ay);
    return $aylar[(int)$parca[1] - 1] . ' ' . $parca[0];
}

// Para biçimi: 1.234,50 ₺
function paraYaz($tutar)
{
    return number_format($tutar, 2, ',', '.') . ' ₺';
}
