@extends('layouts.app')

@section('title_full', __('Widget Code') . ' - ' . $mailbox->name)

@section('sidebar')
    @include('partials/sidebar_menu_toggle')
    @include('ddchatextended::admin/partials/sidebar')
@endsection

@section('content')
    <div class="section-heading">
        {{ __('Chat Widget Embedding Code') }}
    </div>

    <div class="col-xs-12 margin-top">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title">{{ __('Integration Code Snippets') }}</h3>
            </div>
            <div class="panel-body">
                <p class="text-muted">{{ __('Embed the live chat widget or silent tracking script on your website using one of the options below.') }}</p>

                <ul class="nav nav-tabs" role="tablist">
                    <li role="presentation" class="active"><a href="#tab-standard" aria-controls="tab-standard" role="tab" data-toggle="tab">{{ __('Standard Chat (Bubble)') }}</a></li>
                    <li role="presentation"><a href="#tab-silent" aria-controls="tab-silent" role="tab" data-toggle="tab">{{ __('Silent Tracking (No Bubble)') }}</a></li>
                </ul>

                <div class="tab-content style-tab-content" style="padding-top: 15px;">
                    <!-- Standard Code -->
                    <div role="tabpanel" class="tab-pane active" id="tab-standard">
                        <p class="text-muted">{{ __('Copy and paste this Javascript code block just before the closing </body> tag of your website to display the live chat widget:') }}</p>
                        <pre class="well" style="max-height: 250px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">&lt;!-- FreeScout DDChatExtended BEGIN --&gt;
    &lt;script&gt;var FreeScoutW={s:{id:&quot;{{ $widget_settings['id'] ?? '' }}&quot;,color:&quot;{{ $widget_settings['color'] ?? '#0068bd' }}&quot;,position:&quot;{{ $widget_settings['position'] ?? 'br' }}&quot;}};(function(d,e,s){if(d.getElementById(&quot;freescout-w&quot;))return;a=d.createElement(e);m=d.getElementsByTagName(e)[0];a.async=1;a.id=&quot;freescout-w&quot;;a.src=s;m.parentNode.insertBefore(a, m)})(document,&quot;script&quot;,&quot;{{ \Modules\DDChatExtended\Providers\DDChatExtendedServiceProvider::getWidgetScriptUrl($mailbox->id, true) }}&quot;);&lt;/script&gt;
    &lt;!-- FreeScout DDChatExtended END --&gt;</pre>
                    </div>

                    <!-- Silent Tracking Code -->
                    <div role="tabpanel" class="tab-pane" id="tab-silent">
                        <p class="text-muted">
                            {{ __('Copy and paste this Javascript code block just before the closing </body> tag of your website to track visitors silently (hides the chat bubble entirely):') }}</p>
                        <pre class="well" style="max-height: 250px; overflow-y: auto; white-space: pre-wrap; word-wrap: break-word;">&lt;!-- FreeScout DDChatExtended Silent Tracking BEGIN --&gt;
    &lt;script&gt;var FreeScoutW={s:{id:&quot;{{ $widget_settings['id'] ?? '' }}&quot;,silent_tracking:true}};(function(d,e,s){if(d.getElementById(&quot;freescout-w&quot;))return;a=d.createElement(e);m=d.getElementsByTagName(e)[0];a.async=1;a.id=&quot;freescout-w&quot;;a.src=s;m.parentNode.insertBefore(a, m)})(document,&quot;script&quot;,&quot;{{ \Modules\DDChatExtended\Providers\DDChatExtendedServiceProvider::getWidgetScriptUrl($mailbox->id, true) }}&quot;);&lt;/script&gt;
    &lt;!-- FreeScout DDChatExtended Silent Tracking END --&gt;</pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
    </div>
@endsection