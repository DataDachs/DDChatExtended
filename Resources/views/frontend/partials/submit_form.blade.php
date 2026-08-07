@php
    if (!isset($errors)) {
        $errors = collect([]);
    }
@endphp
@if (request()->get('success') && empty($conversation->id))
    <div class="alert alert-success text-center">
        <strong>{{ __('Your message has been sent!') }}</strong>
    </div>
    <div class="text-center margin-bottom">
        <a href="{{ parse_url(request()->url(), PHP_URL_PATH) }}">{{ __('Submit another message') }}</a>
    </div>
@else
    @if (request()->get('success') && !empty($conversation->id))
        <div class="alert alert-success text-center">
            <strong>{{ __('Your message has been sent!') }}</strong>
        </div>
    @endif

    <div id="chat-threads"></div>

    <div id="chat-submit-form-bottom" style="padding: 10px 15px 12px 15px;">
        <div class="form-group" style="margin-bottom: 8px;">
            <form class="" method="POST" action="" id="chat-ticket-form">
                <div style="display: flex; gap: 8px; align-items: stretch;">
                    <textarea class="form-control" id="chat-message" rows="3" placeholder="{{ __('Type a message here') }}..." tabindex="0" style="flex: 1; resize: none; height: 54px; font-size: 13px; padding: 6px 10px;"></textarea>
                    <button type="button" class="btn btn-primary" id="chat-send-btn" tabindex="0" style="padding: 0 16px; font-weight: bold; border-radius: 4px; display: inline-flex; align-items: center; justify-content: center; gap: 6px; white-space: nowrap; height: 54px;">
                        <i class="glyphicon glyphicon-send"></i> {{ __('Send') }}
                    </button>
                </div>
            </form>
        </div>
        <div class="form-group" style="margin-bottom: 0;">
            <span id="chatw-powered" style="@if(isset($widget_settings['show_branding']) && !$widget_settings['show_branding']) display: none; @endif">
                @filter('chat.powered_by', 'Powered by <a href="https://freescout.net" target="_blank" title="Free open source helpdesk &amp; shared mailbox">FreeScout</a>')
            </span>
            <span class="pull-right" id="chat-toolbar" style="display: inline-flex; align-items: center; gap: 8px;">
                <span class="dropup" style="display: inline-block;">
                    <i class="glyphicon glyphicon-heart dropdown-toggle" data-toggle="dropdown" id="chat-emoji-trigger" title="{{ __('Smilies') }}" tabindex="0" style="cursor: pointer;"></i>
                    <div class="dropdown-menu dropdown-menu-right" style="padding: 8px; width: 200px;" id="chatw-emoji-picker">
                        <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 4px; text-align: center; font-size: 18px; cursor: pointer;">
                            <span class="chatw-emoji-item">😊</span>
                            <span class="chatw-emoji-item">😂</span>
                            <span class="chatw-emoji-item">👍</span>
                            <span class="chatw-emoji-item">❤️</span>
                            <span class="chatw-emoji-item">🎉</span>
                            <span class="chatw-emoji-item">🙏</span>
                            <span class="chatw-emoji-item">💡</span>
                            <span class="chatw-emoji-item">❓</span>
                            <span class="chatw-emoji-item">📎</span>
                            <span class="chatw-emoji-item">👏</span>
                            <span class="chatw-emoji-item">🚀</span>
                            <span class="chatw-emoji-item">🔥</span>
                            <span class="chatw-emoji-item">✨</span>
                            <span class="chatw-emoji-item">🔒</span>
                            <span class="chatw-emoji-item">📞</span>
                            <span class="chatw-emoji-item">📧</span>
                            <span class="chatw-emoji-item">💬</span>
                            <span class="chatw-emoji-item">👌</span>
                        </div>
                    </div>
                </span>
                <span class="dropup" style="display: inline-block;">
                    <i class="glyphicon glyphicon-volume-up dropdown-toggle" data-toggle="dropdown" id="chat-volume-trigger" title="{{ __('Sound Volume') }}" tabindex="0" style="cursor: pointer;"></i>
                    <div class="dropdown-menu dropdown-menu-right" style="padding: 10px 12px; width: 170px;" id="chatw-volume-picker">
                        <div style="font-size: 11px; font-weight: 600; color: #555; margin-bottom: 6px; display: flex; justify-content: space-between; align-items: center;">
                            <span><i class="glyphicon glyphicon-volume-up"></i> {{ __('Sound Volume') }}</span>
                            <span id="chatw-volume-val" style="color: #31708f; font-weight: bold;">80%</span>
                        </div>
                        <input type="range" id="chatw-volume-slider" min="0" max="100" value="80" style="width: 100%; cursor: pointer;" />
                    </div>
                </span>
                <i class="glyphicon glyphicon-send" id="chat-send-trigger" title="{{ __('Send') }}" tabindex="0" style="display: none;"></i>
                <i class="glyphicon glyphicon-paperclip" id="chat-attachment-trigger" tabindex="0" style="cursor: pointer;"></i>
                <span class="dropup">
                    <i class="glyphicon glyphicon-option-horizontal dropdown-toggle" data-toggle="dropdown" style="cursor: pointer;"></i>
                    <ul class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenu1">
                        <li><a href="#" id="chat-my-info">{{ __('Edit my info') }}</a></li>
                        <li><a href="#" id="chat-email-transcript">{{ __('Email Transcript') }}</a></li>
                    </ul>
                </span>
            </span>
        </div>
    </div>
@endif