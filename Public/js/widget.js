/**
 * DDChatExtended Contact Form & Live Chat Widget.
 * DataDachs / FreeScout Module.
 */
if (typeof(FreeScoutW) != "undefined" && FreeScoutW && typeof(FreeScoutW.s) != "undefined") {

    // Default widget settings
    FreeScoutW.s.position = FreeScoutW.s.position || 'br';
    FreeScoutW.s.color = FreeScoutW.s.color || '#0068bd';

    // Unique Visitor ID & Session tracking
    if (!localStorage.getItem('ddce_visitor_id')) {
        var randId = 'v_' + Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
        localStorage.setItem('ddce_visitor_id', randId);
    }
    FreeScoutW.visitor_id = localStorage.getItem('ddce_visitor_id');

    // Drop legacy persistent first_seen from localStorage so old visits do not inflate duration
    try {
        localStorage.removeItem('ddce_first_seen');
    } catch (e) {}

    var sessionFirstSeen = null;
    try {
        sessionFirstSeen = sessionStorage.getItem('ddce_first_seen');
        if (!sessionFirstSeen) {
            sessionFirstSeen = Math.floor(Date.now() / 1000).toString();
            sessionStorage.setItem('ddce_first_seen', sessionFirstSeen);
        }
    } catch (e) {
        sessionFirstSeen = Math.floor(Date.now() / 1000).toString();
    }
    FreeScoutW.first_seen = sessionFirstSeen;

    // Idle detection
    FreeScoutW.last_active = Math.floor(Date.now() / 1000);
    FreeScoutW.is_idle = false;

    function resetActive() {
        FreeScoutW.last_active = Math.floor(Date.now() / 1000);
        FreeScoutW.is_idle = false;
    }

    if (window.addEventListener) {
        window.addEventListener('mousemove', resetActive, false);
        window.addEventListener('keypress', resetActive, false);
        window.addEventListener('scroll', resetActive, false);
        window.addEventListener('click', resetActive, false);
    }

    FreeScoutW.show = function (btn, minimized) {
        if (typeof(minimized) == "undefined") {
            minimized = false;
        }

        var iframe = document.getElementById('fsw-iframe');
        if (!iframe) {
            iframe = document.createElement('iframe');
            iframe.id = 'fsw-iframe';

            iframe.style.cssText = 'width: 380px;'+
                'height: 580px;'+
                'background-color: #ffffff;'+
                'position: fixed;'+
                'bottom: 16px;'+
                'max-height: calc(100vh - 32px);'+
                'box-shadow: rgba(0, 0, 0, 0.2) 0px 0px 10px 0px;'+
                'overflow: hidden;'+
                'border: 0;'+
                'z-index: 100000;'+
                'border-radius: 10px;';

            if (window.innerWidth < 760) {
                iframe.style.bottom = '0px';
                iframe.style.right = '0px';
                iframe.style.width = '100%';
                iframe.style.height = '100%';
                iframe.style.maxHeight = 'none';
                iframe.style.borderRadius = '0px';
            } else {
                if (FreeScoutW.s.position == 'br') {
                    iframe.style.cssText += 'right: 16px;';
                } else {
                    iframe.style.cssText += 'left: 16px;';
                }
            }

            iframe.scrolling = 'no';

            // Construct form URL
            var script = document.getElementById('freescout-w');
            var baseUrl = script.src.replace(/modules\/ddchatextended\/.*/, '');
            var formUrl = baseUrl + 'ddchat/widget/form/' + FreeScoutW.s.id;
            
            // Auto detect browser language if not explicitly provided
            if (!FreeScoutW.s.locale) {
                var browserLang = (navigator.language || navigator.userLanguage || '').substring(0, 2).toLowerCase();
                if (browserLang) {
                    FreeScoutW.s.locale = browserLang;
                }
            }

            // Append parameters
            var params = [];
            for (var k in FreeScoutW.s) {
                if (FreeScoutW.s[k] !== null && typeof(FreeScoutW.s[k]) !== 'object') {
                    params.push(encodeURIComponent(k) + '=' + encodeURIComponent(FreeScoutW.s[k]));
                }
            }
            iframe.src = formUrl + '?' + params.join('&');

            document.body.appendChild(iframe);
        }

        if (minimized) {
            iframe.style.display = 'none';
        } else {
            iframe.style.display = 'block';
            iframe.contentWindow.postMessage('fsw.onshow', '*');
        }

        if (btn && btn.parentElement && btn.parentElement.id == 'fsw-btn') {
            btn = btn.parentElement;
        }
        if (!minimized && btn) {
            btn.style.display = 'none';
        }
    };

    FreeScoutW.init = function () {
        if (FreeScoutW.s.silent_tracking === true || FreeScoutW.s.silent_tracking === 'true' || FreeScoutW.s.silent_tracking === 1 || FreeScoutW.s.silent_tracking === '1') {
            FreeScoutW.startPingLoop();
            return;
        }

        if (document.getElementById('fsw-btn')) {
            return;
        }

        var btn = document.createElement('div');
        var settings = FreeScoutW.s;

        btn.id = 'fsw-btn';
        btn.style.cssText = 'background-color:'+settings.color+';'+
            'position: fixed;'+
            'bottom: 12px;'+
            'height: 50px;'+
            'width: 50px;'+
            'z-index: 100000;'+
            'padding: 14px 14px 14px;'+
            'cursor: pointer;'+
            'line-height: 21.5px;'+
            'color: #ffffff;'+
            'text-align: center;'+
            'border-radius: 50%;'+
            'box-shadow: rgba(0, 0, 0, 0.25) 0px 2px 5px 0px;';

        if (settings.position == 'br') {
            btn.style.cssText += 'right: 19px;';
        } else {
            btn.style.cssText += 'left: 19px;';
        }

        btn.innerHTML = '<img src="data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20viewBox%3D%220%200%20512%20512%22%3E%3Cpath%20fill%3D%22white%22%20d%3D%22M256%2032C114.6%2032%200%20125.1%200%20240c0%2047.6%2019.9%2091.2%2052.9%20126.3C38%20405.7%207%20439.1%206.5%20439.5c-6.6%207-8.4%2017.2-4.6%2026S14.4%20480%2024%20480c61.5%200%20110-25.7%20139.1-46.3C192%20442.8%20223.2%20448%20256%20448c141.4%200%20256-93.1%20256-208S397.4%2032%20256%2032zm0%20368c-26.7%200-53.1-4.1-78.4-12.1l-22.7-7.2-19.5%2013.8c-14.3%2010.1-33.9%2021.4-57.5%2029%207.3-12.1%2014.4-25.7%2019.9-40.2l10.6-28.1-20.6-21.8C69.7%20314.1%2048%20282.2%2048%20240c0-88.2%2093.3-160%20208-160s208%2071.8%20208%20160-93.3%20160-208%20160z%22%3E%3C%2Fpath%3E%3C%2Fsvg%3E" style="transform: scaleX(-1); max-width: 22px; max-height: 22px;" alt=""/>';

        btn.onclick = function(e) {
            FreeScoutW.show(e.target);
            var new_message = document.getElementById('fsw-btn-new');
            if (new_message) {
                new_message.remove();
            }
        };

        document.body.appendChild(btn);

        // Listen for messages from inside widget iframe
        FreeScoutW.listenForEvent('fsw.minimize', function() { FreeScoutW.minimize(); });
        FreeScoutW.listenForEvent('fsw.newmessage', function() { FreeScoutW.newmessage(); });
        FreeScoutW.listenForEvent('fsw.popout', function() { FreeScoutW.popout(); });

        // Initial minimize rendering
        FreeScoutW.show(btn, true);

        // Start ping loop
        FreeScoutW.startPingLoop();
    };

    FreeScoutW.listenForEvent = function (event_name, callback) {
        window.addEventListener("message", function(event) {
            if (typeof(event.data) != "undefined" && event.data == event_name)  {
                callback();
            }
        }, false);
    };

    FreeScoutW.minimize = function () {
        document.getElementById('fsw-btn').style.display = 'block';
        document.getElementById('fsw-iframe').style.display = 'none';
    };

    FreeScoutW.newmessage = function () {
        if (!document.getElementById('fsw-btn-new')) {
            document.getElementById('fsw-btn').innerHTML += '<div id="fsw-btn-new" style="position:absolute; top:1px; right:3px; width:12px; height:12px; border-radius:50%; background-color: #ff734c; border: 2px solid #ffffff;"></div>';
        }
    };

    // Open standalone popup window
    FreeScoutW.popout = function () {
        var script = document.getElementById('freescout-w');
        var baseUrl = script.src.replace(/modules\/ddchatextended\/.*/, '');
        var formUrl = baseUrl + 'ddchat/widget/form/' + FreeScoutW.s.id;
        
        var params = [];
        for (var k in FreeScoutW.s) {
            if (FreeScoutW.s[k] !== null && typeof(FreeScoutW.s[k]) !== 'object') {
                params.push(encodeURIComponent(k) + '=' + encodeURIComponent(FreeScoutW.s[k]));
            }
        }
        params.push('mode=popup');
        
        var popupUrl = formUrl + '?' + params.join('&');
        window.open(popupUrl, 'DDChatExtended', 'width=380,height=600,status=no,scrollbars=no,toolbar=no,menubar=no,resizable=yes');
        FreeScoutW.minimize();
    };

    // AJAX Ping Loop (every 15 seconds)
    FreeScoutW.startPingLoop = function() {
        var script = document.getElementById('freescout-w');
        var baseUrl = script.src.replace(/modules\/ddchatextended\/.*/, '');
        var pingUrl = baseUrl + 'ddchat/ajax';

        function doPing() {
            var now = Math.floor(Date.now() / 1000);
            var idleSince = null;
            if (now - FreeScoutW.last_active > 300) {
                idleSince = FreeScoutW.last_active;
            }

            var formData = new FormData();
            formData.append('action', 'ping');
            formData.append('mailbox_id_encoded', FreeScoutW.s.id);
            formData.append('visitor_id', FreeScoutW.visitor_id);
            formData.append('first_seen', FreeScoutW.first_seen);
            formData.append('url', window.location.href);
            formData.append('title', document.title);
            formData.append('referrer', document.referrer);
            formData.append('idle_since', idleSince || '');
            formData.append('customer_payload', FreeScoutW.s.customer_payload || '');
            formData.append('customer_signature', FreeScoutW.s.customer_signature || '');

            fetch(pingUrl, {
                method: 'POST',
                body: formData
            })
            .then(function(res) { return res.json(); })
            .then(function(response) {
                if (response && response.status === 'success') {
                    // Handle proactive invitation
                    if (response.has_invite) {
                        FreeScoutW.show(document.getElementById('fsw-btn'));
                        
                        // Inform iframe to show operator invite
                        var iframe = document.getElementById('fsw-iframe');
                        if (iframe) {
                            var inviteData = {
                                event: 'ddce.show_invite',
                                message: response.invite_msg,
                                operator_name: response.operator_name,
                                visitor_id: FreeScoutW.visitor_id
                            };
                            
                            // If loaded postMessage, otherwise wait for load
                            if (iframe.contentWindow) {
                                iframe.contentWindow.postMessage(JSON.stringify(inviteData), '*');
                            }
                            iframe.onload = function() {
                                iframe.contentWindow.postMessage(JSON.stringify(inviteData), '*');
                            };
                        }
                    }
                }
            })
            .catch(function(e) {});
        }

        // Run immediately then every 15s
        doPing();
        setInterval(doPing, 15000);
    };

    FreeScoutW.init();
}