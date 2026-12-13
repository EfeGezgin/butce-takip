// localStorage ile tema tercihi (açık / koyu) saklanır.
// Sayfa her açıldığında kayıtlı tema okunup uygulanır.

function temayiUygula(tema) {
    if (tema === 'koyu') {
        document.body.classList.add('koyu');
    } else {
        document.body.classList.remove('koyu');
    }

    var buton = document.getElementById('temaButonu');
    if (buton) {
        buton.textContent = tema === 'koyu' ? '☀️ Açık Tema' : '🌙 Koyu Tema';
    }
}

// 1) Sayfa açılınca localStorage'dan oku ve uygula
var kayitliTema = localStorage.getItem('tema') || 'acik';
temayiUygula(kayitliTema);

// 2) Butona basılınca temayı değiştir ve localStorage'a yaz
var temaButonu = document.getElementById('temaButonu');
if (temaButonu) {
    temaButonu.addEventListener('click', function () {
        var yeniTema = localStorage.getItem('tema') === 'koyu' ? 'acik' : 'koyu';
        localStorage.setItem('tema', yeniTema);
        temayiUygula(yeniTema);
    });
}
