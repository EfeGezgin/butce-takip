<?php
require 'fonksiyonlar.php';

// Oturumdaki bütün bilgileri sil ve oturumu kapat
$_SESSION = [];
session_destroy();

// Mesajı gösterebilmek için yeni bir oturum başlat
session_start();
mesajEkle('basari', 'Çıkış yaptınız.');
header('Location: giris.php');
exit;
