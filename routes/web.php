<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {

    return view('welcome'); //DELETE FROM outlook_ad_tokens;
});
Route::get('/dashboard', function () {
   return session()->get('graph_token');
    return view('dashboard');
});
Route::get('/auth/login', '\App\Http\Controllers\TeamsController@redirectToProvider');
Route::get('/auth/get-access-token', '\App\Http\Controllers\TeamsController@getAccessToken');
Route::get('/send-message', '\App\Http\Controllers\TeamsController@sendMessage');
