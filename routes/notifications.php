<?php

use Illuminate\Support\Facades\Route;

/*
| Notification endpoints, shared by the customer pages and the admin panel.
| The including file sets the controller, the URL prefix and the name prefix.
*/

Route::get('/', 'index')->name('all');
Route::get('/unread', 'unread')->name('unread');
Route::get('/count', 'unreadCount')->name('unread-count');
Route::post('/mark-as-read/{id}', 'markAsRead')->name('mark-as-read');
Route::post('/mark-all-as-read', 'markAllAsRead')->name('mark-all-as-read');
Route::post('/mark-multiple-as-read', 'markMultipleAsRead')->name('mark-multiple-as-read');
Route::delete('/destroy/{id}', 'destroy')->name('destroy');
Route::delete('/destroy-all', 'destroyAll')->name('destroy-all');
