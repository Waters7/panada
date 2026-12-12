<?php

/*
 * Router server PHP bawaan untuk uji coba lokal dengan OPcache aktif
 * (artisan serve tidak meneruskan opsi -d ke proses anaknya). Jalankan dari folder panada-app:
 *   php -d zend_extension=opcache -d opcache.enable_cli=1 -d opcache.revalidate_freq=0 -S 127.0.0.1:8000 -t public server-lokal.php
 */
chdir(__DIR__.'/public');

// Teruskan nilai kembali (false = sajikan berkas statis apa adanya).
return require __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
