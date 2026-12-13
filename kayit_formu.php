<?php
if (!isset($KATEGORILER)) { exit; } // Doğrudan açılırsa hiçbir şey gösterme
// Ekleme ve düzenleme sayfalarının ortak formu.
// Bu dosyayı include eden sayfa $form (alan değerleri) ve $hatalar değişkenlerini hazırlar.
?>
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

<form method="post">
    <label>Açıklama
        <input type="text" name="baslik" maxlength="100" required value="<?= guvenli($form['baslik'] ?? '') ?>">
    </label>

    <label>Tür
        <select name="tur" required>
            <option value="gider" <?= ($form['tur'] ?? '') === 'gider' ? 'selected' : '' ?>>Gider</option>
            <option value="gelir" <?= ($form['tur'] ?? '') === 'gelir' ? 'selected' : '' ?>>Gelir</option>
        </select>
    </label>

    <label>Tutar (₺)
        <input type="number" name="tutar" step="0.01" min="0.01" required value="<?= guvenli($form['tutar'] ?? '') ?>">
    </label>

    <label>Kategori
        <select name="kategori" required>
            <option value="">-- Seçiniz --</option>
            <?php foreach ($KATEGORILER as $kat): ?>
                <option value="<?= guvenli($kat) ?>" <?= ($form['kategori'] ?? '') === $kat ? 'selected' : '' ?>><?= guvenli($kat) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>Tarih
        <input type="date" name="tarih" required value="<?= guvenli($form['tarih'] ?? date('Y-m-d')) ?>">
    </label>

    <button type="submit">Kaydet</button>
    <a href="index.php" class="buton ikincil">İptal</a>
</form>
