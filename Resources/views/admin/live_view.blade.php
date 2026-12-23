@extends('layouts.app')

@section('title_full', __('Live Visitor Tracking') . ' - ' . $mailbox->name)

@section('sidebar')
    @include('partials/sidebar_menu_toggle')
    @include('ddchatextended::admin/partials/sidebar')
@endsection

@section('content')
    <div class="section-heading">
        {{ __('Live Visitor Tracking') }}
    </div>

    <!-- Active Visitors Table -->
    <div class="panel panel-default margin-top">
        <div class="panel-heading">
            <h3 class="panel-title">{{ __('Currently Online Visitors') }}</h3>
        </div>
        <div class="panel-body" style="padding: 0;">
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="visitors-table" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th style="padding-left: 15px; width: 40px;"></th>
                            <th>{{ __('Visitor') }}</th>
                            @if (!empty($is_all_mailboxes))
                                <th>{{ __('Mailbox') }}</th>
                            @endif
                            <th>{{ __('Location') }}</th>
                            <th>{{ __('Current Page') }}</th>
                            <th>{{ __('Breadcrumbs Path') }}</th>
                            <th>{{ __('Duration') }}</th>
                            <th>{{ __('Referrer') }}</th>
                            <th style="text-align: right; padding-right: 15px; width: 120px;">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody id="visitors-list">
                        <tr>
                            <td colspan="{{ !empty($is_all_mailboxes) ? 9 : 8 }}" class="text-center text-muted" style="padding: 40px;">
                                <img src="{{ asset('/img/loader-tiny.gif') }}" /> &nbsp;{{ __('Loading online visitors') }}...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Proactive Invite Modal -->
    <div class="modal fade" id="invite-modal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">{{ __('Initiate Chat / Proactive Invitation') }}</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="invite-visitor-id" />
                    <div class="form-group">
                        <label for="invite-message"><strong>{{ __('Invitation Message') }}</strong></label>
                        <textarea class="form-control" id="invite-message" rows="4" placeholder="{{ __('Type your welcome greeting message here') }}..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="button" class="btn btn-primary" id="send-invite-btn">{{ __('Send Invite') }}</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    @parent
    $(document).ready(function() {
        var $visitorsList = $('#visitors-list');
        var isAllMailboxes = {{ !empty($is_all_mailboxes) ? 'true' : 'false' }};
        var tableColspan = isAllMailboxes ? 9 : 8;

        function extractHost(url) {
            try {
                return new URL(url).hostname || '';
            } catch (e) {
                return '';
            }
        }

        // Flag Emojis map for major countries
        var flags = {
            'DE': '🇩🇪', 'AT': '🇦🇹', 'CH': '🇨🇭', 'US': '🇺🇸', 'GB': '🇬🇧', 
            'FR': '🇫🇷', 'ES': '🇪🇸', 'IT': '🇮🇹', 'NL': '🇳🇱', 'BE': '🇧🇪',
            'PL': '🇵🇱', 'DK': '🇩🇰', 'SE': '🇸🇪', 'NO': '🇳🇴', 'FI': '🇫🇮'
        };

        function escapeHtml(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function safeUrl(value) {
            var str = String(value == null ? '' : value).trim();
            if (/^https?:\/\//i.test(str)) {
                return escapeHtml(str);
            }
            return '#';
        }

        function loadVisitors() {
            $.post("{{ route('ddchatextended.live_view.ajax', ['mailbox_id' => $mailbox->id]) }}", {
                _token: "{{ csrf_token() }}",
                action: 'get_visitors'
            }, function(response) {
                if (response && response.status === 'success') {
                    var visitors = response.visitors;
                    
                    // Update badges
                    var visitors_count = visitors ? visitors.length : 0;
                    $('#ddce-visitor-badge').text(visitors_count).toggle(visitors_count > 0);

                    if (visitors_count === 0) {
                        $visitorsList.html('<tr><td colspan="' + tableColspan + '" class="text-center text-muted" style="padding: 40px;">' +
                            '{{ __("No active website visitors currently online") }}' +
                            '</td></tr>');
                        return;
                    }

                    var html = '';
                    visitors.forEach(function(v) {
                        // Status icon (green for active, orange if typing, gray if idle)
                        var statusIcon = '<span class="glyphicon glyphicon-record text-success" title="Active"></span>';
                        if (v.is_typing) {
                            statusIcon = '<img src="{{ asset("/img/loader-tiny.gif") }}" title="Typing..." />';
                        } else if (v.idle_since) {
                            statusIcon = '<span class="glyphicon glyphicon-record text-muted" title="Idle"></span>';
                        }

                        // Visitor info (recognized vs anonymous)
                        var visitorIdStr = (v.id || '').toString();
                        var visitorName = 'Anonymous #' + escapeHtml(visitorIdStr ? visitorIdStr.substring(0, 6) : 'Visitor');
                        var visitorEmail = '';
                        if (v.customer_name) {
                            visitorName = '<strong>' + escapeHtml(v.customer_name) + '</strong>';
                        }
                        if (v.customer_email) {
                            visitorEmail = '<div class="text-muted small">' + escapeHtml(v.customer_email) + '</div>';
                        }

                        // Flag emoji / Location
                        var flag = flags[v.country] || '🏳️';
                        var location = flag + ' ' + escapeHtml(v.city ? v.city : v.country);

                        // Current page link
                        var pageTitle = escapeHtml(v.title || v.url);
                        var pageUrl = safeUrl(v.url);
                        var current_page = '<a href="' + pageUrl + '" target="_blank" rel="noopener noreferrer" title="' + pageTitle + '" style="max-width: 250px; display: inline-block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;">' + pageTitle + '</a>';

                        // Breadcrumbs navigation path
                        var breadcrumbs = '';
                        if (v.pages && v.pages.length) {
                            var trail = [];
                            v.pages.forEach(function(p) {
                                trail.push(p.title || p.url);
                            });
                            var trailString = escapeHtml(trail.join(' → '));
                            breadcrumbs = '<span class="text-muted" style="max-width: 220px; display: inline-block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;" title="' + trailString + '">' + trailString + '</span>';
                        }

                        // Invite Action Button status
                        var actionBtn = '';
                        if (v.invite_status === 'invited') {
                            actionBtn = '<button class="btn btn-default btn-xs disabled" disabled><i class="glyphicon glyphicon-time"></i> ' + '{{ __("Invited") }}' + '</button>';
                        } else {
                            actionBtn = '<button class="btn btn-primary btn-xs invite-btn" data-id="' + escapeHtml(v.id) + '" data-name="' + escapeHtml(v.customer_name || 'Visitor') + '"><i class="glyphicon glyphicon-send"></i> ' + '{{ __("Invite") }}' + '</button>';
                        }

                        var referrerHtml = '-';
                        if (v.referrer && v.referrer !== '-') {
                            var refText = escapeHtml(v.referrer);
                            referrerHtml = '<a href="' + safeUrl(v.referrer) + '" target="_blank" rel="noopener noreferrer" title="' + refText + '" style="max-width: 250px; display: inline-block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle;">' + refText + '</a>';
                        }

                        var mailboxColHtml = '';
                        if (isAllMailboxes) {
                            var mbName = (v.mailbox_name || '-').toString();
                            var host = extractHost(v.url || '');
                            var hostHtml = '';
                            if (host && host.toLowerCase() !== mbName.toLowerCase()) {
                                hostHtml = '<div class="text-muted small">' + escapeHtml(host) + '</div>';
                            }
                            mailboxColHtml = '<td><span class="label label-info" style="font-weight: normal; font-size: 11px;">' + escapeHtml(mbName) + '</span>' + hostHtml + '</td>';
                        }

                        html += '<tr>' +
                            '<td style="padding-left: 15px;">' + statusIcon + '</td>' +
                            '<td>' + visitorName + visitorEmail + '</td>' +
                            mailboxColHtml +
                            '<td>' + location + '</td>' +
                            '<td>' + current_page + '</td>' +
                            '<td>' + breadcrumbs + '</td>' +
                            '<td>' + escapeHtml(v.duration_friendly) + '</td>' +
                            '<td class="small">' + referrerHtml + '</td>' +
                            '<td style="text-align: right; padding-right: 15px;">' + actionBtn + '</td>' +
                            '</tr>';
                    });

                    $visitorsList.html(html);
                }
            });
        }

        // Initial load
        loadVisitors();

        // Poll list dynamically based on setting (defaults to 5 seconds)
        setInterval(loadVisitors, {{ (!empty($widget_settings['visitors_poll_interval']) ? (int)$widget_settings['visitors_poll_interval'] : 5) * 1000 }});

        // Invite trigger button modal
        $(document).on('click', '.invite-btn', function() {
            var visitorId = $(this).data('id');
            var visitorName = $(this).data('name');
            
            $('#invite-visitor-id').val(visitorId);
            $('#invite-message').val('Hello! How can I assist you today?');
            $('#invite-modal').modal('show');
        });

        // Stuck Bootstrap backdrop prevention & body reset
        $('#invite-modal').on('hidden.bs.modal', function () {
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open');
        });

        // Submit proactive invitation
        $('#send-invite-btn').click(function() {
            var $btn = $(this);
            var visitorId = $('#invite-visitor-id').val();
            var message = $('#invite-message').val();

            if (!message.trim()) {
                $('#invite-message').focus();
                return;
            }

            $btn.prop('disabled', true).text('{{ __("Sending...") }}');

            $.post("{{ route('ddchatextended.live_view.ajax', ['mailbox_id' => $mailbox->id]) }}", {
                _token: "{{ csrf_token() }}",
                action: 'invite',
                visitor_id: visitorId,
                message: message
            })
            .done(function(response) {
                if (response && response.status === 'success') {
                    $('#invite-modal').modal('hide');
                    loadVisitors();
                } else {
                    alert(response.msg || 'Failed to send invitation');
                }
            })
            .fail(function(xhr) {
                alert('Error sending invitation: ' + (xhr.statusText || 'Unknown error'));
            })
            .always(function() {
                $btn.prop('disabled', false).text('{{ __("Send Invitation") }}');
            });
        });
    });
@endsection
