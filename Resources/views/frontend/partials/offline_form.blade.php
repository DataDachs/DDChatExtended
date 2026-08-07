<div id="offline-form-wrapper" style="padding: 15px 10px;">
    <div id="offline-success-msg" class="alert alert-success text-center" style="display: none;">
        <strong>{{ __('Your message has been sent!') }}</strong>
        <p class="small margin-top-10">{{ __('Thank you. We will get back to you as soon as possible.') }}</p>
    </div>

    <form id="chat-offline-form" style="font-family: system-ui,-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,sans-serif;">
        <h4 style="margin-top: 0; margin-bottom: 15px; font-weight: bold; color: #333;">{{ __('Leave a Message') }}</h4>
        <p class="text-muted small" style="margin-bottom: 20px;">
            {{ \Option::get('ddchatextended.offline_msg_' . $mailbox->id) ?: __('We are currently offline. Please leave a message and we will get back to you.') }}
        </p>

        <div class="form-group">
            <label class="control-label small" style="font-weight: bold; color: #555;">{{ __('Your Name') }}</label>
            <input type="text" class="form-control" id="offline-name" placeholder="{{ __('Name') }}" required />
        </div>

        <div class="form-group margin-top-15">
            <label class="control-label small" style="font-weight: bold; color: #555;">{{ __('Email Address') }}</label>
            <input type="email" class="form-control" id="offline-email" placeholder="{{ __('Email') }}" required />
        </div>

        <div class="form-group margin-top-15">
            <label class="control-label small" style="font-weight: bold; color: #555;">{{ __('Message') }}</label>
            <textarea class="form-control" id="offline-message" rows="4" placeholder="{{ __('Type your message here') }}..." required></textarea>
        </div>

        <div class="form-group margin-top-20">
            <button type="submit" class="btn btn-primary btn-block" id="offline-submit-btn" style="background-color: {{ $widget_settings['color'] ?? '#0068bd' }}; border-color: {{ $widget_settings['color'] ?? '#0068bd' }};">
                {{ __('Send Message') }}
            </button>
        </div>
    </form>
</div>
