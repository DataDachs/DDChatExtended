@if ($chats->isEmpty())
    <div class="text-center text-muted" style="padding: 40px;">
        {{ __('No ongoing active chats found') }}
    </div>
@else
    <div class="table-responsive">
        <table class="table table-striped table-hover" style="margin-bottom: 0;">
            <thead>
                <tr>
                    <th style="padding-left: 15px; width: 60px;">{{ __('Number') }}</th>
                    @if (!empty($is_all_mailboxes))
                        <th>{{ __('Mailbox') }}</th>
                    @endif
                    <th>{{ __('Customer') }}</th>
                    <th>{{ __('Last Message preview') }}</th>
                    <th>{{ __('Assignee') }}</th>
                    <th>{{ __('Last Updated') }}</th>
                    <th style="text-align: right; padding-right: 15px; width: 140px;">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($chats as $chat)
                    <tr>
                        <td style="padding-left: 15px;">#{{ $chat->number }}</td>
                        @if (!empty($is_all_mailboxes))
                            <td>
                                <span class="label label-info" style="font-weight: normal; font-size: 11px;">{{ $chat->mailbox->name ?? '-' }}</span>
                                @if (!empty($chat->mailbox->email))
                                    <div class="text-muted small">{{ $chat->mailbox->email }}</div>
                                @endif
                            </td>
                        @endif
                        <td>
                            @if ($chat->customer)
                                <strong>{{ $chat->customer->getFullName(true) }}</strong>
                                <div class="text-muted small">{{ $chat->customer->getMainEmail() }}</div>
                            @else
                                <span class="text-muted">{{ __('Unknown Visitor') }}</span>
                            @endif
                        </td>
                        <td>
                            <div style="max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $chat->preview }}">
                                {{ $chat->preview }}
                            </div>
                        </td>
                        <td>
                            @if ($chat->user)
                                <span class="label label-info">{{ $chat->user->getFullName() }}</span>
                            @else
                                <span class="label label-warning">{{ __('Unassigned') }}</span>
                            @endif
                        </td>
                        <td>{{ $chat->updated_at->diffForHumans() }}</td>
                        <td style="text-align: right; padding-right: 15px;">
                            <a href="{{ route('ddchatextended.conversation.view', ['mailbox_id' => $chat->mailbox_id, 'id' => $chat->id]) }}" class="btn btn-primary btn-xs">
                                <i class="glyphicon glyphicon-comment"></i> {{ __('Reply / Open') }}
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
