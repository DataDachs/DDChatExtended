<?php

Route::group(['middleware' => 'web', 'prefix' => \Helper::getSubdirectory(), 'namespace' => 'Modules\DDChatExtended\Http\Controllers'], function()
{
    // Redirect top level to first available mailbox
    Route::get('/ddchat', ['uses' => 'DDChatExtendedController@dashboardRedirect', 'middleware' => ['auth']])->name('ddchatextended.dashboard.redirect');

    // Mailbox-specific Admin Dashboard & Live View
    Route::get('/ddchat/{mailbox_id}/dashboard', ['uses' => 'DDChatExtendedController@dashboard', 'middleware' => ['auth']])->name('ddchatextended.dashboard');
    Route::get('/ddchat/{mailbox_id}/live-view', ['uses' => 'DDChatExtendedController@liveView', 'middleware' => ['auth']])->name('ddchatextended.live_view');
    Route::post('/ddchat/{mailbox_id}/live-view/ajax', ['uses' => 'DDChatExtendedController@liveViewAjax', 'laroute' => true, 'middleware' => ['auth']])->name('ddchatextended.live_view.ajax');
    Route::get('/ddchat/{mailbox_id}/active-chats', ['uses' => 'DDChatExtendedController@activeChats', 'middleware' => ['auth']])->name('ddchatextended.active_chats');
    Route::get('/ddchat/{mailbox_id}/settings', ['uses' => 'DDChatExtendedController@settings', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']])->name('ddchatextended.settings');
    Route::post('/ddchat/{mailbox_id}/settings/save', ['uses' => 'DDChatExtendedController@settingsSave', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']])->name('ddchatextended.settings.save');
    Route::get('/ddchat/{mailbox_id}/widget-code', ['uses' => 'DDChatExtendedController@widgetCode', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']])->name('ddchatextended.widget_code');
    
    // Status heartbeats
    Route::post('/ddchat/operator-status', ['uses' => 'DDChatExtendedController@operatorStatus', 'laroute' => true, 'middleware' => ['auth']])->name('ddchatextended.operator_status');
    Route::post('/ddchat/{mailbox_id}/sidebar/ajax', ['uses' => 'DDChatExtendedController@getSidebarHtml', 'laroute' => true, 'middleware' => ['auth']])->name('ddchatextended.sidebar.ajax');

    // Global Live View
    Route::get('/ddchat/global-live-view', ['uses' => 'DDChatExtendedController@globalLiveView', 'middleware' => ['auth']])->name('ddchatextended.global_live_view');
    Route::post('/ddchat/global-live-view/ajax', ['uses' => 'DDChatExtendedController@globalLiveViewAjax', 'laroute' => true, 'middleware' => ['auth']])->name('ddchatextended.global_live_view.ajax');

    // Global Settings
    Route::get('/ddchat/global-settings', ['uses' => 'DDChatExtendedController@globalSettings', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']])->name('ddchatextended.global_settings');
    Route::post('/ddchat/global-settings/save', ['uses' => 'DDChatExtendedController@globalSettingsSave', 'middleware' => ['auth', 'roles'], 'roles' => ['admin']])->name('ddchatextended.global_settings.save');

    // Standalone conversation console routes
    Route::get('/ddchat/{mailbox_id}/conversation/{id}', ['uses' => 'DDChatExtendedController@viewConversation', 'middleware' => ['auth']])->name('ddchatextended.conversation.view');
    Route::post('/ddchat/{mailbox_id}/conversation/{id}/reply', ['uses' => 'DDChatExtendedController@reply', 'middleware' => ['auth']])->name('ddchatextended.conversation.reply');
    Route::post('/ddchat/{mailbox_id}/conversation/{id}/close', ['uses' => 'DDChatExtendedController@close', 'middleware' => ['auth']])->name('ddchatextended.conversation.close');
    Route::post('/ddchat/{mailbox_id}/conversation/{id}/delete', ['uses' => 'DDChatExtendedController@delete', 'middleware' => ['auth']])->name('ddchatextended.conversation.delete');
    Route::post('/ddchat/{mailbox_id}/conversation/{id}/assign', ['uses' => 'DDChatExtendedController@assign', 'middleware' => ['auth']])->name('ddchatextended.conversation.assign');
});

// Frontend Widget Routes
Route::group(['middleware' => [\App\Http\Middleware\EncryptCookies::class, \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class, \Illuminate\Routing\Middleware\SubstituteBindings::class, \App\Http\Middleware\HttpsRedirect::class, \App\Http\Middleware\Localize::class], 'prefix' => \Helper::getSubdirectory(), 'namespace' => 'Modules\DDChatExtended\Http\Controllers'], function()
{
    Route::get('/ddchat/widget/form/{mailbox_id}', 'DDChatExtendedFrontendController@widgetForm')->name('ddchatextended.widget_form');
    Route::post('/ddchat/ajax', ['uses' => 'DDChatExtendedFrontendController@ajax', 'laroute' => true])->name('ddchatextended.ajax');
});
