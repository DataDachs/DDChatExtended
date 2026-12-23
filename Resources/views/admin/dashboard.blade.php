@extends('layouts.app')

@section('title_full', __('Chat Dashboard') . ' - ' . $mailbox->name)

@section('sidebar')
    @include('partials/sidebar_menu_toggle')
    @include('ddchatextended::admin/partials/sidebar')
@endsection

@section('content')
    <div class="section-heading">
        {{ __('DDChatExtended Dashboard') }}
    </div>

    <!-- Status Selector & Summary Cards -->
    <div class="row">
        <!-- Operator Presence Status -->
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ __('Your Operator Status') }}</h3>
                </div>
                <div class="panel-body text-center">
                    <div class="btn-group btn-group-toggle" data-toggle="buttons" style="margin-bottom: 10px;">
                        <label class="btn btn-success btn-lg @if ($operator_status === 'online') active @endif" id="status-online-btn" data-status="online">
                            <input type="radio" name="operator_status" value="online" @if ($operator_status === 'online') checked @endif> {{ __('Online') }}
                        </label>
                        <label class="btn btn-warning btn-lg @if ($operator_status === 'away') active @endif" id="status-away-btn" data-status="away">
                            <input type="radio" name="operator_status" value="away" @if ($operator_status === 'away') checked @endif> {{ __('Away') }}
                        </label>
                        <label class="btn btn-danger btn-lg @if ($operator_status === 'offline') active @endif" id="status-offline-btn" data-status="offline">
                            <input type="radio" name="operator_status" value="offline" @if ($operator_status === 'offline') checked @endif> {{ __('Offline') }}
                        </label>
                    </div>
                    <p class="text-muted small">{{ __('Your presence determines if visitors can chat live.') }}</p>
                </div>
            </div>
        </div>

        <!-- Online Visitors Count Card -->
        <div class="col-md-4">
            <div class="panel panel-default text-center">
                <div class="panel-body" style="padding: 24px;">
                    <div style="font-size: 36px; font-weight: bold; color: #d9534f;" id="dash-visitor-count">{{ $visitors_count }}</div>
                    <div style="font-size: 16px; margin-top: 5px;">{{ __('Online Visitors') }}</div>
                    <a href="{{ route('ddchatextended.live_view', ['mailbox_id' => $mailbox->id]) }}" class="btn btn-link btn-sm margin-top-10">{{ __('View Visitor list') }} &rarr;</a>
                </div>
            </div>
        </div>

        <!-- Active Chats Count Card -->
        <div class="col-md-4">
            <div class="panel panel-default text-center">
                <div class="panel-body" style="padding: 24px;">
                    <div style="font-size: 36px; font-weight: bold; color: #337ab7;" id="dash-chat-count">{{ $active_chats_count }}</div>
                    <div style="font-size: 16px; margin-top: 5px;">{{ __('Active Chats') }}</div>
                    <a href="{{ route('ddchatextended.active_chats', ['mailbox_id' => $mailbox->id]) }}" class="btn btn-link btn-sm margin-top-10">{{ __('Go to Chats') }} &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Live Active Operators & Recent Chats -->
    <div class="row margin-top-20">
        <!-- Online Operators List -->
        <div class="col-md-4">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ __('Online Operators') }}</h3>
                </div>
                <div class="panel-body" style="padding: 0;">
                    @if (empty($online_operators))
                        <div class="text-center text-muted" style="padding: 20px;">{{ __('No other operators online') }}</div>
                    @else
                        <ul class="list-group" style="margin-bottom: 0;">
                            @foreach ($online_operators as $op)
                                <li class="list-group-item" style="display: flex; align-items: center; border-left: 0; border-right: 0;">
                                    <img src="{{ !empty($op['photo']) ? $op['photo'] : asset('/img/default-avatar.png') }}" style="width: 32px; height: 32px; border-radius: 50%; margin-right: 10px;">
                                    <div style="flex-grow: 1;">
                                        <strong>{{ $op['name'] }}</strong>
                                    </div>
                                    <div>
                                        @if ($op['status'] === 'online')
                                            <span class="label label-success">{{ __('Online') }}</span>
                                        @elseif ($op['status'] === 'away')
                                            <span class="label label-warning">{{ __('Away') }}</span>
                                        @else
                                            <span class="label label-danger">{{ __('Offline') }}</span>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>

        <!-- Recent Chats -->
        <div class="col-md-8">
            <div class="panel panel-default">
                <div class="panel-heading">
                    <h3 class="panel-title">{{ __('Recent Chat Conversations') }}</h3>
                </div>
                <div class="panel-body" style="padding: 0;">
                    @if ($recent_chats->isEmpty())
                        <div class="text-center text-muted" style="padding: 40px;">{{ __('No recent chat conversations found') }}</div>
                    @else
                        <table class="table table-hover" style="margin-bottom: 0; border: 0;">
                            <thead>
                                <tr>
                                    <th style="border-top: 0; padding-left: 15px;">{{ __('Number') }}</th>
                                    @if (!empty($is_all_mailboxes))
                                        <th style="border-top: 0;">{{ __('Mailbox') }}</th>
                                    @endif
                                    <th style="border-top: 0;">{{ __('Customer') }}</th>
                                    <th style="border-top: 0;">{{ __('Status') }}</th>
                                    <th style="border-top: 0;">{{ __('Started') }}</th>
                                    <th style="border-top: 0; text-align: right; padding-right: 15px;">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recent_chats as $chat)
                                    <tr>
                                        <td style="padding-left: 15px;">#{{ $chat->number }}</td>
                                        @if (!empty($is_all_mailboxes))
                                            <td>
                                                <span class="label label-info" style="font-weight: normal; font-size: 11px;">{{ $chat->mailbox->name ?? '-' }}</span>
                                            </td>
                                        @endif
                                        <td>
                                            @if ($chat->customer)
                                                <strong>{{ $chat->customer->getFullName(true) }}</strong>
                                                <div class="text-muted small">{{ $chat->customer->getMainEmail() }}</div>
                                            @else
                                                <span class="text-muted">{{ __('Unknown') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($chat->status === \App\Conversation::STATUS_ACTIVE)
                                                <span class="label label-success">{{ __('Active') }}</span>
                                            @elseif ($chat->status === \App\Conversation::STATUS_PENDING)
                                                <span class="label label-warning">{{ __('Pending') }}</span>
                                            @else
                                                <span class="label label-default">{{ __('Closed') }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $chat->created_at->diffForHumans() }}</td>
                                        <td style="text-align: right; padding-right: 15px;">
                                            <a href="{{ route('ddchatextended.conversation.view', ['mailbox_id' => $chat->mailbox_id, 'id' => $chat->id]) }}" class="btn btn-default btn-xs">{{ __('View Thread') }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    @parent
    $(document).ready(function() {
        // Operator status toggle actions
        $('input[name="operator_status"]').change(function() {
            var status = $(this).val();
            if (typeof(localStorage) !== "undefined") {
                localStorage.setItem('ddce_operator_status', status);
            }
            $.post("{{ route('ddchatextended.operator_status') }}", {
                _token: "{{ csrf_token() }}",
                status: status
            });
        });

        // Initialize localStorage status
        var currentOpStatus = $('input[name="operator_status"]:checked').val();
        if (currentOpStatus && typeof(localStorage) !== "undefined") {
            localStorage.setItem('ddce_operator_status', currentOpStatus);
        }

        // Status heartbeat loop (every 45 seconds)
        setInterval(function() {
            var status = $('input[name="operator_status"]:checked').val();
            if (status) {
                if (typeof(localStorage) !== "undefined") {
                    localStorage.setItem('ddce_operator_status', status);
                }
                $.post("{{ route('ddchatextended.operator_status') }}", {
                    _token: "{{ csrf_token() }}",
                    status: status
                });
            }
        }, 45000);

        // Dashboard counters live update polling (dynamically based on settings, defaults to 5 seconds)
        setInterval(function() {
            $.post("{{ route('ddchatextended.live_view.ajax', ['mailbox_id' => $mailbox->id]) }}", {
                _token: "{{ csrf_token() }}",
                action: 'get_visitors'
            }, function(response) {
                if (response && response.status === 'success') {
                    var visitors_count = response.visitors ? response.visitors.length : 0;
                    $('#dash-visitor-count').text(visitors_count);
                    $('#ddce-visitor-badge').text(visitors_count).toggle(visitors_count > 0);
                }
            });
        }, {{ (!empty($widget_settings['visitors_poll_interval']) ? (int)$widget_settings['visitors_poll_interval'] : 5) * 1000 }});
    });
@endsection
