<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @if (\Helper::isLocaleRtl()) dir="rtl" @endif>
	<head>
	    <meta charset="utf-8">
	    <meta http-equiv="X-UA-Compatible" content="IE=edge">
	    <meta name="viewport" content="width=device-width, initial-scale=1">

	    <!-- CSRF Token -->
	    <meta name="csrf-token" content="{{ csrf_token() }}">
	    {!! \Helper::cspMetaTag(['allow_embedding' => true]) !!}

	    <meta name="robots" content="noindex, nofollow">
	    <meta name="referrer" content="same-origin">
	    @php
	        $widget_settings = $widget_settings ?? \Modules\DDChatExtended\Providers\DDChatExtendedServiceProvider::getWidgetSettings($mailbox->id ?? 0);
	        $chat_name = !empty($widget_settings['custom_name']) ? $widget_settings['custom_name'] : (!empty($mailbox->name) ? $mailbox->name : __('us'));
	    @endphp
	    <title>{{ __('Chat with :name', ['name' => $chat_name]) }}</title>

	    <base target="_blank">
	    @php
	        try {
	            $chatw_styles = array(
	                '/css/bootstrap.css', 
	                \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/css/style.css', 
	                \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/css/widget_form.css'
	            );
	            if (\Helper::isLocaleRtl()) {
	                $chatw_styles[] = '/css/bootstrap-rtl.css';
	                $chatw_styles[] = \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/css/widget_form-rtl.css';
	            }
	    @endphp
	    {!! Minify::stylesheet(\Eventy::filter('stylesheets', $chatw_styles)) !!}
	    @php
	        } catch (\Exception $e) {
	            \Helper::logException($e);
	        }
	    @endphp

        <style>
            /* Custom adjustments for popup mode */
            @if ($mode === 'popup')
                body {
                    margin: 0;
                    padding: 0;
                    background-color: #ffffff;
                }
                #chatw-header {
                    position: static;
                    border-radius: 0;
                }
                #chatw-content {
                    margin-top: 0;
                    height: calc(100vh - 44px);
                }
                #chat-threads {
                    height: calc(100vh - 140px);
                }
            @endif
        </style>
	</head>
    <body class="@if (\Helper::isLocaleRtl()) rtl @endif" @yield('body_attrs')>
    	@php
    		$chatw_color = \Modules\DDChatExtended\Providers\DDChatExtendedServiceProvider::sanitizeColor(Request::get('color'));
    		$chatw_back_url = \Modules\DDChatExtended\Providers\DDChatExtendedServiceProvider::sanitizeBackUrl(Request::get('back_url'));
    	@endphp
    	<div id="chatw-header" @if ($chatw_color) style="background-color: {{ $chatw_color }}" @endif>
    		@if ($chatw_back_url)
	    	    <a href="{{ $chatw_back_url }}" id="chatw-back">
	    			<i class="glyphicon glyphicon-chevron-left"></i>
	    		</a>
	    	@endif
    		@yield('title')
            
            @if ($mode === 'popup')
                <div id="chatw-close-window" onclick="window.close();" style="cursor: pointer; float: right; width: 28px; height: 28px; text-align: center; padding-top: 2px;" title="{{ __('Close Window') }}">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M13 1L1 13M1 1L13 13" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
            @else
                <div id="chatw-popout-window" style="cursor: pointer; float: right; width: 28px; height: 28px; text-align: center; padding-top: 2px; margin-left: 10px;" title="{{ __('Open in New Window') }}">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
                </div>
                <div id="chatw-minimize" style="float: right;">
                    <svg width="16" height="16" viewBox="0 0 16 16"><path stroke="white" stroke-linecap="round" stroke-width="2" d="M3 8h10"></path></svg>
                </div>
            @endif
	    </div>

        <div id="chatw-content">
            @yield('content')
        </div>

	    {{-- Scripts --}}
	    @php
	        try {
	    @endphp
	    {!! Minify::javascript(['/js/jquery.js', '/js/bootstrap.js', '/js/lang.js', '/js/builds/vars.js', '/js/laroute.js', \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/js/laroute.js', \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/js/widget_form.js', '/js/main.js']) !!}
	    @php
	        } catch (\Exception $e) {
	            if (strstr($e->getMessage(), 'vars.js')) {
	                \Artisan::call('freescout:generate-vars');
	            }
	            \Helper::logException($e);
	        }
	    @endphp
	    <script type="text/javascript" {!! \Helper::cspNonceAttr() !!}>
	        @yield('chat_javascript')
	    </script>
    </body>
</html>
