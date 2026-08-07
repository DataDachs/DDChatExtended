@extends('layouts.app')

@section('title_full', __('Active Chats') . ' - ' . $mailbox->name)

@section('sidebar')
    @include('partials/sidebar_menu_toggle')
    @include('ddchatextended::admin/partials/sidebar')
@endsection

@section('content')
    <div class="section-heading">
        {{ __('Active Chat Conversations') }}
    </div>

    <!-- Active Chats Table -->
    <div class="panel panel-default margin-top">
        <div class="panel-heading">
            <h3 class="panel-title">{{ __('Ongoing Chats') }}</h3>
        </div>
        <div class="panel-body" id="ddce-active-chats-container" style="padding: 0;">
            @include('ddchatextended::admin/partials/active_chats_table')
        </div>
    </div>
@endsection

@section('javascript')
    @parent
    $(document).ready(function() {
        var currentCount = {{ $chats->count() }};
        $('#ddce-chat-badge').text(currentCount).toggle(currentCount > 0);

        var isFetching = false;
        // Background seamless AJAX poll (every 3 seconds) - NO PAGE RELOAD
        setInterval(function() {
            if (isFetching) return;
            isFetching = true;

            $.get(window.location.href, { ajax: 1 }, function(response) {
                isFetching = false;
                if (response && response.status === 'success') {
                    // Update table HTML seamlessly
                    $('#ddce-active-chats-container').html(response.html);

                    // Update badge count and unread count
                    var newCount = response.count || response.active_chats_count || 0;
                    var unreadCount = (typeof(response.unread_chats_count) !== "undefined") ? response.unread_chats_count : 0;
                    $('#ddce-chat-badge').text(newCount).attr('data-unread-count', unreadCount).toggle(newCount > 0);

                    // Handle continuous ringer
                    if (unreadCount > 0) {
                        if (typeof(window.startContinuousRinging) === 'function') {
                            window.startContinuousRinging();
                        }
                    } else {
                        if (typeof(window.stopContinuousRinging) === 'function') {
                            window.stopContinuousRinging();
                        }
                    }
                }
            }).fail(function() {
                isFetching = false;
            });
        }, 3000);
    });
@endsection
