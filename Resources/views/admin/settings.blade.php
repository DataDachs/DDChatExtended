@extends('layouts.app')

@section('title_full', __('Chat Settings') . ' - ' . $mailbox->name)

@section('body_attrs')@parent data-mailbox_id="{{ $mailbox->id }}"@endsection

@section('sidebar')
    @include('partials/sidebar_menu_toggle')
    @include('ddchatextended::admin/partials/sidebar')
@endsection

@section('content')
    <div class="section-heading">
        {{ __('DDChatExtended Settings') }}
    </div>

    <div class="col-xs-12">
        <form class="form-horizontal margin-top margin-bottom" method="POST" action="{{ route('ddchatextended.settings.save', ['mailbox_id' => $mailbox->id]) }}" autocomplete="off">
            {{ csrf_field() }}

            <div id="chat-widget-form">
                <h3 class="subheader">{{ __("Widget Design & Configuration") }}</h3>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Main Color") }}</label>
                    <div class="col-sm-6">
                        <div class="input-group input-sized input-sized-lg chat-colorpicker">
                            <input type="text" class="form-control" name="widget[color]" value="{{ $widget_settings['color'] ?? '#0068bd' }}" />
                            <span class="input-group-addon" style="background-color: {{ $widget_settings['color'] ?? '#0068bd' }};"></span>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Chat Mailbox Name") }}</label>
                    <div class="col-sm-6">
                        <input type="text" class="form-control input-sized input-sized-lg" name="widget[custom_name]" value="{{ $widget_settings['custom_name'] ?? '' }}" placeholder="{{ $mailbox->name }} ({{ __('Default') }})" />
                        <p class="help-block">
                            {{ __("Optional custom display name for the chat widget instead of the default mailbox name.") }}
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Welcome Message") }}</label>
                    <div class="col-sm-6">
                        <textarea class="form-control input-sized input-sized-lg" name="widget[welcome_message]" rows="3" placeholder="{{ __("Welcome! Feel free to ask your questions. You are chatting with real humans here, no bots!") }}">{{ $widget_settings['welcome_message'] ?? '' }}</textarea>
                        <p class="help-block">
                            {{ __("Greeting message displayed to new visitors when they open the chat. Leave blank for default.") }}
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Enter Key Behavior") }}</label>
                    <div class="col-sm-6">
                        <div class="radio">
                            <label>
                                <input type="radio" name="widget[enter_to_send]" value="1" @if(!isset($widget_settings['enter_to_send']) || $widget_settings['enter_to_send'] == '1') checked="checked" @endif>
                                {{ __("Press Enter to send message (Shift+Enter for new line)") }}
                            </label>
                        </div>
                        <div class="radio">
                            <label>
                                <input type="radio" name="widget[enter_to_send]" value="0" @if(isset($widget_settings['enter_to_send']) && $widget_settings['enter_to_send'] == '0') checked="checked" @endif>
                                {{ __("Enter creates new line (Use Send button to submit)") }}
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Position") }}</label>
                    <div class="col-sm-6">
                        <select name="widget[position]" class="form-control input-sized input-sized-lg">
                            <option value="br" @if (!empty($widget_settings['position']) && $widget_settings['position'] == 'br') selected @endif >{{ __("Bottom-right corner") }}</option>
                            <option value="bl" @if (!empty($widget_settings['position']) && $widget_settings['position'] == 'bl') selected @endif>{{ __("Bottom-left corner") }}</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Language") }}</label>
                    <div class="col-sm-6">
                        <select name="widget[locale]" class="form-control input-sized input-sized-lg">
                            <option value=""></option>
                            @foreach($locales as $locale_code)
                                @php
                                    $data = \Helper::getLocaleData($locale_code);
                                    if (empty($data['name'])) {
                                        $data['name'] = $locale_code;
                                    }
                                @endphp
                                <option value="{{ $locale_code }}" @if (!empty($widget_settings['locale']) && $widget_settings['locale'] == $locale_code) selected @endif >{{ $data['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Require Visitor Info") }}</label>
                    <div class="col-sm-6">
                        <label class="checkbox checkbox-inline" for="require_name">
                            <input type="checkbox" name="widget[require][]" value="name" id="require_name" @if (!empty($widget_settings['require']) && in_array('name', $widget_settings['require'])) checked="checked" @endif> {{ __('Name') }}
                        </label>
                        <label class="checkbox checkbox-inline" for="require_email">
                            <input type="checkbox" name="widget[require][]" value="email" id="require_email" @if (!empty($widget_settings['require']) && in_array('email', $widget_settings['require'])) checked="checked" @endif> {{ __('Email') }}
                        </label>
                        <label class="checkbox checkbox-inline" for="require_phone">
                            <input type="checkbox" name="widget[require][]" value="phone" id="require_phone" @if (!empty($widget_settings['require']) && in_array('phone', $widget_settings['require'])) checked="checked" @endif> {{ __('Phone Number') }}
                        </label>
                    </div>
                </div>

                <!-- CustomerSync Integration Dropdown -->
                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("CustomerSync Integration") }}</label>
                    <div class="col-sm-6">
                        <select name="widget[sync_config_id]" class="form-control input-sized input-sized-lg">
                            <option value="">-- {{ __("Disable Auto-Recognition") }} --</option>
                            @foreach($sync_configs as $cfg)
                                <option value="{{ $cfg->id }}" @if (!empty($widget_settings['sync_config_id']) && $widget_settings['sync_config_id'] == $cfg->id) selected @endif >{{ $cfg->name }}</option>
                            @endforeach
                        </select>
                        <p class="help-block">
                            {{ __("Select the CustomerSync integration configuration to use for automatically recognizing logged-in users and loading their history.") }}
                        </p>
                    </div>
                </div>

                <!-- Show Branding Checkbox -->
                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Branding") }}</label>
                    <div class="col-sm-6">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="widget[show_branding]" value="1" @if (!isset($widget_settings['show_branding']) || $widget_settings['show_branding']) checked="checked" @endif>
                                {{ __('Show "Powered by FreeScout" branding in the widget footer') }}
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Online Visitors Update Interval Dropdown -->
                <div class="form-group">
                    <label class="col-sm-2 control-label">{{ __("Online Visitors Update Interval") }}</label>
                    <div class="col-sm-6">
                        <select name="widget[visitors_poll_interval]" class="form-control input-sized input-sized-lg">
                            <option value="2" @if (!empty($widget_settings['visitors_poll_interval']) && $widget_settings['visitors_poll_interval'] == 2) selected @endif >2 {{ __("Seconds") }}</option>
                            <option value="5" @if (empty($widget_settings['visitors_poll_interval']) || $widget_settings['visitors_poll_interval'] == 5) selected @endif >5 {{ __("Seconds (Default)") }}</option>
                            <option value="10" @if (!empty($widget_settings['visitors_poll_interval']) && $widget_settings['visitors_poll_interval'] == 10) selected @endif >10 {{ __("Seconds") }}</option>
                            <option value="15" @if (!empty($widget_settings['visitors_poll_interval']) && $widget_settings['visitors_poll_interval'] == 15) selected @endif >15 {{ __("Seconds") }}</option>
                            <option value="30" @if (!empty($widget_settings['visitors_poll_interval']) && $widget_settings['visitors_poll_interval'] == 30) selected @endif >30 {{ __("Seconds") }}</option>
                            <option value="60" @if (!empty($widget_settings['visitors_poll_interval']) && $widget_settings['visitors_poll_interval'] == 60) selected @endif >60 {{ __("Seconds") }}</option>
                        </select>
                        <p class="help-block">
                            {{ __("Interval for auto-refreshing the 'Currently Online Visitors' list and dashboard counters.") }}
                        </p>
                    </div>
                </div>

                <div class="form-group">
                    <div class="col-sm-6 col-sm-offset-2">
                        <button type="submit" class="btn btn-primary" name="chat_action" value="save_widget">{{ __("Save Widget Settings") }}</button>
                    </div>
                </div>
            </div>



        </form>
    </div>
@endsection

@section('javascript')
    @parent
    chatInitSettings();
@endsection