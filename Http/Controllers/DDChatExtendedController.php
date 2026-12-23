<?php

namespace Modules\DDChatExtended\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Mailbox;
use App\Conversation;
use Illuminate\Http\Request;
use Modules\DDChatExtended\Providers\DDChatExtendedServiceProvider as DDChat;
use App\Thread;
use App\User;
use App\Customer;

class DDChatExtendedController extends Controller
{
    /**
     * Redirect to the first available mailbox dashboard.
     */
    public function dashboardRedirect()
    {
        $mailboxes = auth()->user()->mailboxesCanView(true);
        if (empty($mailboxes) || count($mailboxes) === 0) {
            abort(403, 'No mailbox access');
        }
        return redirect()->route('ddchatextended.dashboard', ['mailbox_id' => $mailboxes[0]->id]);
    }

    /**
     * Helper to get common view data.
     */
    private function getCommonData($mailbox_id)
    {
        $mailboxes = auth()->user()->mailboxesCanView(true);
        $allowed_mailbox_ids = $mailboxes->pluck('id')->map(function ($id) {
            return (int)$id;
        })->toArray();
        $is_all = ((string)$mailbox_id === 'all');

        if ($is_all) {
            if (empty($allowed_mailbox_ids)) {
                abort(403, 'No mailbox access');
            }
            $mailbox = (object) [
                'id' => 'all',
                'name' => __('All'),
                'email' => __('All Mailboxes'),
            ];
            $active_conversations = Conversation::whereIn('mailbox_id', $allowed_mailbox_ids)
                ->where('type', Conversation::TYPE_CHAT)
                ->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])
                ->get();
        } else {
            $mailbox = Mailbox::findOrFail($mailbox_id);
            $active_conversations = Conversation::where('mailbox_id', $mailbox_id)
                ->where('type', Conversation::TYPE_CHAT)
                ->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])
                ->get();
        }

        $active_chats_count = $active_conversations->count();
        $unread_chats_count = 0;

        foreach ($active_conversations as $ac) {
            $last_customer_thread = Thread::where('conversation_id', $ac->id)
                ->where('type', Thread::TYPE_CUSTOMER)
                ->orderBy('id', 'desc')
                ->first();
            if ($last_customer_thread) {
                $last_read_op = \Cache::get('ddce.read.op.' . $ac->id, 0);
                if ($last_customer_thread->id > $last_read_op) {
                    $unread_chats_count++;
                }
            }
        }

        // Active Visitors Count
        $active_visitors = \Cache::get('ddce.active_visitors', []);
        $now = time();
        $visitors_count = 0;
        foreach ($active_visitors as $v_id => $last_ping) {
            if ($now - $last_ping < 45) {
                $visitor = \Cache::get('ddce.v.' . $v_id);
                if ($visitor) {
                    if ($is_all) {
                        if (!empty($visitor['mailbox_id']) && !in_array((int)$visitor['mailbox_id'], $allowed_mailbox_ids, true)) {
                            continue;
                        }
                    } else {
                        if (!empty($visitor['mailbox_id']) && (int)$visitor['mailbox_id'] !== (int)$mailbox_id) {
                            continue;
                        }
                    }
                    $visitors_count++;
                }
            }
        }

        // Current Operator Status
        $user_id = auth()->id();
        $op_cache = \Cache::get('ddce.operator.' . $user_id);
        $operator_status = $op_cache['status'] ?? 'offline';

        // Keep operator status cache and active list updated
        \Cache::put('ddce.operator.' . $user_id, [
            'status' => $operator_status,
            'updated_at' => time()
        ], now()->addHours(24));

        $active_operators = \Cache::get('ddce.active_operators', []);
        $active_operators[$user_id] = time();
        \Cache::put('ddce.active_operators', $active_operators, now()->addHours(24));

        return [
            'mailbox' => $mailbox,
            'mailboxes' => $mailboxes,
            'is_all_mailboxes' => $is_all,
            'allowed_mailbox_ids' => $allowed_mailbox_ids,
            'active_chats_count' => $active_chats_count,
            'unread_chats_count' => $unread_chats_count,
            'visitors_count' => $visitors_count,
            'operator_status' => $operator_status,
        ];
    }

    /**
     * DDChatExtended Dashboard view.
     */
    public function dashboard($mailbox_id)
    {
        $data = $this->getCommonData($mailbox_id);

        // Get recent chat conversations (last 10)
        $recent_chats_query = Conversation::with('mailbox')
            ->where('type', Conversation::TYPE_CHAT)
            ->orderBy('created_at', 'desc')
            ->limit(10);

        if ($data['is_all_mailboxes']) {
            $recent_chats_query->whereIn('mailbox_id', $data['allowed_mailbox_ids']);
        } else {
            $recent_chats_query->where('mailbox_id', $mailbox_id);
        }

        $recent_chats = $recent_chats_query->get();

        // Get online operators status
        $active_operators = \Cache::get('ddce.active_operators', []);
        $now = time();
        $online_operators = [];
        foreach ($active_operators as $u_id => $last_seen) {
            if ($now - $last_seen < 120) {
                $status = \Cache::get('ddce.operator.' . $u_id);
                if ($status) {
                    $user = \App\User::find($u_id);
                    if ($user) {
                        $photo_url = $user->getPhotoUrl(false);
                        $online_operators[] = [
                            'name' => $user->getFullName(),
                            'photo' => !empty($photo_url) ? $photo_url : asset('/img/default-avatar.png'),
                            'status' => $status['status'],
                            'updated_at' => $status['updated_at']
                        ];
                    }
                }
            }
        }

        return view('ddchatextended::admin/dashboard', array_merge($data, [
            'recent_chats' => $recent_chats,
            'online_operators' => $online_operators
        ]));
    }

    /**
     * Global Live View page.
     */
    public function globalLiveView()
    {
        $mailboxes = auth()->user()->mailboxesCanView(true);
        if (empty($mailboxes) || count($mailboxes) == 0) {
            return redirect()->route('conversations.index');
        }

        $mailbox = $mailboxes->first();
        $widget_settings = DDChat::getWidgetSettings($mailbox->id);

        return view('ddchatextended::admin/global_live_view', [
            'mailbox' => $mailbox,
            'mailboxes' => $mailboxes,
            'widget_settings' => $widget_settings,
        ]);
    }

    /**
     * Global Settings page.
     */
    public function globalSettings()
    {
        $mailboxes = auth()->user()->mailboxesCanView(true);
        if (empty($mailboxes) || count($mailboxes) == 0) {
            return redirect()->route('conversations.index');
        }

        $mailbox = $mailboxes->first();
        $canned_responses = \Option::get('ddchatextended.global_canned_responses', []);

        return view('ddchatextended::admin/global_settings', [
            'mailbox' => $mailbox,
            'mailboxes' => $mailboxes,
            'canned_responses' => $canned_responses,
        ]);
    }

    /**
     * Save global settings.
     */
    public function globalSettingsSave(Request $request)
    {
        $action = $request->input('chat_action');

        if ($action === 'save_canned_responses') {
            $responses = $request->input('responses', []);
            
            // Filter out empty rows
            $filtered = [];
            foreach ($responses as $row) {
                if (!empty($row['title']) && !empty($row['body'])) {
                    $filtered[] = [
                        'title' => trim($row['title']),
                        'body' => trim($row['body']),
                        'category' => trim($row['category'] ?? '')
                    ];
                }
            }

            \Option::set('ddchatextended.global_canned_responses', $filtered);
            \Session::flash('flash_success_floating', __('Global Quick Replies saved'));
        }

        return redirect()->route('ddchatextended.global_settings');
    }

    /**
     * Global Live View AJAX requests.
     */
    public function globalLiveViewAjax(Request $request)
    {
        $action = $request->input('action');
        $mailboxes = auth()->user()->mailboxesCanView(true);
        $allowed_mailbox_ids = $mailboxes->pluck('id')->toArray();

        if ($action === 'get_visitors') {
            $active_visitors = \Cache::get('ddce.active_visitors', []);
            $now = time();
            $updated_visitors = [];
            $visitor_list = [];

            foreach ($active_visitors as $v_id => $last_ping) {
                if ($now - $last_ping < 45) {
                    $visitor = \Cache::get('ddce.v.' . $v_id);
                    if ($visitor) {
                        $updated_visitors[$v_id] = $last_ping;

                        if (empty($visitor['mailbox_id']) || !in_array($visitor['mailbox_id'], $allowed_mailbox_ids)) {
                            continue;
                        }

                        $duration = '0s';
                        if (!empty($visitor['first_seen'])) {
                            $diff = max(0, $now - (int)$visitor['first_seen']);
                            if ($diff < 60) {
                                $duration = $diff . 's';
                            } elseif ($diff < 3600) {
                                $duration = floor($diff / 60) . 'm';
                            } else {
                                $duration = floor($diff / 3600) . 'h ' . floor(($diff % 3600) / 60) . 'm';
                            }
                        }
                        $visitor['duration_friendly'] = $duration;

                        $visitor['is_typing'] = \Cache::has('ddce.typing.v.' . $v_id);

                        $invite = \Cache::get('ddce.invite.' . $v_id);
                        $visitor['invite_status'] = $invite ? 'invited' : 'none';

                        $visitor_list[] = $visitor;
                    }
                }
            }
            \Cache::put('ddce.active_visitors', $updated_visitors, now()->addHours(1));

            return response()->json([
                'status' => 'success',
                'visitors' => $visitor_list
            ]);
        }

        if ($action === 'invite') {
            $visitor_id = $request->input('visitor_id');
            $message = $request->input('message');

            if (empty($visitor_id) || empty($message)) {
                return response()->json(['status' => 'error', 'msg' => 'Missing parameter'], 400);
            }

            $visitor = \Cache::get('ddce.v.' . $visitor_id);
            if (!$visitor || (!empty($visitor['mailbox_id']) && !in_array($visitor['mailbox_id'], $allowed_mailbox_ids))) {
                return response()->json(['status' => 'error', 'msg' => 'Unauthorized'], 403);
            }

            \Cache::put('ddce.invite.' . $visitor_id, [
                'message' => $message,
                'operator_id' => auth()->id(),
                'operator_name' => auth()->user()->getFullName(),
                'timestamp' => time()
            ], now()->addMinutes(2));

            return response()->json(['status' => 'success']);
        }

        return response()->json(['status' => 'error', 'msg' => 'Unknown action'], 400);
    }

    /**
     * Live View page.
     */
    public function liveView($mailbox_id)
    {
        $data = $this->getCommonData($mailbox_id);
        $settings_mailbox_id = $data['is_all_mailboxes']
            ? ($data['allowed_mailbox_ids'][0] ?? 0)
            : $mailbox_id;
        $data['widget_settings'] = $settings_mailbox_id ? DDChat::getWidgetSettings($settings_mailbox_id) : [];

        return view('ddchatextended::admin/live_view', $data);
    }

    /**
     * Live View AJAX requests.
     */
    public function liveViewAjax(Request $request, $mailbox_id)
    {
        $action = $request->input('action');
        $is_all = ((string)$mailbox_id === 'all');
        $mailboxes = auth()->user()->mailboxesCanView(true);
        $allowed_mailbox_ids = $mailboxes->pluck('id')->map(function ($id) {
            return (int)$id;
        })->toArray();
        $mailbox_names_by_id = $mailboxes->pluck('name', 'id')->toArray();

        if ($action === 'get_visitors') {
            $active_visitors = \Cache::get('ddce.active_visitors', []);
            $now = time();
            $updated_visitors = [];
            $visitor_list = [];

            foreach ($active_visitors as $v_id => $last_ping) {
                if ($now - $last_ping < 45) {
                    $visitor = \Cache::get('ddce.v.' . $v_id);
                    if ($visitor) {
                        $updated_visitors[$v_id] = $last_ping;

                        if ($is_all) {
                            if (!empty($visitor['mailbox_id']) && !in_array((int)$visitor['mailbox_id'], $allowed_mailbox_ids, true)) {
                                continue;
                            }
                        } else {
                            // Filter by mailbox_id (allow empty for legacy support)
                            if (!empty($visitor['mailbox_id']) && (int)$visitor['mailbox_id'] !== (int)$mailbox_id) {
                                continue;
                            }
                        }

                        if (empty($visitor['mailbox_name']) && !empty($visitor['mailbox_id'])) {
                            $visitor['mailbox_name'] = $mailbox_names_by_id[(int)$visitor['mailbox_id']] ?? '-';
                        }

                        // Calculate active duration
                        $duration = '0s';
                        if (!empty($visitor['first_seen'])) {
                            $diff = max(0, $now - (int)$visitor['first_seen']);
                            if ($diff < 60) {
                                $duration = $diff . 's';
                            } elseif ($diff < 3600) {
                                $duration = floor($diff / 60) . 'm';
                            } else {
                                $duration = floor($diff / 3600) . 'h ' . floor(($diff % 3600) / 60) . 'm';
                            }
                        }
                        $visitor['duration_friendly'] = $duration;

                        // Check if visitor is typing
                        $visitor['is_typing'] = \Cache::has('ddce.typing.v.' . $v_id);

                        // Check if operator invited visitor
                        $invite = \Cache::get('ddce.invite.' . $v_id);
                        $visitor['invite_status'] = $invite ? 'invited' : 'none';

                        $visitor_list[] = $visitor;
                    }
                }
            }
            \Cache::put('ddce.active_visitors', $updated_visitors, now()->addHours(1));

            return response()->json([
                'status' => 'success',
                'visitors' => $visitor_list
            ]);
        }

        if ($action === 'invite') {
            $visitor_id = $request->input('visitor_id');
            $message = $request->input('message');

            if (empty($visitor_id) || empty($message)) {
                return response()->json(['status' => 'error', 'msg' => 'Missing parameter'], 400);
            }

            if ($is_all) {
                $visitor = \Cache::get('ddce.v.' . $visitor_id);
                if (!$visitor || (!empty($visitor['mailbox_id']) && !in_array((int)$visitor['mailbox_id'], $allowed_mailbox_ids, true))) {
                    return response()->json(['status' => 'error', 'msg' => 'Unauthorized'], 403);
                }
            }

            \Cache::put('ddce.invite.' . $visitor_id, [
                'message' => $message,
                'operator_id' => auth()->id(),
                'operator_name' => auth()->user()->getFullName(),
                'timestamp' => time()
            ], now()->addMinutes(2));

            return response()->json(['status' => 'success']);
        }

        if ($action === 'get_canned_responses') {
            $canned_responses = \Option::get('ddchatextended.global_canned_responses', []);
            return response()->json([
                'status' => 'success',
                'canned_responses' => $canned_responses
            ]);
        }

        if ($action === 'poll_chat_console') {
            $conversation_id = $request->input('conversation_id');
            $last_thread_id = (int)$request->input('last_thread_id', 0);
            
            $conversation = Conversation::findOrFail($conversation_id);
            
            // Check if visitor is typing
            $visitor_id = \Cache::get('ddce.chat_visitor.' . $conversation->id);
            $is_typing = false;
            if ($visitor_id) {
                $is_typing = \Cache::has('ddce.typing.v.' . $visitor_id);
            }
            
            // Fetch any new threads added since last check
            $new_threads = [];
            $threads_query = $conversation->threads();
            if ($last_thread_id > 0) {
                $threads_query->where('id', '>', $last_thread_id);
            }

            $threads = $threads_query->orderBy('created_at', 'asc')->get();
            foreach ($threads as $t) {
                if ($t->type == Thread::TYPE_LINEITEM) {
                    continue;
                }
                $is_op = ($t->type == Thread::TYPE_MESSAGE || $t->type == Thread::TYPE_NOTE);
                $new_threads[] = [
                    'id' => $t->id,
                    'body' => $t->body,
                    'is_operator' => $is_op,
                    'sender_name' => $t->user ? $t->user->getFullName() : ($t->customer ? $t->customer->getFullName(true) : __('Visitor')),
                    'created_time' => $t->created_at->format('H:i')
                ];
            }
            
            // Mark operator read status to highest thread ID ONLY if tab is focused
            if ($request->input('is_focused')) {
                $latest_t = Thread::where('conversation_id', $conversation->id)->orderBy('id', 'desc')->first();
                if ($latest_t) {
                    \Cache::put('ddce.read.op.' . $conversation->id, $latest_t->id, now()->addDays(30));
                }
            }
            $last_read_v = \Cache::get('ddce.read.v.' . $conversation->id, 0);

            return response()->json([
                'status' => 'success',
                'is_typing' => $is_typing,
                'last_read_v' => $last_read_v,
                'new_threads' => $new_threads
            ]);
        }

        return response()->json(['status' => 'error', 'msg' => 'Unknown action'], 400);
    }

    /**
     * Active chats.
     */
    public function activeChats(Request $request, $mailbox_id = null)
    {
        if ($mailbox_id === null && $request->route('mailbox_id')) {
            $mailbox_id = $request->route('mailbox_id');
        }

        $data = $this->getCommonData($mailbox_id);

        $chats_query = Conversation::with(['mailbox', 'customer', 'user'])
            ->where('type', Conversation::TYPE_CHAT)
            ->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])
            ->orderBy('updated_at', 'desc');

        if ($data['is_all_mailboxes']) {
            $chats_query->whereIn('mailbox_id', $data['allowed_mailbox_ids']);
        } else {
            $chats_query->where('mailbox_id', $mailbox_id);
        }

        $chats = $chats_query->get();

        if ($request->ajax() || $request->input('ajax')) {
            $html = view('ddchatextended::admin/partials/active_chats_table', array_merge($data, [
                'chats' => $chats
            ]))->render();

            return response()->json([
                'status' => 'success',
                'count' => $chats->count(),
                'active_chats_count' => $data['active_chats_count'],
                'unread_chats_count' => $data['unread_chats_count'],
                'html' => $html
            ]);
        }

        return view('ddchatextended::admin/active_chats', array_merge($data, [
            'chats' => $chats
        ]));
    }



    /**
     * Settings.
     */
    public function settings($mailbox_id)
    {
        if ((string)$mailbox_id === 'all') {
            return redirect()->route('ddchatextended.global_settings');
        }

        $data = $this->getCommonData($mailbox_id);
        $widget_settings = DDChat::getWidgetSettings($mailbox_id);

        if (!empty($widget_settings)) {
            $widget_settings['id'] = DDChat::encodeMailboxId($mailbox_id);
        }

        // Fetch CustomerSync configs if module active
        $sync_configs = [];
        if (\Module::isActive('customersync')) {
            $sync_configs = \Modules\CustomerSync\Entities\CustomerSyncConfig::where('is_active', true)->get();
        }

        return view('ddchatextended::admin/settings', array_merge($data, [
            'widget_settings' => $widget_settings,
            'locales' => \Helper::getAllLocales(),
            'sync_configs' => $sync_configs
        ]));
    }

    /**
     * Settings save.
     */
    public function settingsSave(Request $request, $mailbox_id)
    {
        $mailbox = Mailbox::findOrFail($mailbox_id);
        $chat_action = $request->input('chat_action');

        if ($chat_action === 'save_widget') {
            $settings = $request->widget ?? [];

            unset($settings['_token']);
            unset($settings['chat_action']);

            // Remove empty
            foreach ($settings as $i => $value) {
                if ($value === '' || $value === null) {
                    unset($settings[$i]);
                }
            }

            if (empty($settings['color'])) {
                $settings['color'] = '#0068bd';
            }
            
            // Handle checkboxes
            $settings['show_branding'] = $request->has('widget.show_branding');
            $settings['silent_tracking'] = $request->has('widget.silent_tracking');

            try {
                DDChat::saveWidgetSettings($mailbox_id, $settings);
                \Session::flash('flash_success_floating', __('Widget settings saved'));
            } catch (\Exception $e) {
                \Session::flash('flash_error_floating', $e->getMessage());
            }
        }



        return redirect()->route('ddchatextended.settings', ['mailbox_id' => $mailbox_id]);
    }

    /**
     * Widget code.
     */
    public function widgetCode($mailbox_id)
    {
        if ((string)$mailbox_id === 'all') {
            $mailboxes = auth()->user()->mailboxesCanView(true);
            if (empty($mailboxes) || count($mailboxes) === 0) {
                abort(403, 'No mailbox access');
            }
            return redirect()->route('ddchatextended.widget_code', ['mailbox_id' => $mailboxes[0]->id]);
        }

        $data = $this->getCommonData($mailbox_id);
        $widget_settings = DDChat::getWidgetSettings($mailbox_id);

        if (!empty($widget_settings)) {
            $widget_settings['id'] = DDChat::encodeMailboxId($mailbox_id);
        }

        $sync_config = null;
        if (\Module::isActive('customersync') && !empty($widget_settings['sync_config_id'])) {
            $sync_config = \Modules\CustomerSync\Entities\CustomerSyncConfig::find($widget_settings['sync_config_id']);
        }

        return view('ddchatextended::admin/widget_code', array_merge($data, [
            'widget_settings' => $widget_settings,
            'sync_config' => $sync_config
        ]));
    }

    /**
     * Set operator status heartbeat or typing status.
     */
    public function operatorStatus(Request $request)
    {
        $user_id = auth()->id();

        // Always update operator active timestamp on any request/ping
        $active_operators = \Cache::get('ddce.active_operators', []);
        $active_operators[$user_id] = time();
        \Cache::put('ddce.active_operators', $active_operators, now()->addHours(24));

        // Handle operator typing indicator
        $conv_id = $request->input('conversation_id');
        if ($conv_id) {
            \Cache::put('ddce.typing.o.' . $conv_id, true, now()->addSeconds(5));
            return response()->json(['status' => 'success']);
        }

        $status = $request->input('status', 'offline');
        if (!in_array($status, ['online', 'away', 'offline'], true)) {
            $status = 'offline';
        }

        \Cache::put('ddce.operator.' . $user_id, [
            'status' => $status,
            'updated_at' => time()
        ], now()->addHours(24));

        return response()->json([
            'status' => 'success',
            'operator_status' => $status
        ]);
    }

    /**
     * Get rendered sidebar HTML for AJAX replace.
     */
    public function getSidebarHtml($mailbox_id)
    {
        $data = $this->getCommonData($mailbox_id);
        
        return response()->json([
            'status' => 'success',
            'html' => view('ddchatextended::admin/partials/sidebar', $data)->render()
        ]);
    }

    /**
     * Standalone Conversation View page.
     */
    public function viewConversation($mailbox_id, $id)
    {
        $data = $this->getCommonData($mailbox_id);
        
        $conversation = Conversation::where('mailbox_id', $mailbox_id)
            ->where('id', $id)
            ->where('type', Conversation::TYPE_CHAT)
            ->firstOrFail();

        // Mark notifications as read for the current operator
        $user = auth()->user();
        try {
            $mark_read_result = $user->unreadNotifications()
                ->where('data', 'like', '%"conversation_id":'.$conversation->id.'%')
                ->update(['read_at' => now()]);
            if ($mark_read_result) {
                $user->clearWebsiteNotificationsCache();
            }
        } catch (\Exception $e) {
            // Ignore notification marking errors
        }

        // Mark conversation read in cache by operator
        $latest_t = Thread::where('conversation_id', $conversation->id)->orderBy('id', 'desc')->first();
        if ($latest_t) {
            \Cache::put('ddce.read.op.' . $conversation->id, $latest_t->id, now()->addDays(30));
        }

        // Get sorted thread messages (excluding line items/actions for simpler display if wanted, but including is safer)
        $threads = $conversation->threads()->orderBy('created_at', 'asc')->get();

        // Load canned responses
        $canned_responses = \Option::get('ddchatextended.global_canned_responses', []);

        // Get assignable operators
        $assignable_users = $data['mailbox']->usersAssignable();

        // Breadcrumbs & Status
        $visitor_id = \Cache::get('ddce.chat_visitor.' . $conversation->id);
        $breadcrumbs = [];
        $is_online = false;
        if ($visitor_id) {
            $v_data = \Cache::get('ddce.v.' . $visitor_id, []);
            $breadcrumbs = $v_data['pages'] ?? \Cache::get('ddce.breadcrumbs.' . $visitor_id, []);
            $last_ping = \Cache::get('ddce.active_visitors', [])[$visitor_id] ?? 0;
            $is_online = (time() - $last_ping < 45);
        }

        // Load CRM custom fields if available
        $crm_fields = [];
        $customer = $conversation->customer;
        if ($customer && (\Module::isActive('crm') || \Module::isActive('Crm'))) {
            try {
                $crm_fields = \Modules\Crm\Entities\CustomerField::getCustomerFieldsWithValues($customer->id);
            } catch (\Exception $e) {
                // Ignore
            }
        }

        return view('ddchatextended::admin/conversation', array_merge($data, [
            'conversation' => $conversation,
            'threads' => $threads,
            'canned_responses' => $canned_responses,
            'assignable_users' => $assignable_users,
            'breadcrumbs' => $breadcrumbs,
            'is_online' => $is_online,
            'customer' => $customer,
            'crm_fields' => $crm_fields
        ]));
    }

    /**
     * Send operator reply.
     */
    public function reply(Request $request, $mailbox_id, $id)
    {
        $conversation = Conversation::where('mailbox_id', $mailbox_id)
            ->where('id', $id)
            ->where('type', Conversation::TYPE_CHAT)
            ->firstOrFail();

        $attachments = $request->file('attachments') ?? [];
        $body = trim($request->input('body', ''));
        if ($body === '' && empty($attachments)) {
            return back()->with('flash_error', __('Reply cannot be empty.'));
        }

        $thread_data = [
            'type' => Thread::TYPE_MESSAGE,
            'user_id' => auth()->id(),
            'body' => $body ?: __('Attachment'),
        ];
        if (!empty($attachments)) {
            $thread_data['attachments'] = $attachments;
            $thread_data['attachments_upload_mode'] = \Helper::UPLOAD_MODE_DEFAULT;
        }

        // Create Operator message thread using createExtended
        $thread = Thread::createExtended($thread_data, $conversation, null);

        // Auto-change status back to active when replying
        if ($conversation->status != Conversation::STATUS_ACTIVE) {
            $conversation->changeStatus(Conversation::STATUS_ACTIVE, auth()->user());
        }

        if ($request->ajax() || $request->wantsJson() || $request->input('ajax')) {
            return response()->json([
                'status' => 'success',
                'thread' => [
                    'id' => $thread->id,
                    'body' => $thread->body,
                    'is_operator' => true,
                    'sender_name' => auth()->user()->getFullName(),
                    'created_time' => $thread->created_at->format('H:i')
                ]
            ]);
        }

        return back()->with('flash_success', __('Reply sent successfully.'));
    }

    /**
     * Close / Resolve chat.
     */
    public function close(Request $request, $mailbox_id, $id)
    {
        $conversation = Conversation::where('mailbox_id', $mailbox_id)
            ->where('id', $id)
            ->where('type', Conversation::TYPE_CHAT)
            ->firstOrFail();

        // Change status to closed
        $conversation->changeStatus(Conversation::STATUS_CLOSED, auth()->user());

        // Automatically email transcript if enabled or if customer has email
        if ($conversation->customer_email) {
            $this->sendTranscriptToCustomer($conversation);
        }

        return redirect()->route('ddchatextended.active_chats', ['mailbox_id' => $mailbox_id])
            ->with('flash_success', __('Chat closed and resolved.'));
    }

    /**
     * Delete chat permanently.
     */
    public function delete(Request $request, $mailbox_id, $id)
    {
        $conversation = Conversation::where('mailbox_id', $mailbox_id)
            ->where('id', $id)
            ->where('type', Conversation::TYPE_CHAT)
            ->firstOrFail();

        $conversation->threads()->delete();
        $conversation->delete();

        return redirect()->route('ddchatextended.active_chats', ['mailbox_id' => $mailbox_id])
            ->with('flash_success', __('Chat deleted permanently.'));
    }

    /**
     * Assign chat to operator.
     */
    public function assign(Request $request, $mailbox_id, $id)
    {
        $conversation = Conversation::where('mailbox_id', $mailbox_id)
            ->where('id', $id)
            ->where('type', Conversation::TYPE_CHAT)
            ->firstOrFail();

        $new_user_id = (int) $request->input('user_id');
        $conversation->changeUser($new_user_id, auth()->user());

        return back()->with('flash_success', __('Chat assignee updated.'));
    }

    /**
     * Email chat transcript.
     */
    private function sendTranscriptToCustomer($conversation)
    {
        try {
            $threads = $conversation->threads()->orderBy('created_at', 'asc')->get();
            $transcript_html = '<h3>Chat Transcript - Ticket #' . $conversation->number . '</h3>';
            
            foreach ($threads as $t) {
                if ($t->type == Thread::TYPE_LINEITEM) {
                    continue;
                }
                $sender = $t->user ? $t->user->getFullName() : ($t->customer ? $t->customer->getFullName(true) : __('Visitor'));
                $transcript_html .= '<p><strong>[' . $t->created_at->format('H:i:s') . '] ' . htmlspecialchars($sender) . ':</strong> ' . $t->body . '</p>';
            }
            
            $email_to = $conversation->customer_email;
            \Mail::send([], [], function ($message) use ($email_to, $transcript_html, $conversation) {
                $message->to($email_to)
                    ->subject('Chat Transcript - #' . $conversation->number)
                    ->setBody($transcript_html, 'text/html');
            });
        } catch (\Exception $e) {
            \Log::error('Error sending auto chat transcript: ' . $e->getMessage());
        }
    }
}
