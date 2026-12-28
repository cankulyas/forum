<?php
declare(strict_types=1);

// Each entry: key => [Turkish, English]
const WORDS = [
    'home' => ['Ana sayfa', 'Home'], 'login' => ['Giriş yap', 'Log in'], 'register' => ['Kayıt ol', 'Sign up'],
    'logout' => ['Çıkış', 'Log out'], 'profile' => ['Profil', 'Profile'], 'admin' => ['Yönetim', 'Admin'],
    'name' => ['Kullanıcı adı', 'Username'], 'password' => ['Şifre', 'Password'], 'old_password' => ['Mevcut şifre', 'Current password'],
    'new_password' => ['Yeni şifre', 'New password'], 'bio' => ['Hakkımda', 'About me'], 'save' => ['Kaydet', 'Save'],
    'search' => ['Ara', 'Search'], 'topics' => ['konu', 'topics'], 'new_topic' => ['Yeni konu', 'New topic'],
    'title' => ['Başlık', 'Title'], 'message' => ['Mesaj', 'Message'], 'send' => ['Gönder', 'Send'], 'reply' => ['Yanıtla', 'Reply'],
    'edit' => ['Düzenle', 'Edit'], 'edited' => ['düzenlendi', 'edited'], 'delete' => ['Sil', 'Delete'], 'report' => ['Şikayet et', 'Report'],
    'lock' => ['Kilitle / aç', 'Lock / unlock'], 'pin' => ['Sabitle / kaldır', 'Pin / unpin'], 'ban' => ['Yasakla / kaldır', 'Ban / unban'],
    'dismiss' => ['Şikayeti kapat', 'Dismiss report'], 'reports' => ['Şikayetler', 'Reports'], 'new_category' => ['Yeni kategori', 'New category'],
    'locked' => ['Bu konu kilitli.', 'This topic is locked.'], 'empty' => ['Burada henüz bir şey yok.', 'Nothing here yet.'],
    'prev' => ['Önceki', 'Previous'], 'next' => ['Sonraki', 'Next'], 'member_since' => ['Üyelik tarihi', 'Member since'],
    'slow' => ['Çok hızlısın, biraz bekle.', 'Too fast, please wait a moment.'],
    'length' => ['Metin çok kısa ya da çok uzun.', 'Text is too short or too long.'],
    'name_rule' => ['Kullanıcı adı 3-20 karakter olmalı: harf (Türkçe karakter yok), rakam, alt çizgi.', 'Username: 3-20 characters, letters (no accents), digits, underscore.'],
    'password_rule' => ['Şifre en az 10 karakter, en fazla 72 bayt olmalı.', 'Password needs at least 10 characters and at most 72 bytes.'],
    'taken' => ['Bu ad alınmış.', 'That name is taken.'], 'bad_login' => ['Bilgiler hatalı.', 'Wrong credentials.'],
    'forbidden' => ['Bunun için yetkin yok.', 'You are not allowed to do that.'], 'missing' => ['Bulunamadı.', 'Not found.'],
    'has_replies' => ['Başkalarının yanıtladığı konuyu silemezsin.', 'You cannot delete a topic others have replied to.'],
    'csrf' => ['Oturum süresi doldu, sayfayı yenile.', 'Session expired, reload the page.'],
    'server' => ['Bir şeyler ters gitti.', 'Something went wrong.'],
];

function word(string $key, string $lang): string
{
    return WORDS[$key][$lang === 'en' ? 1 : 0] ?? $key;
}
