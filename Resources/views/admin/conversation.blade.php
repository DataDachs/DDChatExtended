@extends('layouts.app')

@section('title_full', __('Chat Console') . ' #' . $conversation->number)

@section('sidebar')
    @include('ddchatextended::admin/partials/sidebar')
@endsection

@section('content')
    @include('partials/flash_messages')

    <div class="row" style="margin: 0 -15px;">
        <!-- Left: Chat Console Area -->
        <div class="col-md-8" style="padding-right: 7.5px;">
            <div class="panel panel-default" style="margin-bottom: 0; display: flex; flex-direction: column; height: calc(100vh - 160px); min-height: 480px; border-radius: 4px; overflow: hidden;">
                <!-- Header / Actions Toolbar -->
                <div class="panel-heading" style="background-color: #fcfcfc; border-bottom: 1px solid #e7e7e7; padding: 10px 15px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <a href="{{ route('ddchatextended.active_chats', ['mailbox_id' => $mailbox->id]) }}" class="btn btn-default btn-sm" title="{{ __('Back to Active Chats') }}">
                            <i class="glyphicon glyphicon-arrow-left"></i> {{ __('Back') }}
                        </a>
                        <h4 style="margin: 0; font-size: 15px; font-weight: bold; color: #333;">
                            Chat #{{ $conversation->number }} 
                            <span class="label label-info" style="font-size: 10px; font-weight: normal; margin-left: 5px;">{{ $mailbox->name }}</span>
                            @if ($is_online)
                                <span class="label label-success" style="font-size: 10px; margin-left: 5px;">{{ __('Online') }}</span>
                            @else
                                <span class="label label-default" style="font-size: 10px; margin-left: 5px;">{{ __('Offline') }}</span>
                            @endif
                        </h4>
                    </div>

                    <div style="display: flex; align-items: center; gap: 8px;">
                        <!-- Assignee Dropdown -->
                        <form action="{{ route('ddchatextended.conversation.assign', ['mailbox_id' => $mailbox->id, 'id' => $conversation->id]) }}" method="POST" class="form-inline" id="assign-operator-form">
                            {{ csrf_field() }}
                            <select name="user_id" onchange="this.form.submit()" class="form-control input-sm" style="max-width: 150px; height: 30px; font-size: 12px; padding: 4px 8px;">
                                <option value="-1" @if (!$conversation->user_id) selected @endif>{{ __('Unassigned') }}</option>
                                @foreach ($assignable_users as $u)
                                    <option value="{{ $u->id }}" @if ($conversation->user_id == $u->id) selected @endif>{{ $u->getFullName() }}</option>
                                @endforeach
                            </select>
                        </form>

                        <!-- Close / Resolve Chat Button -->
                        <form action="{{ route('ddchatextended.conversation.close', ['mailbox_id' => $mailbox->id, 'id' => $conversation->id]) }}" method="POST" style="margin: 0; display: inline-block;">
                            {{ csrf_field() }}
                            <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('{{ __('Are you sure you want to close this chat? This will mark the conversation as resolved.') }}')">
                                <i class="glyphicon glyphicon-ok-sign"></i> {{ __('Close & Resolve') }}
                            </button>
                        </form>

                        <!-- Delete Chat Button -->
                        <form action="{{ route('ddchatextended.conversation.delete', ['mailbox_id' => $mailbox->id, 'id' => $conversation->id]) }}" method="POST" style="margin: 0; display: inline-block; margin-left: 5px;">
                            {{ csrf_field() }}
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('{{ __('Are you sure you want to delete this chat permanently?') }}')">
                                <i class="glyphicon glyphicon-trash"></i> {{ __('Delete Chat') }}
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Messages Stream Area -->
                <div style="flex-grow: 1; overflow-y: auto; padding: 20px; background-color: #f7f9fa; display: flex; flex-direction: column; gap: 15px;" id="ddce-chat-bubbles-container">
                    @php
                        $last_read_v = \Cache::get('ddce.read.v.' . $conversation->id, 0);
                    @endphp
                    @foreach ($threads as $t)
                        @if ($t->type == App\Thread::TYPE_LINEITEM)
                            <!-- Action / Log line item -->
                            <div style="text-align: center; margin: 10px 0;">
                                <span style="background-color: #e6ebed; color: #607d8b; font-size: 11px; padding: 3px 10px; border-radius: 12px; display: inline-block;">
                                    {{ $t->body }}
                                </span>
                            </div>
                        @else
                            @php
                                $is_operator = ($t->type == App\Thread::TYPE_MESSAGE || $t->type == App\Thread::TYPE_NOTE);
                                $sender_name = $t->user ? $t->user->getFullName() : ($t->customer ? $t->customer->getFullName(true) : __('Visitor'));
                                $bubble_bg = $is_operator ? '#d9edf7' : '#ffffff';
                                $bubble_border = $is_operator ? '#bce8f1' : '#e3e3e3';
                                $align_self = $is_operator ? 'flex-end' : 'flex-start';
                                $bubble_text_align = 'left';
                                $sender_color = $is_operator ? '#31708f' : '#607d8b';
                            @endphp

                            <div style="max-width: 70%; align-self: {{ $align_self }}; display: flex; flex-direction: column; gap: 4px;" id="thread-{{ $t->id }}" data-thread-id="{{ $t->id }}">
                                <!-- Sender Header -->
                                <div style="font-size: 11px; color: {{ $sender_color }}; align-self: {{ $align_self }}; display: flex; gap: 6px;">
                                    <strong>{{ $sender_name }}</strong>
                                    <span class="text-muted">{{ $t->created_at->format('H:i') }}</span>
                                </div>
                                <!-- Message Bubble -->
                                <div style="background-color: {{ $bubble_bg }}; border: 1px solid {{ $bubble_border }}; border-radius: 8px; padding: 10px 14px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); color: #333; line-height: 1.4; word-break: break-word; text-align: {{ $bubble_text_align }};">
                                    {!! $t->body !!}
                                    @if ($is_operator)
                                        @if ($t->id <= $last_read_v)
                                            <span class="ddce-ticks ticks-read" data-thread-id="{{ $t->id }}" style="color: #31708f; font-size: 11px; margin-left: 6px; font-weight: bold; float: right;" title="{{ __('Read') }}">✓✓</span>
                                        @else
                                            <span class="ddce-ticks ticks-delivered" data-thread-id="{{ $t->id }}" style="color: #31708f; font-size: 11px; margin-left: 6px; font-weight: bold; float: right;" title="{{ __('Delivered') }}">✓</span>
                                        @endif
                                    @endif

                                    <!-- Attachments if any -->
                                    @if ($t->attachments && count($t->attachments) > 0)
                                        <div style="margin-top: 8px; border-top: 1px dashed {{ $bubble_border }}; padding-top: 6px; display: flex; flex-direction: column; gap: 4px; clear: both;">
                                            @foreach ($t->attachments as $att)
                                                <a href="{{ $att->url() }}" target="_blank" style="font-size: 11px; text-decoration: underline; display: flex; align-items: center; gap: 4px;">
                                                    <i class="glyphicon glyphicon-file"></i> {{ $att->name }}
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <!-- Input area -->
                <div style="padding: 15px; border-top: 1px solid #e7e7e7; background-color: #ffffff; flex-shrink: 0;">
                    <form action="{{ route('ddchatextended.conversation.reply', ['mailbox_id' => $mailbox->id, 'id' => $conversation->id]) }}" method="POST" enctype="multipart/form-data" id="ddce-chat-reply-form">
                        {{ csrf_field() }}
                        
                        <!-- Toolbar (Canned Responses, Emojis, File Attachments) -->
                        <div style="margin-bottom: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 6px;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                @if (count($canned_responses) > 0)
                                    <div class="dropdown" style="display: inline-block;">
                                        <button class="btn btn-default btn-xs dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="glyphicon glyphicon-flash"></i> {{ __('Quick Replies') }} <span class="caret"></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-left" style="max-height: 250px; overflow-y: auto;">
                                            @foreach ($canned_responses as $rep)
                                                <li>
                                                    <a href="#" class="ddce-console-canned-item" data-body="{{ htmlspecialchars($rep['body']) }}">
                                                        <strong>{{ $rep['title'] }}</strong>: <span class="text-muted">{{ mb_strimwidth($rep['body'], 0, 40, '...') }}</span>
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @else
                                    <a href="{{ route('ddchatextended.global_settings') }}" class="btn btn-link btn-xs" style="padding: 0; color: #777;">
                                        <i class="glyphicon glyphicon-plus"></i> {{ __('Add Canned Responses') }}
                                    </a>
                                @endif

                                <!-- Emoji Picker -->
                                <div style="display: inline-block; position: relative;" id="ddce-emoji-wrapper">
                                    <button class="btn btn-default btn-xs" type="button" id="ddce-emoji-picker-btn">
                                        😊 {{ __('Smilies') }} <span class="caret"></span>
                                    </button>
                                    <div id="ddce-emoji-picker" style="display: none; position: absolute; bottom: 100%; left: 0; z-index: 1050; background: #fff; border: 1px solid #ccc; border-radius: 4px; padding: 8px; width: 220px; box-shadow: 0 2px 8px rgba(0,0,0,0.15); margin-bottom: 4px;">
                                        <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 4px; text-align: center; font-size: 18px; cursor: pointer;">
                                            <span class="ddce-emoji-item" title="😊">😊</span>
                                            <span class="ddce-emoji-item" title="😂">😂</span>
                                            <span class="ddce-emoji-item" title="👍">👍</span>
                                            <span class="ddce-emoji-item" title="❤️">❤️</span>
                                            <span class="ddce-emoji-item" title="🎉">🎉</span>
                                            <span class="ddce-emoji-item" title="🙏">🙏</span>
                                            <span class="ddce-emoji-item" title="💡">💡</span>
                                            <span class="ddce-emoji-item" title="❓">❓</span>
                                            <span class="ddce-emoji-item" title="📎">📎</span>
                                            <span class="ddce-emoji-item" title="👏">👏</span>
                                            <span class="ddce-emoji-item" title="🚀">🚀</span>
                                            <span class="ddce-emoji-item" title="🔥">🔥</span>
                                            <span class="ddce-emoji-item" title="✨">✨</span>
                                            <span class="ddce-emoji-item" title="🔒">🔒</span>
                                            <span class="ddce-emoji-item" title="📞">📞</span>
                                            <span class="ddce-emoji-item" title="📧">📧</span>
                                            <span class="ddce-emoji-item" title="💬">💬</span>
                                            <span class="ddce-emoji-item" title="👌">👌</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- File Attachment Trigger -->
                                <button type="button" class="btn btn-default btn-xs" id="ddce-console-attachment-btn" title="{{ __('Attach files') }}">
                                    <i class="glyphicon glyphicon-paperclip"></i> {{ __('Attachment') }}
                                </button>
                                <input type="file" name="attachments[]" id="ddce-console-file-input" multiple style="display: none;">
                                <span id="ddce-console-file-preview" style="font-size: 11px; color: #337ab7; display: none;"></span>
                            </div>

                            <div class="text-muted small" id="ddce-console-typing-indicator" style="display: none; font-style: italic;">
                                <i class="glyphicon glyphicon-pencil"></i> {{ __('Visitor is typing...') }}
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 8px;">
                            <textarea name="body" id="ddce-console-editor" class="form-control" rows="3" placeholder="{{ __('Type your message here...') }}" style="resize: none; font-size: 13px; padding: 8px 12px; border-radius: 4px; border-color: #ccd0d2;"></textarea>
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <label style="font-size: 11px; color: #666; font-weight: normal; margin: 0; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;" title="{{ __('Press Enter to send message (Shift+Enter for new line)') }}">
                                    <input type="checkbox" id="ddce-op-enter-send" style="margin: 0; cursor: pointer;" />
                                    <span>{{ __('Press Enter to send') }}</span>
                                </label>
                                <button type="submit" class="btn btn-primary btn-sm" style="padding: 4px 18px; font-weight: bold; border-radius: 4px;">
                                    <i class="glyphicon glyphicon-send"></i> {{ __('Send') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right: Customer Info & History Sidebar -->
        <div class="col-md-4" style="padding-left: 7.5px;">
            <div class="panel panel-default" style="margin-bottom: 0; height: calc(100vh - 160px); min-height: 480px; border-radius: 4px; display: flex; flex-direction: column;">
                <div class="panel-heading" style="background-color: #fcfcfc; border-bottom: 1px solid #e7e7e7; padding: 12px 15px;">
                    <h3 class="panel-title" style="font-size: 14px; font-weight: bold;"><i class="glyphicon glyphicon-info-sign"></i> {{ __('Visitor Details') }}</h3>
                </div>
                <div class="panel-body" style="overflow-y: auto; flex-grow: 1; padding: 15px; display: flex; flex-direction: column; gap: 15px;">
                    <!-- CustomerProfile / Visitor Header -->
                    @if ($customer)
                        <div style="display: flex; align-items: center; gap: 12px; border-bottom: 1px solid #f0f0f0; padding-bottom: 12px;">
                            <img src="{{ $customer->getPhotoUrl() }}" alt="" style="width: 48px; height: 48px; border-radius: 50%; border: 1px solid #ddd; object-fit: cover;">
                            <div>
                                <h4 style="margin: 0 0 4px 0; font-size: 14px; font-weight: bold;">
                                    <a href="{{ route('customers.update', ['id' => $customer->id]) }}" class="link-blue">{{ $customer->getFullName(true, true) }}</a>
                                </h4>
                                <div style="font-size: 11px; color: #777;">
                                    <i class="glyphicon glyphicon-time"></i> {{ __('Created') }}: {{ $customer->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>

                        <!-- Customer Profile Details (Only shown if filled) -->
                        @php
                            $has_profile_details = $customer->getMainEmail() || $customer->company || $customer->job_title || ($customer->getPhones() && count($customer->getPhones()) > 0) || $customer->address || $customer->city || $customer->notes;
                        @endphp
                        
                        @if ($has_profile_details)
                            <div style="font-size: 12px; display: flex; flex-direction: column; gap: 8px;">
                                @if ($customer->getMainEmail())
                                    <div>
                                        <strong style="color: #555;">{{ __('Email') }}:</strong> 
                                        <a href="mailto:{{ $customer->getMainEmail() }}" class="link-blue">{{ $customer->getMainEmail() }}</a>
                                    </div>
                                @endif

                                @if ($customer->company)
                                    <div>
                                        <strong style="color: #555;">{{ __('Company') }}:</strong> 
                                        <span>{{ $customer->company }}</span>
                                    </div>
                                @endif

                                @if ($customer->job_title)
                                    <div>
                                        <strong style="color: #555;">{{ __('Job Title') }}:</strong> 
                                        <span>{{ $customer->job_title }}</span>
                                    </div>
                                @endif

                                @if ($customer->getPhones() && count($customer->getPhones()) > 0)
                                    <div>
                                        <strong style="color: #555;">{{ __('Phone') }}:</strong>
                                        <div style="font-size: 11px; display: flex; flex-direction: column; gap: 2px; margin-top: 2px;">
                                            @foreach ($customer->getPhones() as $phone)
                                                <span>{{ $phone['value'] }} <small class="text-muted">({{ \App\Customer::getPhoneTypeName($phone['type']) }})</small></span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if ($customer->address || $customer->city || $customer->state || $customer->zip)
                                    <div>
                                        <strong style="color: #555;">{{ __('Address') }}:</strong><br>
                                        <span style="color: #666; font-size: 11px; line-height: 1.3; display: inline-block; margin-top: 2px;">
                                            @if ($customer->address){{ $customer->address }}<br>@endif
                                            @if ($customer->zip){{ $customer->zip }} @endif
                                            @if ($customer->city){{ $customer->city }}@endif
                                            @if ($customer->state) ({{ $customer->state }})@endif
                                        </span>
                                    </div>
                                @endif

                                @if ($customer->notes)
                                    <div style="background-color: #fffde7; border: 1px dashed #fff59d; border-radius: 4px; padding: 8px; font-size: 11px; color: #5d4037; margin-top: 5px;">
                                        <strong>{{ __('Notes') }}:</strong> <i>{{ $customer->notes }}</i>
                                    </div>
                                @endif
                            </div>
                        @endif
                    @else
                        <div style="display: flex; align-items: center; gap: 12px; border-bottom: 1px solid #f0f0f0; padding-bottom: 12px;">
                            <div style="width: 48px; height: 48px; border-radius: 50%; border: 1px solid #ddd; background-color: #eee; display: flex; align-items: center; justify-content: center; font-size: 20px; color: #aaa;">
                                <i class="glyphicon glyphicon-user"></i>
                            </div>
                            <div>
                                <h4 style="margin: 0 0 4px 0; font-size: 14px; font-weight: bold; color: #777;">
                                    {{ __('Anonymous Visitor') }}
                                </h4>
                                <div style="font-size: 11px; color: #999;">
                                    {{ __('No profile linked') }}
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Technical Connection & Device Details (Always Shown) -->
                    @php
                        $meta = [];
                        if ($visitor_id = \Cache::get('ddce.chat_visitor.' . $conversation->id)) {
                            $visitor_meta = \Cache::get('ddce.visitor_meta.' . $visitor_id, []);
                            if ($visitor_meta) {
                                $meta = $visitor_meta;
                            }
                        }
                    @endphp

                    <div style="border-top: 1px solid #f0f0f0; padding-top: 12px; display: flex; flex-direction: column; gap: 8px; font-size: 12px;">
                        <h5 style="margin: 0 0 4px 0; font-size: 12px; font-weight: bold; color: #666;"><i class="glyphicon glyphicon-globe"></i> {{ __('Connection & Device') }}</h5>
                        
                        @if (!empty($conversation->ip) || !empty($meta['ip']))
                            <div>
                                <strong style="color: #777;">{{ __('IP Address') }}:</strong> 
                                <span>{{ $conversation->ip ?: ($meta['ip'] ?? '') }}</span>
                            </div>
                        @endif

                        @if (!empty($meta['country']) || !empty($meta['city']))
                            <div>
                                <strong style="color: #777;">{{ __('Location') }}:</strong> 
                                <span>
                                    @if (!empty($meta['country']))
                                        <img src="https://flagcdn.com/16x12/{{ strtolower($meta['country']) }}.png" alt="" style="vertical-align: middle; margin-right: 4px;">
                                    @endif
                                    {{ $meta['city'] ?? '' }} ({{ $meta['country'] ?? '' }})
                                </span>
                            </div>
                        @endif

                        @if (!empty($meta['browser']) || !empty($meta['os']))
                            <div>
                                <strong style="color: #777;">{{ __('User Agent') }}:</strong> 
                                <span style="font-size: 11px; color: #666;">
                                    {{ $meta['browser'] ?? '' }} {{ $meta['browser_version'] ?? '' }} / {{ $meta['os'] ?? '' }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- CRM Custom Fields -->
                    @if (isset($crm_fields) && count($crm_fields) > 0)
                        @php
                            $has_crm_values = false;
                            foreach ($crm_fields as $field) {
                                if ($field->value !== null && $field->value !== '') {
                                    $has_crm_values = true;
                                    break;
                                }
                            }
                        @endphp
                        
                        @if ($has_crm_values)
                            <div style="border-top: 1px solid #f0f0f0; padding-top: 12px; display: flex; flex-direction: column; gap: 8px;">
                                <h5 style="margin: 0; font-size: 12px; font-weight: bold; color: #1e88e5;"><i class="glyphicon glyphicon-th-list"></i> {{ __('CRM Custom Fields') }}</h5>
                                <div style="display: flex; flex-direction: column; gap: 6px; font-size: 11px; background-color: #e3f2fd; border: 1px solid #bbdefb; border-radius: 4px; padding: 10px; max-height: 150px; overflow-y: auto;">
                                    @foreach ($crm_fields as $field)
                                        @if ($field->value !== null && $field->value !== '')
                                            <div>
                                                <strong style="color: #1565c0;">{{ $field->name }}:</strong>
                                                <span style="color: #333;">{{ $field->value }}</span>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif

                    <!-- Verified CustomerSync Data -->
                    @if ($customer && $customer->crm_mappings && count($customer->crm_mappings) > 0)
                        <div style="border-top: 1px solid #f0f0f0; padding-top: 12px;">
                            <h5 style="margin: 0 0 8px 0; font-size: 12px; font-weight: bold; color: #2e7d32;"><i class="glyphicon glyphicon-ok-sign"></i> {{ __('Verified CustomerSync CRM Data') }}</h5>
                            <div style="background-color: #f1f8e9; border: 1px solid #dcedc8; border-radius: 4px; padding: 10px; font-size: 11px; max-height: 150px; overflow-y: auto;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tbody>
                                        @foreach ($customer->crm_mappings as $mapping)
                                            <tr>
                                                <td style="font-weight: bold; padding: 2px 4px; vertical-align: top; color: #558b2f; width: 40%;">{{ $mapping->field_name }}:</td>
                                                <td style="padding: 2px 4px; word-break: break-all;">{{ $mapping->field_value }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <!-- Page History Breadcrumbs -->
                    <div style="border-top: 1px solid #f0f0f0; padding-top: 12px; display: flex; flex-direction: column; gap: 8px;">
                        <h5 style="margin: 0; font-size: 12px; font-weight: bold;"><i class="glyphicon glyphicon-list"></i> {{ __('Visitor Path History') }}</h5>
                        @if (count($breadcrumbs) > 0)
                            <ul style="padding-left: 15px; margin: 0; font-size: 11px; display: flex; flex-direction: column; gap: 4px; max-height: 150px; overflow-y: auto;">
                                @foreach ($breadcrumbs as $crumb)
                                    <li>
                                        <a href="{{ $crumb['url'] }}" target="_blank" class="text-ellipsis" title="{{ $crumb['title'] }} ({{ $crumb['url'] }})" style="color: #666;">
                                            {{ $crumb['title'] ?: $crumb['url'] }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div style="font-size: 11px; color: #999; font-style: italic;">
                                {{ __('No path history tracked yet.') }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    @parent
        $(document).ready(function() {
            // Stop continuous ringer when tab is active and focused
            function checkAndStopRinger() {
                if (!document.hidden && document.hasFocus()) {
                    if (typeof(window.stopContinuousRinging) === 'function') {
                        window.stopContinuousRinging();
                    }
                    if (typeof(window.ddcePollConsole) === 'function') {
                        window.ddcePollConsole();
                    }
                }
            }

            checkAndStopRinger();
            $(window).on('focus visibilitychange', checkAndStopRinger);

            // Scroll chat bubbles to the bottom on load
            var $container = $('#ddce-chat-bubbles-container');
            if ($container.length) {
                $container.scrollTop($container.prop('scrollHeight'));
            }

            // File Attachment trigger
            $('#ddce-console-attachment-btn').on('click', function(e) {
                e.preventDefault();
                $('#ddce-console-file-input').click();
            });

            $('#ddce-console-file-input').on('change', function() {
                var files = this.files;
                if (files && files.length > 0) {
                    var names = [];
                    for (var i = 0; i < files.length; i++) {
                        names.push(files[i].name);
                    }
                    $('#ddce-console-file-preview').text(files.length + ' file(s): ' + names.join(', ')).show();
                } else {
                    $('#ddce-console-file-preview').hide().text('');
                }
            });

            // Emoji picker toggle
            $(document).on('click', '#ddce-emoji-picker-btn', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $('#ddce-emoji-picker').toggle();
            });
            $(document).on('click', function(e) {
                if (!$(e.target).closest('#ddce-emoji-wrapper').length) {
                    $('#ddce-emoji-picker').hide();
                }
            });

            // Emoji item click
            $(document).on('click', '.ddce-emoji-item', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var emoji = $(this).text();
                var $editor = $('#ddce-console-editor');
                var cursorPos = $editor.prop('selectionStart') || 0;
                var currentVal = $editor.val();
                var textBefore = currentVal.substring(0, cursorPos);
                var textAfter = currentVal.substring($editor.prop('selectionEnd') || 0);

                $editor.val(textBefore + emoji + textAfter).focus();
                var newPos = cursorPos + emoji.length;
                $editor.prop('selectionStart', newPos);
                $editor.prop('selectionEnd', newPos);

                $('#ddce-emoji-picker').hide();
            });

            // Operator Enter key behavior setting
            var isOpEnterSend = localStorage.getItem('ddce_op_enter_to_send') !== 'false';
            $('#ddce-op-enter-send').prop('checked', isOpEnterSend);

            $('#ddce-op-enter-send').on('change', function() {
                localStorage.setItem('ddce_op_enter_to_send', $(this).is(':checked') ? 'true' : 'false');
            });

            $('#ddce-console-editor').on('keydown', function(e) {
                var isEnterSend = $('#ddce-op-enter-send').is(':checked');
                if (e.keyCode === 13 || e.keyCode === 10) {
                    if (isEnterSend) {
                        if (e.shiftKey) {
                            return; // allow newline on Shift+Enter
                        }
                        e.preventDefault();
                        $('#ddce-chat-reply-form').submit();
                    } else {
                        if (e.ctrlKey || e.metaKey) {
                            e.preventDefault();
                            $('#ddce-chat-reply-form').submit();
                        }
                    }
                }
            });

            // Quick reply canned responses selection click
            $(document).on('click', '.ddce-console-canned-item', function(e) {
                e.preventDefault();
                var text = $(this).data('body');
                var $editor = $('#ddce-console-editor');
                var currentVal = $editor.val();
                
                var cursorPos = $editor.prop('selectionStart');
                var textBefore = currentVal.substring(0, cursorPos);
                var textAfter = currentVal.substring($editor.prop('selectionEnd'));
                
                $editor.val(textBefore + text + textAfter).focus();
            });

            // Operator Reply AJAX submit (NO PAGE RELOAD)
            $('#ddce-chat-reply-form').on('submit', function(e) {
                e.preventDefault();
                var form = this;
                var formData = new FormData(form);
                formData.append('ajax', '1');

                var $submitBtn = $(form).find('button[type="submit"]');
                $submitBtn.prop('disabled', true);

                $.ajax({
                    url: $(form).attr('action'),
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        $submitBtn.prop('disabled', false);
                        if (response && response.status === 'success' && response.thread) {
                            var t = response.thread;
                            var threadId = t.id;
                            if ($('#thread-' + threadId).length === 0) {
                                var threadHtml = 
                                    '<div style="max-width: 70%; align-self: flex-end; display: flex; flex-direction: column; gap: 4px;" id="thread-' + threadId + '" data-thread-id="' + threadId + '">' +
                                        '<div style="font-size: 11px; color: #31708f; align-self: flex-end; display: flex; gap: 6px;">' +
                                            '<strong>' + t.sender_name + '</strong>' +
                                            '<span class="text-muted">' + t.created_time + '</span>' +
                                        '</div>' +
                                        '<div style="background-color: #d9edf7; border: 1px solid #bce8f1; border-radius: 8px; padding: 10px 14px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); color: #333; line-height: 1.4; word-break: break-word;">' +
                                            t.body +
                                            '<span class="ddce-ticks ticks-delivered" data-thread-id="' + threadId + '" style="color: #31708f; font-size: 11px; margin-left: 6px; font-weight: bold; float: right;" title="{{ __("Delivered") }}">✓</span>' +
                                        '</div>' +
                                    '</div>';
                                
                                $container.append(threadHtml);
                                $container.scrollTop($container.prop('scrollHeight'));
                                if (threadId > lastThreadId) {
                                    lastThreadId = threadId;
                                }
                            }
                            // Clear input
                            $('#ddce-console-editor').val('');
                            $('#ddce-console-file-input').val('');
                            $('#ddce-console-file-preview').hide().text('');
                        }
                    },
                    error: function() {
                        $submitBtn.prop('disabled', false);
                    }
                });
            });

            // Polling loop to check for new messages and typing indicator
            var mailboxId = "{{ $mailbox->id }}";
            var conversationId = "{{ $conversation->id }}";
            var token = "{{ csrf_token() }}";
            var ajaxUrl = "{{ route('ddchatextended.live_view.ajax', ['mailbox_id' => $mailbox->id]) }}";
            
            // Find highest existing thread ID in DOM
            var lastThreadId = 0;
            $('[data-thread-id]').each(function() {
                var tid = parseInt($(this).data('thread-id'));
                if (tid > lastThreadId) {
                    lastThreadId = tid;
                }
            });

            function pollConsole() {
                var isFocused = (!document.hidden && document.hasFocus()) ? 1 : 0;
                $.post(ajaxUrl, {
                    _token: token,
                    action: 'poll_chat_console',
                    conversation_id: conversationId,
                    last_thread_id: lastThreadId,
                    is_focused: isFocused
                }, function(response) {
                    if (response && response.status === 'success') {
                        // 1. Handle typing indicator
                        if (response.is_typing) {
                            $('#ddce-console-typing-indicator').fadeIn();
                        } else {
                            $('#ddce-console-typing-indicator').fadeOut();
                        }

                        // Update checkmarks to read when visitor reads operator messages
                        if (response.last_read_v) {
                            $('.ticks-delivered').each(function() {
                                var tid = parseInt($(this).attr('data-thread-id'));
                                if (tid && tid <= response.last_read_v) {
                                    $(this).removeClass('ticks-delivered').addClass('ticks-read').text('✓✓').attr('title', '{{ __("Read") }}');
                                }
                            });
                        }

                        // 2. Append new threads
                        if (response.new_threads && response.new_threads.length > 0) {
                            response.new_threads.forEach(function(t) {
                                // Add to container if not already there
                                var threadId = t.id;
                                if ($('#thread-' + threadId).length === 0) {
                                    var alignSelf = t.is_operator ? 'flex-end' : 'flex-start';
                                    var bubbleBg = t.is_operator ? '#d9edf7' : '#ffffff';
                                    var bubbleBorder = t.is_operator ? '#bce8f1' : '#e3e3e3';
                                    var senderColor = t.is_operator ? '#31708f' : '#607d8b';
                                    var tickHtml = '';
                                    if (t.is_operator) {
                                        var isRead = (response.last_read_v && threadId <= response.last_read_v);
                                        if (isRead) {
                                            tickHtml = '<span class="ddce-ticks ticks-read" data-thread-id="' + threadId + '" style="color: #31708f; font-size: 11px; margin-left: 6px; font-weight: bold; float: right;" title="{{ __("Read") }}">✓✓</span>';
                                        } else {
                                            tickHtml = '<span class="ddce-ticks ticks-delivered" data-thread-id="' + threadId + '" style="color: #31708f; font-size: 11px; margin-left: 6px; font-weight: bold; float: right;" title="{{ __("Delivered") }}">✓</span>';
                                        }
                                    }

                                    var threadHtml = 
                                        '<div style="max-width: 70%; align-self: ' + alignSelf + '; display: flex; flex-direction: column; gap: 4px;" id="thread-' + threadId + '" data-thread-id="' + threadId + '">' +
                                            '<div style="font-size: 11px; color: ' + senderColor + '; align-self: ' + alignSelf + '; display: flex; gap: 6px;">' +
                                                '<strong>' + t.sender_name + '</strong>' +
                                                '<span class="text-muted">' + t.created_time + '</span>' +
                                            '</div>' +
                                            '<div style="background-color: ' + bubbleBg + '; border: 1px solid ' + bubbleBorder + '; border-radius: 8px; padding: 10px 14px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); color: #333; line-height: 1.4; word-break: break-word;">' +
                                                t.body + tickHtml +
                                            '</div>' +
                                        '</div>';
                                    
                                    $container.append(threadHtml);
                                    $container.scrollTop($container.prop('scrollHeight'));

                                    // Play notification sound for visitor message
                                    if (!t.is_operator) {
                                        var isContinuousEnabled = localStorage.getItem('ddce_operator_ring_continuously') === 'true';
                                        var isTabBackground = document.hidden || !document.hasFocus();
                                        if (isContinuousEnabled && isTabBackground) {
                                            if (typeof(window.startContinuousRinging) === 'function') {
                                                window.startContinuousRinging(true);
                                            }
                                        } else if (typeof(window.ddcePlayOperatorSound) === 'function') {
                                            window.ddcePlayOperatorSound();
                                        }
                                    }
                                }
                                if (threadId > lastThreadId) {
                                    lastThreadId = threadId;
                                }
                            });
                        }
                    }
                });
            }

            setInterval(pollConsole, 2000);
            window.ddcePollConsole = pollConsole;

            // Typing indicator sender
            var lastTypingSent = 0;
            $('#ddce-console-editor').on('input', function() {
                var now = Date.now();
                if (now - lastTypingSent > 3000) {
                    lastTypingSent = now;
                    var typingUrl = "{{ route('ddchatextended.operator_status') }}";
                    $.post(typingUrl, {
                        _token: token,
                        conversation_id: conversationId
                    });
                }
            });
        });
@endsection
