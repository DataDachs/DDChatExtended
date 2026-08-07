/**
 * Admin Side module JavaScript for DDChatExtended.
 */

window.ddce_last_op_typing = 0;

function chatInitSettings()
{
	$(document).ready(function(){
        // Preview button
		$('#chat-show-preview').click(function(e) {
            FreeScoutW = JSON.parse($('#chat-widget-settings').val());
            var a = document.createElement('script');
            var m = document.getElementsByTagName('script')[0];
            a.async = 1;
            a.id = "freescout-w";
            a.src = $('#chat-widget-url').val();
            m.parentNode.insertBefore(a, m);

			e.preventDefault();
			$(this).fadeOut();
		});

		$('#chat-widget-form input:visible,#chat-widget-form select:visible').on('change keyup', function(e) {
			$('#chat-widget-code-wrapper').addClass('hidden');
			$('#chat-widget-save-wrapper').removeClass('hidden');
		});

		$(".chat-colorpicker").colorpicker({
            customClass: 'colorpicker-2x',
            sliders: {
                saturation: {
                    maxLeft: 200,
                    maxTop: 200
                },
                hue: {
                    maxTop: 200
                },
                alpha: {
                    maxTop: 200
                }
            }
        }).on('changeColor.colorpicker', function(event) {
            $('#chat-widget-code-wrapper').addClass('hidden');
			$('#chat-widget-save-wrapper').removeClass('hidden');
			 return true;
        }).trigger("change");
	});
}

// Conversation editor page extensions (Typing indicators & Canned Responses)
$(document).ready(function() {
    var mailboxId = $('body').attr('data-mailbox_id');
    var $editor = $('#body');

    // 0. If viewing a chat conversation, replace the default mailbox sidebar with DDChatExtended sidebar
    if ($('#conv-layout').hasClass('conv-type-chat') && mailboxId) {
        var token = $('meta[name="csrf-token"]').attr('content');
        var sidebarUrl = '';
        try {
            sidebarUrl = laroute.route('ddchatextended.sidebar.ajax', {mailbox_id: mailboxId});
        } catch (e) {
            sidebarUrl = '/ddchat/' + mailboxId + '/sidebar/ajax';
        }
        $.post(sidebarUrl, {
            _token: token
        }, function(response) {
            if (response && response.status === 'success' && response.html) {
                $('.sidebar-2col').html(response.html);
            }
        });
    }

    if (mailboxId && $editor.length > 0) {
        // Request desktop notifications permission
        if (typeof(Notification) !== "undefined" && Notification.permission === "default") {
            Notification.requestPermission();
        }

        // 1. Send operator typing indicator to server on typing
        $editor.on('keyup input', function() {
            var match = window.location.pathname.match(/conversations\/view\/(\d+)/);
            if (match && match[1]) {
                var convId = match[1];
                var now = Date.now();
                if (now - window.ddce_last_op_typing > 3000) {
                    window.ddce_last_op_typing = now;
                    var token = $('meta[name="csrf-token"]').attr('content');
                    var operatorStatusUrl = '';
                    try {
                        operatorStatusUrl = laroute.route('ddchatextended.operator_status');
                    } catch (e) {
                        operatorStatusUrl = '/ddchat/operator-status';
                    }
                    $.post(operatorStatusUrl, {
                        _token: token,
                        conversation_id: convId
                    });
                }
            }
        });

        // 2. Fetch and append Canned Responses dropdown to reply editor bottom toolbar
        var token = $('meta[name="csrf-token"]').attr('content');
        var liveViewAjaxUrl = '';
        try {
            liveViewAjaxUrl = laroute.route('ddchatextended.live_view.ajax', {mailbox_id: mailboxId});
        } catch (e) {
            liveViewAjaxUrl = '/ddchat/' + mailboxId + '/live-view/ajax';
        }
        $.post(liveViewAjaxUrl, {
            _token: token,
            action: 'get_canned_responses'
        }, function(response) {
            if (response && response.status === 'success' && response.canned_responses && response.canned_responses.length > 0) {
                var dropdownHtml = 
                    '<div class="btn-group dropup" style="margin-left: 10px; display: inline-block;" id="ddce-quick-replies-dropdown">' +
                        '<button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">' +
                            '<i class="glyphicon glyphicon-flash"></i> Quick Replies <span class="caret"></span>' +
                        '</button>' +
                        '<ul class="dropdown-menu" id="ddce-quick-replies-list" style="max-height: 250px; overflow-y: auto; text-align: left;"></ul>' +
                    '</div>';

                var $dropdown = $(dropdownHtml);
                
                response.canned_responses.forEach(function(rep) {
                    var summary = rep.body.length > 40 ? rep.body.substring(0, 40) + '...' : rep.body;
                    var $li = $('<li><a href="#" class="ddce-canned-item" style="padding: 5px 15px;" data-body="' + rep.body.replace(/"/g, '&quot;') + '">' +
                        '<strong>' + rep.title + '</strong>: <span class="text-muted">' + summary + '</span>' +
                        '</a></li>');
                    $dropdown.find('#ddce-quick-replies-list').append($li);
                });

                // Insert into toolbar
                $('.btn-group-send').before($dropdown);
            }
        });

        // 3. Handle canned response selection click
        $(document).on('click', '.ddce-canned-item', function(e) {
            e.preventDefault();
            var text = $(this).data('body');
            var currentVal = $editor.val();
            
            // Insert at cursor position or append
            var cursorPos = $editor.prop('selectionStart');
            var textBefore = currentVal.substring(0, cursorPos);
            var textAfter = currentVal.substring($editor.prop('selectionEnd'));
            
            $editor.val(textBefore + text + textAfter).focus();
            
            // Update cursor position
            var newCursorPos = cursorPos + text.length;
            $editor.prop('selectionStart', newCursorPos);
            $editor.prop('selectionEnd', newCursorPos);
        });
    }

    // 4. Operator status button click handler (sidebar & dashboard)
    $(document).on('click', '.ddce-status-btn, #status-online-btn, #status-away-btn, #status-offline-btn', function(e) {
        var status = $(this).attr('data-status');
        if (!status) {
            status = $(this).find('input[name="operator_status"]').val() || $(this).val();
        }
        if (!status) return;

        if (typeof(localStorage) !== "undefined") {
            localStorage.setItem('ddce_operator_status', status);
        }

        // Update UI active styles
        $('.ddce-status-btn').removeClass('active btn-success btn-warning btn-danger').addClass('btn-default');
        $('.ddce-status-btn[data-status="' + status + '"]').addClass('active');
        if (status === 'online') $('.ddce-status-btn[data-status="online"]').addClass('btn-success');
        if (status === 'away') $('.ddce-status-btn[data-status="away"]').addClass('btn-warning');
        if (status === 'offline') $('.ddce-status-btn[data-status="offline"]').addClass('btn-danger');

        var token = $('meta[name="csrf-token"]').attr('content');
        var operatorStatusUrl = '';
        try {
            operatorStatusUrl = laroute.route('ddchatextended.operator_status');
        } catch (err) {
            operatorStatusUrl = '/ddchat/operator-status';
        }

        $.post(operatorStatusUrl, {
            _token: token,
            status: status
        });
    });

    // 5. Global operator presence background heartbeat
    setInterval(function() {
        if (typeof(localStorage) !== "undefined") {
            var opStatus = localStorage.getItem('ddce_operator_status');
            if (opStatus) {
                var token = $('meta[name="csrf-token"]').attr('content');
                if (token) {
                    var operatorStatusUrl = '';
                    try {
                        operatorStatusUrl = laroute.route('ddchatextended.operator_status');
                    } catch (e) {
                        operatorStatusUrl = '/ddchat/operator-status';
                    }
                    $.post(operatorStatusUrl, {
                        _token: token,
                        status: opStatus
                    });
                }
            }
        }
    }, 45000);

    // 6. Operator Sound Volume Slider Initialization & Handlers
    var storedOpVol = localStorage.getItem('ddce_operator_sound_volume');
    if (storedOpVol === null || storedOpVol === undefined) {
        storedOpVol = 0.8;
    }
    var opPct = Math.round(parseFloat(storedOpVol) * 100);
    $('#ddce-op-vol-slider').val(opPct);
    $('#ddce-op-vol-val').text(opPct + '%');
    if (opPct === 0) {
        $('#ddce-op-vol-icon').removeClass('glyphicon-volume-up').addClass('glyphicon-volume-off');
    } else {
        $('#ddce-op-vol-icon').removeClass('glyphicon-volume-off').addClass('glyphicon-volume-up');
    }

    $(document).on('input change', '#ddce-op-vol-slider', function() {
        var val = parseInt($(this).val());
        $('#ddce-op-vol-val').text(val + '%');
        localStorage.setItem('ddce_operator_sound_volume', (val / 100).toString());
        if (val === 0) {
            $('#ddce-op-vol-icon').removeClass('glyphicon-volume-up').addClass('glyphicon-volume-off');
        } else {
            $('#ddce-op-vol-icon').removeClass('glyphicon-volume-off').addClass('glyphicon-volume-up');
        }
    });

    $(document).on('click', '#ddce-op-vol-test', function(e) {
        e.preventDefault();
        window.ddcePlayOperatorSound();
    });

    // 7. Continuous Ringing Checkbox Handler
    var isContinuousRingEnabled = localStorage.getItem('ddce_operator_ring_continuously') === 'true';
    $('#ddce-op-continuous-ring').prop('checked', isContinuousRingEnabled);

    $(document).on('change', '#ddce-op-continuous-ring', function() {
        var isChecked = $(this).is(':checked');
        localStorage.setItem('ddce_operator_ring_continuously', isChecked ? 'true' : 'false');
        if (!isChecked) {
            window.stopContinuousRinging();
        } else {
            // Check if there are unread active chats
            var unreadAttr = $('#ddce-chat-badge').attr('data-unread-count');
            var unreadCount = (typeof(unreadAttr) !== "undefined") ? parseInt(unreadAttr) : (parseInt($('#ddce-chat-badge').text()) || 0);
            if (unreadCount > 0 && !window.location.href.includes('/conversation/')) {
                window.startContinuousRinging();
            } else {
                window.stopContinuousRinging();
            }
        }
    });

    // Trigger continuous ringer if unread active chats > 0 and not viewing a conversation
    var unreadAttr = $('#ddce-chat-badge').attr('data-unread-count');
    var unreadCount = (typeof(unreadAttr) !== "undefined") ? parseInt(unreadAttr) : (parseInt($('#ddce-chat-badge').text()) || 0);
    if (unreadCount > 0 && !window.location.href.includes('/conversation/')) {
        window.startContinuousRinging();
    } else {
        window.stopContinuousRinging();
    }
});

var continuousRingerAudio = null;

window.startContinuousRinging = function(force) {
    var enabled = localStorage.getItem('ddce_operator_ring_continuously') === 'true';
    if (!enabled) return;

    if (!force) {
        var unreadAttr = $('#ddce-chat-badge').attr('data-unread-count');
        var unreadCount = (typeof(unreadAttr) !== "undefined") ? parseInt(unreadAttr) : (parseInt($('#ddce-chat-badge').text()) || 0);
        if (unreadCount <= 0 && !window.location.href.includes('/conversation/')) {
            window.stopContinuousRinging();
            return;
        }
    }

    if (!continuousRingerAudio) {
        var vol = localStorage.getItem('ddce_operator_sound_volume');
        if (vol === null || vol === undefined) vol = 0.8;
        vol = parseFloat(vol);
        if (vol <= 0) return;

        continuousRingerAudio = new Audio('/modules/ddchatextended/audio/sound_notification.mp3');
        continuousRingerAudio.loop = true;
        continuousRingerAudio.volume = Math.max(0, Math.min(1, vol));
        continuousRingerAudio.play().catch(function(e) {});
    }
};

window.stopContinuousRinging = function() {
    if (continuousRingerAudio) {
        continuousRingerAudio.pause();
        continuousRingerAudio.currentTime = 0;
        continuousRingerAudio = null;
    }
};

window.ddcePlayOperatorSound = function() {
    var vol = localStorage.getItem('ddce_operator_sound_volume');
    if (vol === null || vol === undefined) vol = 0.8;
    vol = parseFloat(vol);
    if (vol <= 0) return;
    var soundUrl = '/modules/ddchatextended/audio/sound_notification.mp3';
    var audio = new Audio(soundUrl);
    audio.volume = Math.max(0, Math.min(1, vol));
    audio.play().catch(function(e) {});
};