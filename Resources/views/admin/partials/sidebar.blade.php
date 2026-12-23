<div class="dropdown sidebar-title">
    @php
        $menu_mailboxes = auth()->user()->mailboxesCanView(true);
        $is_all = !empty($is_all_mailboxes) || ((string)($mailbox->id ?? '') === 'all');
        $current_route = Route::currentRouteName();
        $all_target_route = in_array($current_route, [
            'ddchatextended.dashboard',
            'ddchatextended.live_view',
            'ddchatextended.active_chats',
        ], true) ? $current_route : 'ddchatextended.dashboard';
        $mailbox_target_route = in_array($current_route, [
            'ddchatextended.dashboard',
            'ddchatextended.live_view',
            'ddchatextended.active_chats',
            'ddchatextended.settings',
            'ddchatextended.widget_code',
        ], true) ? $current_route : 'ddchatextended.dashboard';
    @endphp
    <span class="dropdown-toggle" data-toggle="dropdown" role="button" aria-expanded="false" aria-haspopup="true" v-pre>
        {{ $is_all ? __('All') : $mailbox->name }} @if (count($menu_mailboxes) > 1 || $is_all)<span class="caret"></span>@endif
    </span>
    @if (count($menu_mailboxes) > 1 || $is_all)
        <ul class="dropdown-menu dm-scrollable">
            <li @if ($is_all)class="active"@endif>
                <a href="{{ route($all_target_route, ['mailbox_id' => 'all']) }}">
                    <strong>{{ __('All') }}</strong>
                </a>
            </li>
            <li role="separator" class="divider"></li>
            @foreach ($menu_mailboxes as $mailbox_item)
                <li @if (!$is_all && $mailbox_item->id == $mailbox->id)class="active"@endif>
                    <a href="{{ route($mailbox_target_route, ['mailbox_id' => $mailbox_item->id]) }}">
                        {{ $mailbox_item->name }}
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    <span class="sidebar-title-email">{{ $is_all ? __('All Mailboxes') : $mailbox->email }}</span>
</div>

<style>
    .ddce-status-btn {
        font-weight: 600 !important;
        transition: all 0.2s ease-in-out;
    }
    .ddce-status-btn.btn-default {
        background-color: #ffffff !important;
        color: #444444 !important;
        border-color: #cccccc !important;
    }
    .ddce-status-btn.btn-success, .ddce-status-btn.btn-success.active {
        background-color: #2e7d32 !important;
        color: #ffffff !important;
        border-color: #1b5e20 !important;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.15);
    }
    .ddce-status-btn.btn-warning, .ddce-status-btn.btn-warning.active {
        background-color: #f57c00 !important;
        color: #ffffff !important;
        border-color: #e65100 !important;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.15);
    }
    .ddce-status-btn.btn-danger, .ddce-status-btn.btn-danger.active {
        background-color: #c62828 !important;
        color: #ffffff !important;
        border-color: #b71c1c !important;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.15);
    }
</style>

<div style="padding: 10px 15px; border-bottom: 1px solid #e5e5e5; background-color: #fcfcfc; text-align: center;">
    <div style="font-size: 11px; text-transform: uppercase; color: #777; margin-bottom: 5px; font-weight: 600;">{{ __('Operator Status') }}</div>
    <div class="btn-group btn-group-xs" id="ddce-sidebar-status-group" style="width: 100%;">
        <button type="button" class="btn btn-default ddce-status-btn @if (($operator_status ?? 'offline') === 'online') btn-success active @else btn-default @endif" data-status="online" style="width: 33.33%;">
            {{ __('Online') }}
        </button>
        <button type="button" class="btn btn-default ddce-status-btn @if (($operator_status ?? 'offline') === 'away') btn-warning active @else btn-default @endif" data-status="away" style="width: 33.33%;">
            {{ __('Away') }}
        </button>
        <button type="button" class="btn btn-default ddce-status-btn @if (($operator_status ?? 'offline') === 'offline') btn-danger active @else btn-default @endif" data-status="offline" style="width: 33.33%;">
            {{ __('Offline') }}
        </button>
    </div>
</div>

<div style="padding: 10px 15px; border-bottom: 1px solid #e5e5e5; background-color: #fcfcfc;">
    <div style="font-size: 11px; text-transform: uppercase; color: #777; margin-bottom: 5px; font-weight: 600; display: flex; justify-content: space-between; align-items: center;">
        <span><i class="glyphicon glyphicon-volume-up" id="ddce-op-vol-icon"></i> {{ __('Sound Volume') }}</span>
        <span id="ddce-op-vol-val" style="color: #31708f; font-weight: bold;">80%</span>
    </div>
    <div style="display: flex; align-items: center; gap: 8px;">
        <input type="range" id="ddce-op-vol-slider" min="0" max="100" value="80" style="flex-grow: 1; cursor: pointer;" />
        <button type="button" class="btn btn-default btn-xs" id="ddce-op-vol-test" title="{{ __('Test Sound') }}" style="padding: 1px 6px;">
            <i class="glyphicon glyphicon-play"></i>
        </button>
    </div>
    <div style="margin-top: 8px; font-size: 11px; color: #555;">
        <label style="font-weight: normal; cursor: pointer; display: flex; align-items: center; gap: 6px; margin: 0;">
            <input type="checkbox" id="ddce-op-continuous-ring" style="margin: 0; cursor: pointer;" />
            <span>{{ __('Continuous ringing for new chats') }}</span>
        </label>
    </div>
</div>

<ul class="sidebar-menu">
    <li class="{{ \Helper::menuSelectedHtml('ddchatextended.dashboard') }}">
        <a href="{{ route('ddchatextended.dashboard', ['mailbox_id' => $mailbox->id]) }}">
            <i class="glyphicon glyphicon-dashboard"></i> &nbsp;{{ __('Dashboard') }}
        </a>
    </li>
    <li class="{{ \Helper::menuSelectedHtml('ddchatextended.live_view') }}">
        <a href="{{ route('ddchatextended.live_view', ['mailbox_id' => $mailbox->id]) }}">
            <i class="glyphicon glyphicon-eye-open"></i> &nbsp;{{ __('Live View') }}
            <span class="badge pull-right" id="ddce-visitor-badge" style="background-color: #d9534f; @if ($visitors_count === 0) display: none; @endif">{{ $visitors_count }}</span>
        </a>
    </li>
    <li class="{{ \Helper::menuSelectedHtml('ddchatextended.active_chats') }}">
        <a href="{{ route('ddchatextended.active_chats', ['mailbox_id' => $mailbox->id]) }}">
            <i class="glyphicon glyphicon-comment"></i> &nbsp;{{ __('Active Chats') }}
            <span class="badge pull-right" id="ddce-chat-badge" data-unread-count="{{ $unread_chats_count ?? 0 }}" style="background-color: #337ab7; @if ($active_chats_count === 0) display: none; @endif">{{ $active_chats_count }}</span>
        </a>
    </li>

    @if (auth()->user()->isAdmin())
        @if ($is_all)
            <li class="{{ \Helper::menuSelectedHtml('ddchatextended.global_settings') }}">
                <a href="{{ route('ddchatextended.global_settings') }}">
                    <i class="glyphicon glyphicon-cog"></i> &nbsp;{{ __('Settings') }}
                </a>
            </li>
        @else
            <li class="{{ \Helper::menuSelectedHtml('ddchatextended.settings') }}">
                <a href="{{ route('ddchatextended.settings', ['mailbox_id' => $mailbox->id]) }}">
                    <i class="glyphicon glyphicon-cog"></i> &nbsp;{{ __('Settings') }}
                </a>
            </li>
            <li class="{{ \Helper::menuSelectedHtml('ddchatextended.widget_code') }}">
                <a href="{{ route('ddchatextended.widget_code', ['mailbox_id' => $mailbox->id]) }}">
                    <i class="glyphicon glyphicon-th-large"></i> &nbsp;{{ __('Widget Code') }}
                </a>
            </li>
        @endif
    @endif
</ul>
@if (!$is_all)
    <a href="{{ route('mailboxes.view', ['id' => $mailbox->id]) }}" class="btn btn-bordered btn-sidebar btn-rounded" data-toggle="tooltip" title="{{ __('Open Mailbox') }}">
        <i class="glyphicon glyphicon-arrow-right"></i>
    </a>
@endif
