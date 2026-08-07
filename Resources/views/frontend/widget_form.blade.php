@extends('ddchatextended::frontend.layouts.widget_form')

@php
	$chat_name = !empty($widget_settings['custom_name']) ? $widget_settings['custom_name'] : (!empty($mailbox->name) ? $mailbox->name : __('us'));
@endphp
@section('title', __('Chat with :name', ['name' => $chat_name]))

@section('body_attrs')@parent data-mailbox_id_encoded="{{ $mailbox_id_encoded ?? request()->route('mailbox_id') ?? request()->input('id') }}" data-is_widget="1"@endsection

@section('content')
	<div id="chatw-form-wrapper">
		@if ($is_offline)
			@include('ddchatextended::frontend/partials/offline_form')
		@else
			@include('ddchatextended::frontend/partials/submit_form', ['submit_btn_attrs' => (Request::get('color') ? 'style="background-color: '.Request::get('color').'; border-color: '.Request::get('color').'"': '')])
		@endif
	</div>
@endsection

@section('chat_javascript')
	@parent
	var chat_default_user_photo = '{{ asset('/img/default-avatar.png') }}';
	var chat_loader_tiny = '{{ asset('/img/loader-tiny.gif') }}';
	var chat_msg_not_delivered = '{{ __('Not delivered') }}';
	var chat_msg_attachment = '{{ __('Attachment') }}';
	var chat_msg_info_trigger = '{{ __('Please update your info') }}';
	var chat_msg_info_title = '{{ __('Edit Your Info') }}';
	var chat_msg_save = '{{ __('Save') }}';
	var chat_msg_optional = '{{ __('(optional)') }}';
	var chat_msg_agent_is_typing = '{{ __('Agent is typing...') }}';
	var chat_msg_delivered = '{{ __('Delivered') }}';
	var chat_msg_read = '{{ __('Read') }}';
	var chat_msg_welcome_title = '{{ __('Welcome to Support!') }}';
	var chat_msg_welcome_text = '{{ __("Welcome! Feel free to ask your questions. You are chatting with real humans here, no bots!") }}';
	var chat_sound_notification = '{{ asset(\Module::getPublicPath(DDCHATEXTENDED_MODULE).'/audio/sound_notification.mp3') }}';
	@if (!empty($mailbox) && !empty($mailbox->id))
		var default_settings = {!! json_encode(\Modules\DDChatExtended\Providers\DDChatExtendedServiceProvider::getWidgetSettings($mailbox->id)) !!};
	@endif
@endsection