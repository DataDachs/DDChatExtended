/**
 * Widget form JavaScript for DDChatExtended.
 */

var chat_threads = false;
var chat_conversation_id = '';
var chat_customer_id = '';
var chat_thread_id = '';

var chat_thread_status_ok = 1;
var chat_thread_status_error = 2;

var chat_thread_person_customer = 1;
var chat_thread_person_user = 2;

var chat_slow_polling = true;
var chat_poll_timer = null;
var chat_last_typing_sent = 0;
var chat_visitor_id = '';

// Check localStorage for visitor ID
if (typeof(localStorage) !== "undefined") {
    chat_visitor_id = localStorage.getItem('ddce_visitor_id') || '';
}

$(document).ready(function(){

	chatLoad();

	$('#chat-send-btn, #chat-send-trigger').click(function(e){
		e.preventDefault();
		chatDoSubmit($('#chat-message'));
	});

	$('#chat-message').on('keydown', function(e){
	    var keycode = (e.keyCode ? e.keyCode : e.which);

        // Send typing indicator
        var now = Date.now();
        if (now - chat_last_typing_sent > 3000) {
            chat_last_typing_sent = now;
            chatSendTypingIndicator();
        }

	    if (keycode == 13 || keycode == 10) {
            var enterToSend = true;
            if (typeof(default_settings) !== "undefined" && typeof(default_settings.enter_to_send) !== "undefined") {
                enterToSend = (default_settings.enter_to_send == '1');
            }

            if (enterToSend) {
                if (e.shiftKey) {
                    return;
                }
                e.preventDefault();
                chatDoSubmit($(this));
            } else {
                if (e.ctrlKey || e.metaKey) {
                    e.preventDefault();
                    chatDoSubmit($(this));
                }
            }
		}
	});

	$(document).on('click', '.chatw-emoji-item', function(e) {
		e.preventDefault();
		var emoji = $(this).text();
		var $editor = $('#chat-message');
		var cursorPos = $editor.prop('selectionStart') || 0;
		var currentVal = $editor.val();
		var textBefore = currentVal.substring(0, cursorPos);
		var textAfter = currentVal.substring($editor.prop('selectionEnd') || 0);

		$editor.val(textBefore + emoji + textAfter).focus();
		var newPos = cursorPos + emoji.length;
		$editor.prop('selectionStart', newPos);
		$editor.prop('selectionEnd', newPos);

		$(this).closest('.dropup').removeClass('open');
	});

	// Volume Slider Initialization & Event Handler
	var storedVol = chatStorageGet('chat_sound_volume');
	if (storedVol === '' || storedVol === null || typeof(storedVol) == "undefined") {
		storedVol = 0.8;
	}
	var pct = Math.round(parseFloat(storedVol) * 100);
	$('#chatw-volume-slider').val(pct);
	$('#chatw-volume-val').text(pct + '%');
	if (pct === 0) {
		$('#chat-volume-trigger').removeClass('glyphicon-volume-up').addClass('glyphicon-volume-off');
	} else {
		$('#chat-volume-trigger').removeClass('glyphicon-volume-off').addClass('glyphicon-volume-up');
	}

	$(document).on('input change', '#chatw-volume-slider', function() {
		var val = parseInt($(this).val());
		$('#chatw-volume-val').text(val + '%');
		chatStorageSet('chat_sound_volume', (val / 100).toString());
		if (val === 0) {
			$('#chat-volume-trigger').removeClass('glyphicon-volume-up').addClass('glyphicon-volume-off');
		} else {
			$('#chat-volume-trigger').removeClass('glyphicon-volume-off').addClass('glyphicon-volume-up');
		}
	});

	$('#chat-send-trigger').click(function() {
		chatDoSubmit($('#chat-message'));
	});

	// Attachments
	$('#chat-attachment-trigger').click(function() {
		var element = document.createElement('div');
		element.innerHTML = '<input type="file" multiple>';
		var fileInput = element.firstChild;

		fileInput.addEventListener('change', function() {
			if (fileInput.files) {
				chatAddAttachments(fileInput.files);
		    }
		});

		fileInput.click();
	});

	$('#chatw-minimize').click(function(e) {
		chatMinimize();
		e.preventDefault();
	});

    // Popout to new window
    $('#chatw-popout-window').click(function(e) {
        if (typeof(window.parent) != "undefined") {
            window.parent.postMessage('fsw.popout', '*');
        }
        e.preventDefault();
    });

	$('#chat-my-info').click(function(e) {
		chatShowInfoModal();
		e.preventDefault();
	});

    // Email transcript action
    $('#chat-email-transcript').click(function(e) {
        e.preventDefault();
        if (!chat_conversation_id) {
            alert(Lang.get("messages.error_occurred") || "No chat history to email.");
            return;
        }
        var email = prompt("Enter your email address to receive the transcript:");
        if (email && email.trim() !== '') {
            fsAjax({
                action: 'send_transcript',
                conversation_id: chat_conversation_id,
                email: email
            }, laroute.route('ddchatextended.ajax'), function(response) {
                if (response && response.status === 'success') {
                    alert("Transcript has been emailed successfully!");
                } else {
                    alert("Failed to send transcript. Please check the email address.");
                }
            }, true);
        }
    });

    // Offline Form submission
    $('#chat-offline-form').submit(function(e) {
        e.preventDefault();
        var name = $('#offline-name').val();
        var email = $('#offline-email').val();
        var body = $('#offline-message').val();
        var button = $('#offline-submit-btn');

        button.attr('disabled', 'disabled').text('Sending...');

        var data = new FormData();
        data.append("action", 'submit');
        data.append("mailbox_id_encoded", getGlobalAttr('mailbox_id_encoded'));
        data.append("body", body);
        data.append("visitor_name", name);
        data.append("visitor_email", email);
        data.append("visitor_id", chat_visitor_id);

        fsAjax(data, laroute.route('ddchatextended.ajax'), function(response) {
            if (response && response.status === 'success') {
                $('#chat-offline-form').hide();
                $('#offline-success-msg').show();
            } else {
                alert(response.msg || "Failed to send message. Please try again.");
                button.removeAttr('disabled').text('Send Message');
            }
        }, true, function() {
            alert("Error sending message.");
            button.removeAttr('disabled').text('Send Message');
        }, {
            data: data,
            cache: false,
            contentType: false,
            processData: false
        });
    });

	chatListenForEvent('fsw.onshow', function() {
		chatRequireVisitorInfo();
		chatScrollDown();
	});

    // Listen to parent proactive invite postMessage
    window.addEventListener('message', function(event) {
        try {
            var data = JSON.parse(event.data);
            if (data && data.event === 'ddce.show_invite') {
                var threads = chatGetThreads();
                // Show invite only if there are no messages in history yet
                if (threads.length === 0) {
                    // Inform server that invite is accepted/seen
                    fsAjax({
                        action: 'accept_invite',
                        visitor_id: data.visitor_id
                    }, laroute.route('ddchatextended.ajax'), function() {}, true);

                    // Add operator's greeting to view
                    chatAddUserThread(data.message, chat_thread_status_ok, 'invite_greeting', data.operator_name, chat_default_user_photo);
                }
            }
        } catch(e) {}
    });

	// ESC key
	chatBindKey(27, function() {
		chatMinimize();
	});
});

function chatBindKey(key, callback)
{
	$(document).on('keyup', function(e) {
		if (e.which == key) {
			callback();
		}
	});
}

function chatMinimize()
{
    if (typeof(window.parent) != "undefined") {
        window.parent.postMessage('fsw.minimize', '*');
    }
}

function chatGetRequiredFields()
{
	var require_str = getQueryParam('require');
	if (require_str) {
		if (typeof(require_str) == "string") {
			return require_str.split(',');
		} else {
			return require_str;
		}
	} else {
		if (typeof(default_settings) != "undefined" && typeof(default_settings.require) != "undefined") {
			return default_settings.require;
		} else {
			return [];
		}
	}
}

function chatRequireVisitorInfo()
{
	var require = chatGetRequiredFields();
	if (typeof(default_settings) != "undefined" && typeof(default_settings.require) != "undefined") {
		require = default_settings.require;
	}

	if (!require.length) {
		return;
	}
	
	var name = chatStorageGet('chat_customer_name');
	var email = chatStorageGet('chat_customer_email');
	var phone = chatStorageGet('chat_customer_phone');

	if (!name && chatGetSetting('visitor_name')) {
		name = chatGetSetting('visitor_name');
	}
	if (!email && chatGetSetting('visitor_email')) {
		email = chatGetSetting('visitor_email');
	}
	if (!phone && chatGetSetting('visitor_phone')) {
		phone = chatGetSetting('visitor_phone');
	}
	
	if ((require.indexOf('name') != -1 && !name)
		|| (require.indexOf('email') != -1 && !email)
		|| (require.indexOf('phone') != -1 && !phone)
	) {
		chatShowInfoModal(true);
	}
}

function chatListenForEvent(event_name, callback) {
    window.addEventListener("message", function(event) {
        if (typeof(event.data) != "undefined" && event.data == event_name)  {
            callback();
        }
    }, false);
}

function chatDoSubmit(textarea)
{
	var body = textarea.val();
    if (!body.replace(/[\r\n]/g, '')) {
    	return;
    }
    body = htmlEscape(body);

    textarea.val('').focus();

    chatSubmit(body);
}

function chatSendTypingIndicator() {
    fsAjax({
        action: 'typing',
        mailbox_id_encoded: getGlobalAttr('mailbox_id_encoded'),
        visitor_id: chat_visitor_id
    }, laroute.route('ddchatextended.ajax'), function() {}, true);
}

function chatSubmit(body, attachments, callback_success, callback_error, add_thread)
{
	var pass_settings = ['visitor_name', 'visitor_email', 'visitor_phone', 'customer_payload', 'customer_signature'];

	if (typeof(attachments) == "undefined") {
		attachments = [];
	}
	if (typeof(add_thread) == "undefined") {
		add_thread = true;
	}

	var data = new FormData();
	data.append("action", 'submit');
	data.append("mailbox_id_encoded", getGlobalAttr('mailbox_id_encoded'));
	data.append("body", body);
	data.append("conversation_id", chat_conversation_id);
	data.append("customer_id", chat_customer_id);
	data.append("visitor_id", chat_visitor_id);
	data.append("locale", chatGetSetting('locale'));
    
	for (var i in pass_settings) {
		var storage_value = chatStorageGet(pass_settings[i].replace('visitor_', 'chat_customer_'));
		if (storage_value) {
			data.append(pass_settings[i], storage_value);
		} else if (chatGetSetting(pass_settings[i])) {
			data.append(pass_settings[i], chatGetSetting(pass_settings[i]));
		}
	}
	
	for (var i in attachments) {
		if (typeof(attachments[i].type) == "undefined") {
			continue;
		}
		data.append("attachments[]", attachments[i]);
	}

	fsAjax(
		data,
		laroute.route('ddchatextended.ajax'), 
		function(response) {
			if (isAjaxSuccess(response)) {
				if (add_thread) {
					chatAddCustomerThread(response.body, chat_thread_status_ok, response.thread_id);
				}
				if (response.thread_id) {
					chat_thread_id = response.thread_id;
					localStorageSet('chat_thread_id_'+getGlobalAttr('mailbox_id_encoded'), response.thread_id);
				}
				if (response.customer_id) {
					chat_customer_id = response.customer_id;
					localStorageSet('chat_customer_id_'+getGlobalAttr('mailbox_id_encoded'), response.customer_id);
				}
				if (response.conversation_id) {
					chat_conversation_id = response.conversation_id;
					localStorageSet('chat_conversation_id_'+getGlobalAttr('mailbox_id_encoded'), response.conversation_id);
				}
				chatSpeedUpPolling(true);
			} else {
				if (add_thread) {
					chatAddCustomerThread(body, chat_thread_status_error, null, [], true, response.msg);
				}
			}
			if (typeof(callback_success) != "undefined") {
				callback_success(response);
			}
		},
		true,
		function() {
			if (add_thread) {
				chatAddCustomerThread(body, chat_thread_status_error);
			}
			if (typeof(callback_success) != "undefined") {
				callback_error(callback_error);
			}
		}, {
			data: data,
			cache: false,
			contentType: false,
			processData: false
		}
	);
}

function chatAddCustomerThread(body, thread_status, thread_id, attachments, render, error_msg)
{
	if (typeof(thread_id) == "undefined" || thread_id == "undefined") {
		thread_id = null;
	}
	if (typeof(render) == "undefined" || render == "undefined") {
		render = true;
	}
	chat_threads = chatGetThreads();

	var new_thread ={
		body: body.trim(),
		status: thread_status,
		person: chat_thread_person_customer,
		id: thread_id
	};

	if (attachments && attachments.length) {
		new_thread.attachments = attachments;
	}
	if (typeof(error_msg) != "undefined") {
		new_thread.error_msg = error_msg;
	}

	chat_threads.push(new_thread);
	localStorageSetObject('chat_threads_'+getGlobalAttr('mailbox_id_encoded'), chat_threads);

	if (render) {
		chatRender();
	}
}

function chatAddUserThread(body, thread_status, thread_id, user_name, user_photo, attachments)
{
	if (!body) {
		return;
	}
	if (typeof(thread_id) == "undefined" || thread_id == "undefined") {
		thread_id = null;
	}
	chat_threads = chatGetThreads();

	var thread_exists = false;
	for (var i in chat_threads) {
		if (chat_threads[i].id == thread_id) {
			thread_exists = true;
			break;
		}
	}
	if (thread_exists) {
		return;
	}

	var new_thread = {
		body: body.trim(),
		status: thread_status,
		person: chat_thread_person_user,
		id: thread_id,
		user_name: user_name,
		user_photo: user_photo
	};

	if (attachments) {
		new_thread.attachments = attachments;
	}

	chat_threads.push(new_thread);
	localStorageSetObject('chat_threads_'+getGlobalAttr('mailbox_id_encoded'), chat_threads);

	chatRender();
}

function chatGetThreads()
{
	if (chat_threads === false) {
		chat_threads = localStorageGetObject('chat_threads_'+getGlobalAttr('mailbox_id_encoded'));
	}
	if (!Array.isArray(chat_threads)) {
		chat_threads = [];
	}
	return chat_threads;
}

function chatLoad()
{
	chat_conversation_id = localStorageGet('chat_conversation_id_'+getGlobalAttr('mailbox_id_encoded'));
	chat_customer_id = localStorageGet('chat_customer_id_'+getGlobalAttr('mailbox_id_encoded'));
	chat_thread_id = localStorageGet('chat_thread_id_'+getGlobalAttr('mailbox_id_encoded'));

	$('#chat-message').focus();
	chatRender();
	chatPollThreads();
}

function chatRender()
{
	var threads = chatGetThreads();
	chatShowThreads(threads);
}

function chatSimplifyThreadId(id)
{
	return id.toString().replace(/[^A-Za-z0-9]/g, '').substring(0, 31);
}

function chatShowThreads(threads)
{
	var html = '';
	var last_person = null;
	var last_user_name = null;
	var last_user_photo = null;
	var check_thread_id = true;

	if (!threads || threads.length === 0) {
		var customWelcome = (typeof(default_settings) !== "undefined" && default_settings.welcome_message && default_settings.welcome_message.trim() !== '') 
			? htmlEscape(default_settings.welcome_message) 
			: (typeof(chat_msg_welcome_text) !== "undefined" ? chat_msg_welcome_text : '');

		var welcomeTitle = (typeof(chat_msg_welcome_title) !== "undefined" ? chat_msg_welcome_title : 'Support');

		if ($('#chat-welcome-banner').length === 0) {
			var welcomeHtml = '<div id="chat-welcome-banner" style="margin: 20px 10px; padding: 16px 18px; background-color: #f0f7ff; border: 1px solid #cce3f7; border-radius: 10px; text-align: center; color: #2c5282; line-height: 1.5; box-shadow: 0 2px 5px rgba(0,0,0,0.04);">' +
				'<div style="font-size: 26px; margin-bottom: 8px;">👋</div>' +
				'<div style="font-weight: bold; font-size: 14px; margin-bottom: 6px; color: #1a365d;">' + welcomeTitle + '</div>' +
				'<div style="color: #4a5568; font-size: 12px; word-break: break-word;">' + customWelcome + '</div>' +
			'</div>';
			$('#chat-threads').html(welcomeHtml);
		}
		return;
	} else {
		$('#chat-welcome-banner').remove();
	}

	if (!$('#chat-threads').html()) {
		check_thread_id = false;
	}

	for (var i in threads) {
		var thread = threads[i];
		if (thread.id) {
			var thread_simplified_id = chatSimplifyThreadId(thread.id);
		} else {
			var thread_simplified_id = chatSimplifyThreadId(generateDummyId());
		}

		if (check_thread_id && $('#chat-thread-'+thread_simplified_id).length) {
			last_person = thread.person;
			last_user_name = thread.user_name;
			last_user_photo = thread.user_photo;
			continue;
		}

		if (thread.person == chat_thread_person_customer) {
			html += chatGetCustomerThreadHtml(thread);

			if (i == 0 && chat_customer_id && !chatGetSetting('visitor_name')) {
				html += '<div class="chat-info-trigger"><a href="#">'+chat_msg_info_trigger+'</a></div>';
			}
		} else {
			var user_photo = thread.user_photo;
			if (!user_photo) {
				user_photo = chat_default_user_photo;
			}

			html += '<div class="chat-thread chat-thread-user" id="chat-thread-'+thread_simplified_id+'">';
			if (last_person != thread.person
				|| last_user_name != thread.user_name
				|| last_user_photo != thread.user_photo
			) {
				html += '<div class="chat-thread-user-name">';
				html += htmlEscape(thread.user_name);
				html += '</div>';
			}

			if ((typeof(threads[parseInt(i)+1]) != "undefined" && threads[parseInt(i)+1].person != chat_thread_person_user)
				|| i == threads.length-1
				|| (typeof(threads[parseInt(i)+1]) != "undefined" && (threads[parseInt(i)+1].user_name != thread.user_name || threads[parseInt(i)+1].user_photo != thread.user_photo))
			) {
				html += '<img class="chat-thread-photo" src="'+user_photo+'" />';
				if (i != 0 
					&& threads[parseInt(i)-1].person == chat_thread_person_user
					&& threads[parseInt(i)-1].user_name == thread.user_name
					&& threads[parseInt(i)-1].user_photo == thread.user_photo
				) {
					$('#chat-thread-'+chatSimplifyThreadId(threads[parseInt(i)-1].id)+' .chat-thread-photo:first').remove();
				}
			}
			html += '<div class="chat-thread-text">';
			html += thread.body;
			html += chatAttachmentsHtml(thread);
			html += '</div>';
			html += '</div>';
		}

		last_person = thread.person;
		last_user_name = thread.user_name;
		last_user_photo = thread.user_photo;
	};

	$('#chat-threads').append(html);
	chatScrollDown();
	setTimeout(chatScrollDown, 300);

	$('.chat-info-trigger a:first').click(function(e) {
		chatShowInfoModal();
		e.preventDefault();
	});
}

function chatGetCustomerThreadHtml(thread)
{
	if (!thread.id) {
		thread.id = generateDummyId();
	}
	var thread_simplified_id = chatSimplifyThreadId(thread.id);

	var thread_classes = '';
	if (!thread.body && typeof(thread.attachments) != "undefined" && thread.attachments) {
		thread_classes += ' chat-thread-attachment ';
	}

	var ticksHtml = '';
	if (thread.status !== chat_thread_status_error) {
		var isRead = (thread.is_read || (window.chat_last_read_op && thread.id && thread.id <= window.chat_last_read_op));
		if (isRead) {
			ticksHtml = '<span class="chat-ticks chat-ticks-read" data-thread-id="'+thread.id+'" style="font-size: 10px; color: #31708f; margin-left: 6px; font-weight: bold; float: right;" title="'+(window.chat_msg_read || 'Read')+'">✓✓</span>';
		} else {
			ticksHtml = '<span class="chat-ticks chat-ticks-delivered" data-thread-id="'+thread.id+'" style="font-size: 10px; color: #31708f; margin-left: 6px; font-weight: bold; float: right;" title="'+(window.chat_msg_delivered || 'Delivered')+'">✓</span>';
		}
	}

	html = '<div class="chat-thread chat-thread-customer '+thread_classes+'" id="chat-thread-'+thread_simplified_id+'">';
	html += '<div class="chat-thread-text">';
	html += thread.body + ticksHtml;
	html += chatAttachmentsHtml(thread);
	html += '</div>';
	if (thread.status == chat_thread_status_error) {
		html += '<div class="chat-thread-status chat-thread-status-error">';
		if (typeof(thread.error_msg) == "undefined" || !thread.error_msg) {
			html += chat_msg_not_delivered;
		} else {
			html += thread.error_msg;
		}
		html += '</div>';
	}
	html += '</div>';

	return html;
}

function chatAttachmentsHtml(thread)
{
	var html = '';
	if (typeof(thread.attachments) == "undefined") {
		return '';
	}
	for (var i in thread.attachments) {
		var attachment = thread.attachments[i];
		html += '<div class="chat-attachment">';
		if (typeof(attachment.url) != "undefined" && attachment.url) {
			html += '<a href="'+attachment.url+'" target="_blank">'+htmlEscape(attachment.name)+'</a> ';
			html += '<nobr><small class="text-help">('+attachment.size+')</small> ';
			html += '<a href="'+attachment.url+'" target="_blank" download><i class="glyphicon glyphicon-download-alt"></i></a></nobr>';
		} else {
			html += '<span class="chat-attachment-name">'+htmlEscape(attachment.name)+'</span> ';
			html += '<nobr><small class="text-help">('+attachment.size+')</small> ';
			html += '<img src="'+chat_loader_tiny+'" /></nobr>';
		}
		html += '</div>';
	}
	return html;
}

function chatScrollDown()
{
    if ($('#chat-threads').length > 0) {
	    $('#chat-threads').scrollTop($('#chat-threads')[0].scrollHeight);
    }
}

function chatStorageGet(param)
{
	var value = localStorageGet(param+'_'+getGlobalAttr('mailbox_id_encoded'));
	if (value) {
		return value;
	} else {
		return '';
	}
}

function chatGetSetting(name)
{
	return getQueryParam(name);
}

function chatStorageSet(param, value)
{
	localStorageSet(param+'_'+getGlobalAttr('mailbox_id_encoded'), value);
}

function chatShowInfoModal(unclosable)
{
	if (typeof(unclosable) == "undefined") {
		unclosable = false;
	}
	var required_fields = chatGetRequiredFields();

	var name = chatStorageGet('chat_customer_name');
	var email = chatStorageGet('chat_customer_email');
	var phone = chatStorageGet('chat_customer_phone');

	if (!name && chatGetSetting('visitor_name')) {
		name = chatGetSetting('visitor_name');
	}
	if (!email && chatGetSetting('visitor_email')) {
		email = chatGetSetting('visitor_email');
	}
	if (!phone && chatGetSetting('visitor_phone')) {
		phone = chatGetSetting('visitor_phone');
	}
	
	var html = 
		'<div>'+
			'<div class="form-group margin-top-10">'+
				'<label>'+Lang.get("messages.name")+'</label>'+
				'<input type="text" class="form-control chat-info-name" value="'+htmlEscape(name)+'" placeholder="'+chat_msg_optional+'" />'+
			'</div>'+
			'<div class="form-group margin-top-10">'+
				'<label>'+Lang.get("messages.email")+'</label>'+
				'<input type="text" class="form-control chat-info-email" value="'+htmlEscape(email)+'" placeholder="'+chat_msg_optional+'" />'+
			'</div>'+
			'<div class="form-group margin-top-10">'+
				'<label>'+Lang.get("messages.phone")+'</label>'+
				'<input type="text" class="form-control chat-info-phone" value="'+htmlEscape(phone)+'" placeholder="'+chat_msg_optional+'" />'+
			'</div>'+
			'<div class="form-group margin-top-20">'+
				'<button class="btn btn-primary chat-info-save" data-loading-text="'+htmlEscape(chat_msg_save)+'…" >'+htmlEscape(chat_msg_save)+'</button>'+
				'<button class="btn btn-link" data-dismiss="modal">'+Lang.get("messages.cancel")+'</button>'+
			'</div>'+
		'</div>';

		showModalDialog(html, {
			options: {
				backdrop: 'static',
				keyboard: false
			},
			on_show: function(modal) {
				if (unclosable) {
					modal.children().find('.close:first').click(function(e) {
						chatMinimize();
						e.preventDefault();
					});
					modal.children().find('button.btn[data-dismiss="modal"]').hide();
				}
				for(var i in required_fields) {
					modal.children().find('input.chat-info-'+required_fields[i]).removeAttr('placeholder');
				}
				modal.children().find('.chat-info-save:first').click(function(e) {
					for(var i in required_fields) {
						var input = modal.children().find('input.chat-info-'+required_fields[i]);
						if (!input.attr('placeholder') && !input.val()) {
							input.focus();
							return;
						}
					}

					var name = $('.chat-info-name:visible:first').val();
					var email = $('.chat-info-email:visible:first').val();
					var phone = $('.chat-info-phone:visible:first').val();

					var button = $(e.target);
					button.button('loading');

					fsAjax({
							action: 'save_info',
							name: name,
							email: email,
							phone: phone,
							locale: chatGetSetting('locale'),
							customer_id: chat_customer_id
						}, 
						laroute.route('ddchatextended.ajax'), 
						function(response) {
							if (isAjaxSuccess(response)) {
								chatStorageSet('chat_customer_name', name);
								chatStorageSet('chat_customer_email', email);
								chatStorageSet('chat_customer_phone', phone);
								modal.modal('hide');
							} else if (response.msg) {
								alert(response.msg);
							} else {
								alert(Lang.get("messages.error_occurred"));
							}
							button.button('reset');
						},
						true,
						function() {
							alert(Lang.get("messages.error_occurred"));
							button.button('reset');
						},
					);
					e.preventDefault();
				});
			},
			no_header: false,
			title: chat_msg_info_title
		});
}

function chatPlayAudio(path)
{
	var vol = chatStorageGet('chat_sound_volume');
	if (vol === '' || vol === null || typeof(vol) == "undefined") {
		vol = 0.8;
	}
	vol = parseFloat(vol);
	if (vol <= 0) {
		return;
	}

	var audio = new Audio(path);
	audio.volume = Math.max(0, Math.min(1, vol));
	audio.play().catch(function(e) {});
}

function chatGetPollInterval()
{
	if (chat_slow_polling) {
		return 15000;
	} else {
		return 2000;
	}
}

function chatSchedulePolling()
{
	chat_poll_timer = setTimeout(chatPollThreads, chatGetPollInterval());
}

function chatSpeedUpPolling(reschedule)
{
	chat_slow_polling = false;
	clearTimeout(chat_poll_timer);
	if (typeof(reschedule) != "undefined") {
		chatSchedulePolling();
	}
}

function chatPollThreads()
{
	if (!chat_conversation_id || !chat_thread_id) {
		return;
	}

    fsAjax({
			action: 'poll',
			mailbox_id_encoded: getGlobalAttr('mailbox_id_encoded'),
			conversation_id: chat_conversation_id,
			thread_id: chat_thread_id,
			is_focused: (!document.hidden) ? 1 : 0
		}, 
		laroute.route('ddchatextended.ajax'), 
		function(response) {
			chatSchedulePolling();

			if (!isAjaxSuccess(response)
				|| typeof(response.threads) == "undefined" 
				|| !Array.isArray(response.threads)
			) {
				return;
			}
			
            // Show operator typing indicator
            if (response.operator_typing) {
                if ($('#chat-typing-indicator').length === 0) {
                    var typingText = (typeof(chat_msg_agent_is_typing) !== "undefined") ? chat_msg_agent_is_typing : 'Agent is typing...';
                    $('#chat-threads').append('<div id="chat-typing-indicator" style="padding: 10px; margin-left: 40px; font-style: italic; color: #777;">' +
                        '<img src="' + chat_loader_tiny + '" style="width: 12px; height: 12px; margin-right: 5px;"/> ' + typingText + '</div>');
                    chatScrollDown();
                }
            } else {
                $('#chat-typing-indicator').remove();
            }

            // Update visitor checkmarks when operator reads
            if (typeof(response.last_read_op) !== "undefined") {
                window.chat_last_read_op = response.last_read_op;
                $('.chat-ticks-delivered').each(function() {
                    var tid = $(this).attr('data-thread-id');
                    if (tid && tid <= response.last_read_op) {
                        $(this).removeClass('chat-ticks-delivered').addClass('chat-ticks-read').text('✓✓').attr('title', (typeof(chat_msg_read) !== "undefined") ? chat_msg_read : 'Read');
                    }
                });
            }

			if (response.threads.length) {
				for (var i in response.threads) {
					var thread = response.threads[i];
					var attachments = [];
					if (typeof(thread.attachments) != "undefined") {
						attachments = thread.attachments;
					}
					chatAddUserThread(thread.body, chat_thread_status_ok, thread.id, thread.user_name, thread.user_photo, attachments);
					chatPlayAudio(chat_sound_notification);
					
					chat_thread_id = thread.id;
					localStorageSet('chat_thread_id_'+getGlobalAttr('mailbox_id_encoded'), chat_thread_id);

					if (!$('#fsw-iframe', window.parent.document).is(":visible")) {
						window.parent.postMessage('fsw.newmessage', '*');
					}
				}
				chatSpeedUpPolling(true);
			}
		},
		true,
		function() {
			chatSchedulePolling();
		},
	);
}

function chatAddAttachments(files)
{
	var attachments = [];
	for (var i = 0; i < files.length; i++) {
		var file = files[i];
		if (!file || typeof(file.type) == "undefined") {
			continue;
		}
		attachments.push({
			name: file.name,
			size: formatBytes(file.size)
		});
	}
	var thread_dummy_id = chatSimplifyThreadId(generateDummyId());

	$('#chat-threads').append(chatGetCustomerThreadHtml({
		id: thread_dummy_id,
		body: '',
		attachments: attachments
	}));
	chatScrollDown();

	chatSubmit(chat_msg_attachment, files, function(response) {
		if (isAjaxSuccess(response) && response.thread_id) {
			$('#chat-thread-'+thread_dummy_id).remove();
			chatAddCustomerThread('', chat_thread_status_ok, response.thread_id, response.attachments);
		} else {
			$('#chat-thread-'+thread_dummy_id+' .chat-thread-status:first').text(response.msg || chat_msg_not_delivered).addClass('chat-thread-status-error');
		}
	}, function() {
		$('#chat-thread-'+thread_dummy_id+' .chat-thread-status:first').text(chat_msg_not_delivered).addClass('chat-thread-status-error');
	});
}