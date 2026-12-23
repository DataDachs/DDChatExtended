<?php

namespace Modules\DDChatExtended\Http\Controllers;

use App\Attachment;
use App\Conversation;
use App\Customer;
use App\Email;
use App\Mailbox;
use App\Thread;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\DDChatExtended\Providers\DDChatExtendedServiceProvider as DDChat;

class DDChatExtendedFrontendController extends Controller
{
    /**
     * Set up CORS middleware for widget requests.
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $origin = $request->header('Origin') ?? $request->header('Referer') ?? '';
            if (preg_match('#^(https?://[^/]+)#i', $origin, $matches)) {
                $origin = $matches[1];
            } else {
                $origin = '*';
            }

            $cors_headers = [
                'Access-Control-Allow-Origin'      => $origin,
                'Access-Control-Allow-Methods'     => 'GET, POST, OPTIONS',
                'Access-Control-Allow-Headers'     => 'Content-Type, X-Requested-With, X-Auth-Token',
                'Access-Control-Allow-Credentials' => 'true',
            ];

            if ($request->isMethod('options')) {
                return response('', 200)->withHeaders($cors_headers);
            }

            $response = $next($request);

            if (method_exists($response, 'header')) {
                foreach ($cors_headers as $key => $value) {
                    $response->header($key, $value);
                }
            }

            return $response;
        });
    }

    /**
     * Widget form layout.
     */
    public function widgetForm(Request $request, $mailbox_id = null)
    {        
        if (!empty($request->locale)) {
            app()->setLocale($request->locale);
        }

        $decoded_mailbox = DDChat::decodeMailboxId($mailbox_id);
        if (!$decoded_mailbox) {
            abort(404, 'Mailbox not found');
        }

        $mailbox = Mailbox::find($decoded_mailbox->id) ?: $decoded_mailbox;

        $conversation = new Conversation();
        $conversation->body = '';
        $conversation->mailbox = $mailbox;

        $template = 'ddchatextended::frontend/widget_form';
        $form_action = '';

        // Check active online operators presence (5-minute active window)
        $active_operators = \Cache::get('ddce.active_operators', []);
        $now_ts = time();
        $has_online_operators = false;
        foreach ($active_operators as $u_id => $last_seen) {
            if ($now_ts - $last_seen < 300) {
                $op_cache = \Cache::get('ddce.operator.' . $u_id);
                $op_status = $op_cache['status'] ?? 'offline';
                if ($op_status !== 'offline') {
                    $has_online_operators = true;
                    break;
                }
            }
        }
        $is_offline = !$has_online_operators;

        // Fetch widget settings
        $widget_settings = DDChat::getWidgetSettings($decoded_mailbox->id);

        return view($template, [
            'mailbox' => $mailbox,
            'mailbox_id_encoded' => $mailbox_id,
            'conversation' => $conversation,
            'thread' => new Thread(),
            'form_action' => $form_action,
            'widget_settings' => $widget_settings,
            'is_offline' => $is_offline,
            'mode' => $request->input('mode', 'iframe') // popup or iframe
        ]);
    }

    /**
     * AJAX requests from Chat Widget.
     */
    public function ajax(Request $request)
    {
        $response = [
            'status' => 'error',
            'msg'    => '',
        ];

        if (!empty($request->locale)) {
            app()->setLocale($request->locale);
        }

        $mailbox_id_encoded = $request->mailbox_id_encoded ?: $request->input('id') ?: $request->input('mailbox_id');
        
        $mailbox = null;
        if (!empty($mailbox_id_encoded)) {
            $mailbox = DDChat::decodeMailboxId($mailbox_id_encoded);
            if (!$mailbox) {
                $mailbox = Mailbox::find($mailbox_id_encoded);
            }
        }
        if (!$mailbox && $request->conversation_id) {
            $conv = Conversation::find($request->conversation_id);
            if ($conv) {
                $mailbox = $conv->mailbox;
            }
        }
        if (!$mailbox && $request->visitor_id) {
            $vData = \Cache::get('ddce.v.' . $request->visitor_id, []);
            if (!empty($vData['mailbox_id'])) {
                $mailbox = Mailbox::find($vData['mailbox_id']);
            }
        }
        if (!$mailbox) {
            $mailbox = Mailbox::first();
        }
        if (!$mailbox) {
            return response()->json(['status' => 'error', 'msg' => 'Mailbox not found'], 404);
        }

        switch ($request->action) {
            case 'ping':
                $visitor_id = $request->input('visitor_id');
                if (!$visitor_id) {
                    return response()->json(['status' => 'error', 'msg' => 'Missing visitor_id'], 400);
                }

                $now = time();
                $visitor = \Cache::get('ddce.v.' . $visitor_id, []);

                // CustomerSync signed payload authentication
                $customer_id = $visitor['customer_id'] ?? null;
                $customer_name = $visitor['customer_name'] ?? null;
                $customer_email = $visitor['customer_email'] ?? null;

                if ($request->customer_payload && $request->customer_signature) {
                    $customer = DDChat::identifyCustomerFromPayload(
                        $request->customer_payload,
                        $request->customer_signature,
                        $mailbox->id
                    );
                    if ($customer) {
                        $customer_id = $customer->id;
                        $customer_name = $customer->getFullName();
                        $customer_email = $customer->getMainEmail();
                    }
                }

                // Geo-IP Flag & City
                $country = 'Unknown';
                $city = '';
                $cf_country = strtoupper(trim((string)($request->header('CF-IPCountry') ?: ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? ''))));
                if ($cf_country && !in_array($cf_country, ['XX', 'T1'], true)) {
                    $country = $cf_country;
                } elseif (function_exists('geoip_record_by_name')) {
                    $record = @geoip_record_by_name($request->ip());
                    if ($record && !empty($record['country_code'])) {
                        $country = $record['country_code'];
                        $city = $record['city'] ?? '';
                    }
                }

                // Breadcrumb Page Trail
                $pages = $visitor['pages'] ?? [];
                $current_url = $request->input('url');
                $current_title = $request->input('title');
                if ($current_url) {
                    $last_page = end($pages);
                    if (!$last_page || $last_page['url'] !== $current_url) {
                        $pages[] = [
                            'url' => $current_url,
                            'title' => $current_title ?: $current_url,
                            'time' => $now
                        ];
                        if (count($pages) > 20) {
                            array_shift($pages);
                        }
                    }
                }

                // Keep first_seen per active cache session; ignore stale client localStorage values
                $first_seen = !empty($visitor['first_seen']) ? (int)$visitor['first_seen'] : $now;
                if ($first_seen <= 0 || $first_seen > $now || ($now - $first_seen) > 86400) {
                    $first_seen = $now;
                }

                // Build Visitor Session
                $visitor = [
                    'id' => $visitor_id,
                    'ip' => $request->ip(),
                    'url' => $current_url,
                    'title' => $current_title,
                    'referrer' => $request->input('referrer') ?: ($visitor['referrer'] ?? ''),
                    'first_seen' => $first_seen,
                    'idle_since' => $request->input('idle_since') ?: null,
                    'customer_id' => $customer_id,
                    'customer_name' => $customer_name,
                    'customer_email' => $customer_email,
                    'country' => $country,
                    'city' => $city,
                    'pages' => $pages,
                    'last_ping' => $now,
                    'mailbox_id' => $mailbox->id,
                    'mailbox_name' => !empty($widget_settings['custom_name']) ? $widget_settings['custom_name'] : $mailbox->name
                ];

                \Cache::put('ddce.v.' . $visitor_id, $visitor, now()->addSeconds(45));

                $active_visitors = \Cache::get('ddce.active_visitors', []);
                $active_visitors[$visitor_id] = $now;
                \Cache::put('ddce.active_visitors', $active_visitors, now()->addHours(1));

                // Parse User-Agent for browser/OS and persist visitor metadata with long TTL
                $ua_string = $request->header('User-Agent', '');
                $browser = '';
                $browser_version = '';
                $os = '';
                if ($ua_string) {
                    // Browser detection
                    if (preg_match('/Edg[e\/]?([\d.]+)/i', $ua_string, $m)) {
                        $browser = 'Edge'; $browser_version = $m[1] ?? '';
                    } elseif (preg_match('/OPR\/([\d.]+)/i', $ua_string, $m)) {
                        $browser = 'Opera'; $browser_version = $m[1] ?? '';
                    } elseif (preg_match('/Chrome\/([\d.]+)/i', $ua_string, $m)) {
                        $browser = 'Chrome'; $browser_version = $m[1] ?? '';
                    } elseif (preg_match('/Firefox\/([\d.]+)/i', $ua_string, $m)) {
                        $browser = 'Firefox'; $browser_version = $m[1] ?? '';
                    } elseif (preg_match('/Safari\/([\d.]+)/i', $ua_string) && preg_match('/Version\/([\d.]+)/i', $ua_string, $m)) {
                        $browser = 'Safari'; $browser_version = $m[1] ?? '';
                    } elseif (preg_match('/MSIE ([\d.]+)/i', $ua_string, $m) || preg_match('/Trident.*rv:([\d.]+)/i', $ua_string, $m)) {
                        $browser = 'IE'; $browser_version = $m[1] ?? '';
                    }
                    // OS detection
                    if (preg_match('/Windows NT 10/i', $ua_string)) {
                        $os = 'Windows 10/11';
                    } elseif (preg_match('/Windows NT 6\.3/i', $ua_string)) {
                        $os = 'Windows 8.1';
                    } elseif (preg_match('/Windows NT 6\.1/i', $ua_string)) {
                        $os = 'Windows 7';
                    } elseif (preg_match('/Windows/i', $ua_string)) {
                        $os = 'Windows';
                    } elseif (preg_match('/Mac OS X ([\d_]+)/i', $ua_string, $m)) {
                        $os = 'macOS ' . str_replace('_', '.', $m[1]);
                    } elseif (preg_match('/Android ([\d.]+)/i', $ua_string, $m)) {
                        $os = 'Android ' . $m[1];
                    } elseif (preg_match('/iPhone OS ([\d_]+)/i', $ua_string, $m)) {
                        $os = 'iOS ' . str_replace('_', '.', $m[1]);
                    } elseif (preg_match('/Linux/i', $ua_string)) {
                        $os = 'Linux';
                    }
                }

                // Persist visitor metadata with 48h TTL so it survives after visitor goes offline
                \Cache::put('ddce.visitor_meta.' . $visitor_id, [
                    'ip' => $request->ip(),
                    'country' => $country,
                    'city' => $city,
                    'browser' => $browser,
                    'browser_version' => $browser_version,
                    'os' => $os,
                    'referrer' => $visitor['referrer'] ?? '',
                    'first_seen' => $visitor['first_seen'] ?? $now,
                ], now()->addHours(48));

                // Persist breadcrumbs with 48h TTL
                if (!empty($pages)) {
                    \Cache::put('ddce.breadcrumbs.' . $visitor_id, $pages, now()->addHours(48));
                }

                // Update typing state in cache
                if ($request->input('typing')) {
                    \Cache::put('ddce.typing.v.' . $visitor_id, true, now()->addSeconds(5));
                } else {
                    \Cache::forget('ddce.typing.v.' . $visitor_id);
                }

                // Look up proactive invites
                $invite = \Cache::get('ddce.invite.' . $visitor_id);
                $has_invite = false;
                $invite_msg = '';
                $operator_name = '';

                if ($invite && empty($invite['accepted_at'])) {
                    $has_invite = true;
                    $invite_msg = $invite['message'];
                    $operator_name = $invite['operator_name'];
                }

                // Check Operator typing indicators
                $conversation_id = $request->input('conversation_id');
                $is_operator_typing = false;
                if ($conversation_id) {
                    $decrypted_conv_id = DDChat::decryptId($conversation_id);
                    if ($decrypted_conv_id) {
                        $is_operator_typing = \Cache::has('ddce.typing.o.' . $decrypted_conv_id);
                    }
                }

                // Retrieve operators presence status
                $active_operators = \Cache::get('ddce.active_operators', []);
                $has_online_operators = false;
                foreach ($active_operators as $u_id => $last_seen) {
                    if ($now - $last_seen < 120) {
                        $status = \Cache::get('ddce.operator.' . $u_id);
                        if ($status && $status['status'] === 'online') {
                            $has_online_operators = true;
                            break;
                        }
                    }
                }

                return response()->json([
                    'status' => 'success',
                    'has_invite' => $has_invite,
                    'invite_msg' => $invite_msg,
                    'operator_name' => $operator_name,
                    'operators_online' => $has_online_operators,
                    'operator_typing' => $is_operator_typing,
                    'customer_id' => $customer_id ? DDChat::encryptId($customer_id) : null,
                    'customer_name' => $customer_name,
                    'customer_email' => $customer_email,
                ]);

            case 'accept_invite':
                $visitor_id = $request->input('visitor_id');
                $invite = \Cache::get('ddce.invite.' . $visitor_id);
                if ($invite) {
                    $invite['accepted_at'] = time();
                    \Cache::put('ddce.invite.' . $visitor_id, $invite, now()->addMinutes(2));
                }
                return response()->json(['status' => 'success']);

            case 'submit':
                $text = nl2br(trim($request->body)).'';
                if ($text === '') {
                    return response()->json(['status' => 'error', 'msg' => 'Body is empty'], 400);
                }

                $channel = DDChat::CHANNEL;
                $conversation_id = '';
                if ($request->conversation_id) {
                    $conversation_id = DDChat::decryptId($request->conversation_id);
                }
                
                $conversation = null;
                if ($conversation_id) {
                    $conversation = Conversation::find($conversation_id);
                }

                $customer = null;
                if (!$conversation || !$conversation->customer) {
                    $customer_id = null;
                    if ($request->customer_id) {
                        $customer_id = DDChat::decryptId($request->customer_id);
                        $customer = Customer::find($customer_id);
                    }
                    if (!$customer) {
                        // Create customer
                        $first_name = __('Visitor');
                        $last_name = substr(crc32(time()), 0, 5);
                        if (!empty($request->visitor_name)) {
                            $name_data = Customer::parseName($request->visitor_name);
                            if (!empty($name_data['first_name'])) {
                                $first_name = $name_data['first_name'];
                                $last_name = $name_data['last_name'] ?? '';
                            }
                        }

                        $customer_data = [
                            'channel' => $channel,
                            'first_name' => $first_name,
                            'last_name' => $last_name,
                            'phone' => $request->visitor_phone ?? '',
                        ];

                        if (!empty($request->visitor_email)) {
                            if (Email::sanitizeEmail($request->visitor_email)) {
                                $customer = Customer::create($request->visitor_email, $customer_data);
                            } else {
                                $response['msg'] = __('Invalid email address.').' '.__('Please check email in your info.');
                            }
                        } else {
                            $customer = Customer::createWithoutEmail($customer_data);
                        }
                    }
                } else {
                    $customer = $conversation->customer;
                }

                if (!$response['msg']) {
                    $attachments = $request->attachments ?? [];
                    $thread = null;

                    // Fetch active invite (if any) to assign conversation to operator
                    $assign_to = null;
                    $visitor_id = $request->input('visitor_id');
                    if ($visitor_id) {
                        $invite = \Cache::get('ddce.invite.' . $visitor_id);
                        if ($invite && !empty($invite['operator_id'])) {
                            $assign_to = $invite['operator_id'];
                        }
                    }

                    if ($conversation && !$conversation->chatShouldStartNew($mailbox)) {
                        // Create thread in existing conversation
                        $thread = Thread::createExtended([
                                'type' => Thread::TYPE_CUSTOMER,
                                'customer_id' => $customer->id,
                                'body' => $text,
                                'attachments' => $attachments,
                                'attachments_upload_mode' => \Helper::UPLOAD_MODE_BY_CUSTOMER,
                            ],
                            $conversation,
                            $customer
                        );
                        if (!empty($thread)) {
                            $response['thread_id'] = DDChat::encryptId($thread->id);
                        }
                    } else {
                        // Create conversation
                        $conv_data = [
                            'type' => Conversation::TYPE_CHAT,
                            'status' => Conversation::STATUS_ACTIVE,
                            'subject' => Conversation::subjectFromText($text),
                            'mailbox_id' => $mailbox->id,
                            'source_type' => Conversation::SOURCE_TYPE_WEB,
                            'channel' => $channel,
                        ];
                        if ($assign_to) {
                            $conv_data['user_id'] = $assign_to;
                        }

                        $conversation_result = Conversation::create($conv_data, [[
                                'type' => Thread::TYPE_CUSTOMER,
                                'customer_id' => $customer->id,
                                'body' => $text,
                                'attachments' => $attachments,
                                'attachments_upload_mode' => \Helper::UPLOAD_MODE_BY_CUSTOMER,
                            ]],
                            $customer
                        );

                        if ($conversation_result) {
                            if (!empty($conversation_result['conversation'])) {
                                $conversation = $conversation_result['conversation'];
                                $response['conversation_id'] = DDChat::encryptId($conversation->id);
                                if (!empty($visitor_id)) {
                                    \Cache::put('ddce.chat_visitor.' . $conversation->id, $visitor_id, now()->addHours(24));
                                }
                            }
                            if (!empty($conversation_result['thread'])) {
                                $thread = $conversation_result['thread'];
                                $response['thread_id'] = DDChat::encryptId($thread->id);
                            }
                        }
                    }

                    if ($attachments && $thread) {
                        foreach ($thread->attachments as $attachment) {
                            $response['attachments'] = $response['attachments'] ?? [];
                            $response['attachments'][] = [
                                'name' => $attachment->file_name,
                                'url' => $attachment->url(),
                                'size' => $attachment->getSizeName()
                            ];
                        }
                    }
                    
                    $response['body'] = \Helper::linkify($request->body);
                    $response['customer_id'] = DDChat::encryptId($customer->id);
                    $response['status'] = 'success';
                }
                break;

            case 'save_info':
                $customer_id = DDChat::decryptId($request->customer_id);
                $customer = null;

                if ($customer_id) {
                    $customer = Customer::find($customer_id);
                }
                    
                if ($customer) {
                    if ($customer->first_name == __('Visitor') && $request->name) {
                        $name = trim($request->name);
                        $name_data = Customer::parseName($name);
                        if (!empty($name_data['first_name'])) {
                            $customer->first_name = $name_data['first_name'];
                        }
                        if (!empty($name_data['last_name']) || $name_data['first_name']) {
                            $customer->last_name = $name_data['last_name'] ?? '';
                        }
                    }
                    if (!$customer->getPhones() && $request->phone) {
                        $customer->addPhone(trim($request->phone));
                    }
                    if (!$customer->getMainEmail() && $request->email) {
                        $customer->addEmail($request->email, true);
                    }
                    $customer->save();

                    $response['status'] = 'success';
                } else {
                    $first_name = __('Visitor');
                    $last_name = substr(crc32(time()), 0, 5);
                    if (!empty($request->name)) {
                        $name_data = Customer::parseName($request->name);
                        if (!empty($name_data['first_name'])) {
                            $first_name = $name_data['first_name'];
                            $last_name = $name_data['last_name'] ?? '';
                        }
                    }

                    $customer_data = [
                        'channel' => $channel,
                        'first_name' => $first_name,
                        'last_name' => $last_name,
                        'phone' => $request->phone ?? '',
                    ];

                    if (!empty($request->email)) {
                        if (Email::sanitizeEmail($request->email)) {
                            $customer = Customer::create($request->email, $customer_data);
                        } else {
                            $response['msg'] = __('Invalid email address.');
                        }
                    } else {
                        $customer = Customer::createWithoutEmail($customer_data);
                    }

                    if (!$response['msg']) {
                        $response['status'] = 'success';
                    }
                }
                break;

            case 'poll':
                $thread_id = DDChat::decryptId($request->thread_id);
                $conversation_id = DDChat::decryptId($request->conversation_id);
                $threads = \Cache::get('ddchatextended.threads_'.$thread_id, null);

                if ($threads === null) {
                    $threads = [];
                    $threads_collection = Thread::where('conversation_id', $conversation_id)->get();
                    $threads_collection = $threads_collection->sortBy('created_at');

                    $include_threads = false;
                    $mailbox_item = null;

                    foreach ($threads_collection as $thread) {
                        if ((int)$thread->id == (int)$thread_id) {
                            $include_threads = true;
                            continue;
                        }
                        if ($thread->type != Thread::TYPE_MESSAGE) {
                            continue;
                        }
                        if ($thread->state != Thread::STATE_PUBLISHED) {
                            continue;
                        }
                        if (!$include_threads) {
                            continue;
                        }
                        if (!$mailbox_item) {
                            $mailbox_item = $thread->conversation->mailbox;
                        }
                        if (($mailbox_item->from_name == Mailbox::FROM_NAME_CUSTOM && strstr($mailbox_item->from_name_custom, '{%user.'))
                            || ($mailbox_item->from_name == Mailbox::FROM_NAME_USER && $thread->created_by_user_cached)
                        ) {
                            $photo = $thread->created_by_user_cached->getPhotoUrl(false);
                        } else {
                            $photo = asset('/img/default-avatar.png');
                        }
                        $new_thread = [
                            'id' => DDChat::encryptId($thread->id),
                            'body' => \Helper::linkify($thread->body),
                            'user_name' => $thread->getFromName($mailbox_item),
                            'user_photo' => $photo,
                        ];
                        if ($thread->has_attachments) {
                            foreach ($thread->attachments as $attachment) {
                                $new_thread['attachments'][] = [
                                    'name' => $attachment->file_name,
                                    'url' => $attachment->url(),
                                    'size' => $attachment->getSizeName()
                                ];
                            }
                        }
                        $threads[] = $new_thread;
                    }
                    \Cache::put('ddchatextended.threads_'.$thread_id, $threads, now()->addDays(1));
                }

                if (!is_array($threads)) {
                    $threads = [];
                }

                // Mark visitor read status to highest thread ID if focused
                if ($conversation_id && ($request->input('is_focused') || $request->input('is_focused') === null)) {
                    $latest_t = Thread::where('conversation_id', $conversation_id)->orderBy('id', 'desc')->first();
                    if ($latest_t) {
                        \Cache::put('ddce.read.v.' . $conversation_id, $latest_t->id, now()->addDays(30));
                    }
                }
                $last_read_op = \Cache::get('ddce.read.op.' . $conversation_id, 0);

                // Operator typing flag check for current conversation
                $is_operator_typing = \Cache::has('ddce.typing.o.' . $conversation_id);

                $response['threads'] = $threads;
                $response['operator_typing'] = $is_operator_typing;
                $response['last_read_op'] = $last_read_op;
                $response['status'] = 'success';
                break;

            case 'typing':
                // Client informing server visitor is typing
                $visitor_id = $request->input('visitor_id');
                if ($visitor_id) {
                    \Cache::put('ddce.typing.v.' . $visitor_id, true, now()->addSeconds(5));
                }
                return response()->json(['status' => 'success']);

            case 'send_transcript':
                // Send transcript email
                $conversation_id = DDChat::decryptId($request->conversation_id);
                $email_to = $request->input('email');
                if ($conversation_id && $email_to) {
                    $conversation = Conversation::find($conversation_id);
                    if ($conversation) {
                        try {
                            $threads = Thread::where('conversation_id', $conversation_id)
                                ->where('state', Thread::STATE_PUBLISHED)
                                ->orderBy('created_at', 'asc')
                                ->get();

                            $transcript_html = '<h3>Chat Transcript - Ticket #' . $conversation->number . '</h3>';
                            foreach ($threads as $t) {
                                $sender = $t->type == Thread::TYPE_CUSTOMER ? 'You' : $t->getFromName($mailbox);
                                $transcript_html .= '<p><strong>[' . $t->created_at->format('H:i:s') . '] ' . htmlspecialchars($sender) . ':</strong> ' . $t->body . '</p>';
                            }

                            \Mail::send([], [], function ($message) use ($email_to, $transcript_html, $conversation) {
                                $message->to($email_to)
                                    ->subject('Chat Transcript - #' . $conversation->number)
                                    ->setBody($transcript_html, 'text/html');
                            });

                            return response()->json(['status' => 'success']);
                        } catch (\Exception $e) {
                            \Log::error('Error sending chat transcript: ' . $e->getMessage());
                        }
                    }
                }
                return response()->json(['status' => 'error', 'msg' => 'Failed to send transcript']);

            default:
                $response['msg'] = 'Unknown action';
                break;
        }

        if ($response['status'] === 'error' && empty($response['msg'])) {
            $response['msg'] = 'Unknown error occurred';
        }

        return response()->json($response);
    }
}
