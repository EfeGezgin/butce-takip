# 💰 Bütçe Takip Sistemi

İzmir Ekonomi Üniversitesi – İnternet Programcılığı II dönem projesi.

Gelir ve giderlerin kaydedildiği, toplam gelir / gider / bakiyenin görüldüğü basit bir PHP web uygulaması.

## Çalışan özellikler

- **Kayıt ol / giriş / çıkış:** Yeni kullanıcı kayıt olabilir. Parola `password_hash` ile hashlenmiş olarak saklanır, girişte `password_verify` ile kontrol edilir. Giriş durumu PHP session ile tutulur.
- **Kullanıcıya özel veriler:** Her kullanıcı sadece kendi kayıtlarını ve kendi aylık limitini görür; başkasının kaydını düzenleyemez veya silemez.
- **CRUD:** Kayıt ekleme, listeleme, düzenleme ve silme.
- **Kalıcı veri:** Bütün kayıtlar JSON dosyasında saklanır, okuma ve yazmayı PHP yapar.
- **Özet:** Toplam gelir, toplam gider ve bakiye.
- **Filtreler:** Hepsi / gelirler / giderler, açıklamada arama ve ay seçimi.
- **Kategori grafiği:** Giderlerin kategorilere göre dağılımı (PHP ile hesaplanıp CSS çubuklarıyla gösterilir, kütüphane yok).
- **Aylık bütçe limiti:** Limit belirlenir; o ayın giderleri limitle karşılaştırılır, %80'de ve limit aşılınca uyarı verilir.
- **localStorage:** Açık / koyu tema tercihi.
- **Doğrulama:** Bütün alanlar PHP tarafında kontrol edilir; hatalar ve başarılı işlemler mesajla gösterilir.

## Kurulum ve çalıştırma (XAMPP)

1. Proje klasörünü (`butce-takip`) `C:\xampp\htdocs\` içine kopyalayın.
2. XAMPP Control Panel'den **Apache**'yi başlatın.
3. Tarayıcıda açın: **http://localhost/butce-takip/**
   (Apache farklı portta çalışıyorsa, ör. 8080: `http://localhost:8080/butce-takip/`)

**MAMP ile:** Klasörü `/Applications/MAMP/htdocs/` içine kopyalayın, sunucuları başlatın ve
`http://localhost:8888/butce-takip/` adresini açın.

Veritabanı kurulumu gerekmez.

## Deneme hesabı

Bu hesap yalnızca bu projeye aittir (isterseniz "Kayıt ol" sayfasından yeni hesap da açabilirsiniz):

| Kullanıcı adı | Parola |
|---|---|
| `demo` | `demo123` |

## Veri dosyaları

| Dosya | İçerik |
|---|---|
| `veri/kayitlar.json` | Gelir / gider kayıtları (sentetik örnek veriler) |
| `veri/kullanicilar.json` | Kullanıcı adı ve parola hashi |
| `veri/ayarlar.json` | Kullanıcıların aylık bütçe limitleri |
| `veri/.htaccess` | `veri` klasörüne tarayıcıdan doğrudan erişimi engeller |

Kayıt alanları: `id`, `baslik` (açıklama), `tur` (gelir/gider), `tutar`, `kategori`, `tarih`, `kullanici` (kaydın sahibi).
Her kaydın değişmeyen bir `id`'si vardır; yeni id = en büyük id + 1.

JSON dosyası okunamaz veya bozuk olursa uygulama hata mesajı gösterir ve dosyanın üzerine boş liste **yazmaz**.

## Dosyalar

| Dosya | Görevi |
|---|---|
| `fonksiyonlar.php` | Ortak fonksiyonlar: JSON okuma/yazma, oturum kontrolü, mesajlar, doğrulama |
| `kayit_ol.php` | Yeni kullanıcı kaydı |
| `giris.php` / `cikis.php` | Giriş ve çıkış |
| `index.php` | Kayıt listesi, özet kartları, limit, grafik ve filtreler |
| `ekle.php` | Yeni kayıt ekleme |
| `duzenle.php` | Kayıt güncelleme |
| `sil.php` | Kayıt silme (sadece POST) |
| `limit.php` | Aylık bütçe limitini kaydetme (sadece POST) |
| `kayit_formu.php` | Ekleme ve düzenlemede ortak kullanılan form |
| `tercih.js` | localStorage ile tema tercihi |
| `stil.css` | Tasarım |

## localStorage

`tema` anahtarında `acik` veya `koyu` değeri saklanır. Sayfa her açıldığında bu değer okunur ve tema uygulanır.
Parola veya giriş bilgisi localStorage'da saklanmaz.

## Bilinen eksikler

- Parola sıfırlama (şifremi unuttum) özelliği yoktur.
- `veri/.htaccess` koruması Apache (XAMPP/MAMP) ile çalışır.
