<?php

use Illuminate\Support\Facades\Route;

/*
| This Laravel app is the REST API only. The login pages and portals are the
| React app in /web. Any browser visit to a non-API path on the API host is sent
| to the same path on the web app (e.g. :8000/admin/login → :5173/admin/login).
*/
Route::get('/{path?}', function (?string $path = null) {
    return redirect()->away(config('apollo.frontend_url').'/'.ltrim((string) $path, '/'));
})->where('path', '^(?!api(/|$)|up$).*');
