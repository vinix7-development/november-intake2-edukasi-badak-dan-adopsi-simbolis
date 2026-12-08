<?php

use Illuminate\Support\Facades\Route;

/*
 * Frontend demo adalah berkas statis di public/web/, disajikan langsung
 * oleh Laravel. Satu origin dengan API, jadi fetch() di sana cukup memakai
 * URL relatif seperti "/api/v1/species" dan tidak berurusan dengan CORS.
 */
Route::get('/', fn () => redirect('/web/index.html'));
