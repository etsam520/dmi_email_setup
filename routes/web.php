<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if(!session('graph_token')){
        return redirect('/auth/login');
    };
    return view('welcome'); //DELETE FROM outlook_ad_tokens;
});
Route::get('/dashboard', function () {
    return redirect('/');
//    return session()->get('graph_token');
//     return view('dashboard');
});
Route::get('/users','\App\Http\Controllers\TeamsController@getUsers');

Route::get('/auth/login', '\App\Http\Controllers\TeamsController@redirectToProvider');
Route::get('/auth/get-access-token', '\App\Http\Controllers\TeamsController@getAccessToken');
Route::get('/send-message-test', '\App\Http\Controllers\TeamsController@sendMessageTest');
Route::post('/sendMessage', '\App\Http\Controllers\TeamsController@sendMessage');


Route::get('/send-mail-test', '\App\Http\Controllers\DmiController@sendMailTest');

