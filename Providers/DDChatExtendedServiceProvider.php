<?php

namespace Modules\DDChatExtended\Providers;

use App\Mailbox;
use App\Thread;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Factory;

// Module alias.
define('DDCHATEXTENDED_MODULE', 'ddchatextended');

class DDChatExtendedServiceProvider extends ServiceProvider
{
    const CHANNEL = 1;

    /**
     * List of mailboxes by ids.
     */
    public static $mailboxes_ids = [];

    /**
     * Indicates if loading of the provider is deferred.
     *
     * @var bool
     */
    protected $defer = false;

    /**
     * Boot the application events.
     *
     * @return void
     */
    public function boot()
    {
        // Dynamically adjust APP_URL and ForceRootUrl based on current trusted Host header
        try {
            $request = request();
            if ($request) {
                $host = $request->header('Host') ?? $request->getHost();
                if ($host) {
                    $trusted = env('APP_TRUSTED_HOSTS') ?: '';
                    $trusted_array = array_map('trim', explode(',', $trusted));
                    
                    // Always trust the default APP_URL host
                    $default_host = parse_url(config('app.url'), PHP_URL_HOST);
                    if ($default_host) {
                        $trusted_array[] = $default_host;
                    }
                    
                    if (in_array($host, $trusted_array)) {
                        $scheme = $request->isSecure() ? 'https' : 'http';
                        $newUrl = $scheme . '://' . $host;
                        
                        config(['app.url' => $newUrl]);
                        \URL::forceRootUrl($newUrl);
                    }
                }
            }
        } catch (\Exception $e) {
            // Prevent bootstrap crash
        }

        $this->registerConfig();
        $this->registerViews();
        $this->registerFactories();
        $this->hooks();
    }

    /**
     * Module hooks.
     */
    public function hooks()
    {
        // Add module's CSS file to the application layout.
        \Eventy::addFilter('stylesheets', function($styles) {
            $styles[] = \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/css/module.css';
            $styles[] = \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/css/bootstrap-colorpicker.css';
            return $styles;
        });

        // Add module's JS file to the application layout.
        \Eventy::addFilter('javascripts', function($javascripts) {
            $javascripts[] = \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/js/bootstrap-colorpicker.js';
            $javascripts[] = \Module::getPublicPath(DDCHATEXTENDED_MODULE).'/js/module.js';
            return $javascripts;
        });

        // Add top-level "Chat" menu item to the header navbar
        \Eventy::addAction('menu.append', function () {
            if (!auth()->check()) {
                return;
            }
            $mailboxes = auth()->user()->mailboxesCanView(true);
            if (empty($mailboxes) || count($mailboxes) == 0) {
                return;
            }
            $dashboardUrl = route('ddchatextended.dashboard.redirect');
            $liveViewUrl = route('ddchatextended.global_live_view');
            $isActive = \App\Misc\Helper::menuSelectedHtml('ddchatextended');
            
            $settingsHtml = '';
            if (auth()->user()->isAdmin()) {
                $globalSettingsUrl = route('ddchatextended.global_settings');
                $settingsHtml = '<li><a href="'.$globalSettingsUrl.'"><i class="glyphicon glyphicon-cog" style="margin-right: 5px;"></i> '.__('Settings').'</a></li>';
            }
            
            echo '<li class="dropdown '.$isActive.'">'.
                 '<a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">'.
                 '<i class="glyphicon glyphicon-comment"></i> '.__('Chat').' <span class="caret"></span>'.
                 '</a>'.
                 '<ul class="dropdown-menu">'.
                 '<li><a href="'.$dashboardUrl.'"><i class="glyphicon glyphicon-dashboard" style="margin-right: 5px;"></i> '.__('Dashboard').'</a></li>'.
                 '<li><a href="'.$liveViewUrl.'"><i class="glyphicon glyphicon-eye-open" style="margin-right: 5px;"></i> '.__('Live View (Global)').'</a></li>'.
                 $settingsHtml.
                 '</ul>'.
                 '</li>';
        });

        // Register route names for active-state highlighting
        \Eventy::addFilter('menu.selected', function ($menu) {
            $menu['ddchatextended'] = [
                'ddchatextended.dashboard.redirect',
                'ddchatextended.dashboard',
                'ddchatextended.live_view',
                'ddchatextended.active_chats',
                'ddchatextended.settings',
                'ddchatextended.widget_code',
                'ddchatextended.global_live_view',
                'ddchatextended.global_settings',
                'ddchatextended.global_settings.save',
            ];

            // If viewing a conversation of type CHAT, highlight the Chat navbar tab!
            try {
                $route = \Route::current();
                if ($route && $route->getName() === 'conversations.view') {
                    $id = $route->parameter('id');
                    if ($id) {
                        $conversation = \App\Conversation::find($id);
                        if ($conversation && $conversation->type == \App\Conversation::TYPE_CHAT) {
                            $menu['ddchatextended'][] = 'conversations.view';
                        }
                    }
                }
            } catch (\Exception $e) {
                // Prevent issues during bootstrap
            }

            return $menu;
        });

        // Clear cache on thread reply
        \Eventy::addAction('conversation.user_replied_can_undo', function($conversation, $thread) {
            $thread_ids = Thread::where('conversation_id', $conversation->id)->pluck('id');

            foreach ($thread_ids as $thread_id) {
                \Cache::forget('ddchatextended.threads_'.$thread_id);
            }
        }, 20, 2);

        \Eventy::addFilter('channel.name', function($name, $channel) {
            if ($name) {
                return $name;
            }
            if ($channel == self::CHANNEL) {
                return __('Chat');
            } else {
                return $name;
            }
        }, 20, 2);

        \Eventy::addFilter('channels.list', function($channels) {
            $channels[self::CHANNEL] = __('Chat');
            return $channels;
        });
    }

    /**
     * Returns a shorter value than encrypt().
     */
    public static function encodeMailboxId($id)
    {
        return crc32(config('app.key').'ddchatextended'.$id);
    }

    public static function decodeMailboxId($encoded_id, $extra_salt = '')
    {
        if (!empty(self::$mailboxes_ids[$encoded_id])) {
            return self::$mailboxes_ids[$encoded_id];
        }

        $mailboxes = Mailbox::get();

        foreach ($mailboxes as $mailbox) {
            $cur_encoded_id = self::encodeMailboxId($mailbox->id);
            
            if ($cur_encoded_id == $encoded_id) {
                self::$mailboxes_ids[$cur_encoded_id] = $mailbox;
                return $mailbox;
            }
        }

        return null;
    }

    public static function encryptId($id)
    {
        return encrypt($id);
    }

    public static function decryptId($encrypted_id)
    {
        try {
            return decrypt($encrypted_id ?? '');
        } catch (\Exception $e) {
            \Helper::logException($e);
        }
        return null;
    }

    public static function getWidgetScriptUrl($mailbox_id, $include_version = false)
    {
        $url = config('app.url').\Module::getPublicPath(DDCHATEXTENDED_MODULE).'/js/widget.js';

        if ($include_version) {
            $module = \Module::findByAlias(DDCHATEXTENDED_MODULE);
            if ($module) {
                $url .= '?v='.substr(crc32($module->get('version').config('app.key')), 0, 4);
            }
        }

        return $url;
    }

    public static function saveWidgetSettings($mailbox_id, $settings)
    {
        return \Option::set(DDCHATEXTENDED_MODULE.'.widget_settings_'.$mailbox_id, $settings);
    }  

    public static function getWidgetSettings($mailbox_id)
    {
        return \Option::get(DDCHATEXTENDED_MODULE.'.widget_settings_'.$mailbox_id, []);
    }

    public static function getDefaultWidgetSettings()
    {
        return [
            'id' => '',
            'custom_name' => '',
            'welcome_message' => '',
            'enter_to_send' => '1',
            'color' => '#0068bd',
            'position' => 'br',
            'locale' => '',
            'require' => [],
            'visitor_name' => '',
            'visitor_email' => '',
            'visitor_phone' => '',
            'sync_config_id' => '',
            'show_branding' => true,
            'silent_tracking' => false,
            'visitors_poll_interval' => 5
        ];
    }

    public static function sanitizeColor($color)
    {
        if (!is_string($color)) {
            return '';
        }
        $color = trim($color);

        if (preg_match('/^#[0-9a-f]{3,8}$/i', $color)
            || preg_match('/^(rgb|hsl)a?\(\s*[0-9.]+%?\s*(,\s*[0-9.]+%?\s*){2,3}\)$/i', $color)
            || preg_match('/^[a-z]{3,30}$/i', $color)
        ) {
            return $color;
        }

        return '';
    }

    public static function sanitizeBackUrl($url)
    {
        if (!is_string($url)) {
            return '';
        }
        $url = trim($url);

        if ($url === '' || mb_strlen($url) > 2000) {
            return '';
        }
        // Reject whitespace, control characters and backslashes to prevent browser URL normalization bypasses.
        if (preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            return '';
        }
        if (preg_match('#^https?://[^/?\\#]+#i', $url) || preg_match('#^/(?!/)#', $url)) {
            return $url;
        }

        return '';
    }

    /**
     * Identify Customer via CustomerSync signed payload
     */
    public static function identifyCustomerFromPayload($payload, $signature, $mailbox_id)
    {
        if (!\Module::isActive('customersync')) {
            return null;
        }

        $settings = self::getWidgetSettings($mailbox_id);
        $config_id = $settings['sync_config_id'] ?? null;

        if (!$config_id) {
            $config = \Modules\CustomerSync\Entities\CustomerSyncConfig::where('is_active', true)->first();
        } else {
            $config = \Modules\CustomerSync\Entities\CustomerSyncConfig::find($config_id);
        }

        if (!$config || !$config->is_active) {
            return null;
        }

        $payloadStr = (string)($payload ?? '');
        $secretKey  = (string)($config->secret_key ?? '');
        $expected   = hash_hmac('sha256', $payloadStr, $secretKey);
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $data = json_decode(base64_decode($payload), true);
        if (!$data || empty($data['email'])) {
            return null;
        }

        $sanitizedEmail = \App\Email::sanitizeEmail($data['email']);
        $emailRecord = \App\Email::where('email', $sanitizedEmail)->first();
        $customer = $emailRecord ? $emailRecord->customer : null;

        if (!$customer) {
            $customer = new \App\Customer();
            $customer->save();

            $emailRecord = new \App\Email();
            $emailRecord->email = \App\Email::sanitizeLength($sanitizedEmail);
            $emailRecord->customer()->associate($customer);
            $emailRecord->save();
        }

        $mapping = $config->field_mapping ?? [];
        $overwrite = $config->overwrite_existing;
        $standard_fields = ['first_name', 'last_name', 'company', 'phone', 'address', 'city', 'state', 'zip', 'country'];

        foreach ($mapping as $sourceKey => $fsField) {
            if (!isset($data[$sourceKey]) || !in_array($fsField, $standard_fields)) {
                continue;
            }

            $value = trim($data[$sourceKey]);
            if (empty($value)) {
                continue;
            }

            if ($fsField === 'phone') {
                if ($overwrite || empty($customer->phones)) {
                    $customer->setPhones([$value]);
                }
            } else {
                if ($overwrite || empty($customer->{$fsField})) {
                    $customer->{$fsField} = $value;
                }
            }
        }

        $customer->save();

        if (\Module::isActive('crm')) {
            try {
                foreach ($mapping as $sourceKey => $fsField) {
                    if (!isset($data[$sourceKey]) || strpos($fsField, 'cf_') !== 0) {
                        continue;
                    }

                    $cfId = (int)str_replace('cf_', '', $fsField);
                    $value = trim($data[$sourceKey]);

                    if (empty($value)) {
                        continue;
                    }

                    $existing = \Modules\Crm\Entities\CustomerCustomerField::where('customer_id', $customer->id)
                        ->where('customer_field_id', $cfId)
                        ->first();

                    if (!$existing) {
                        \Modules\Crm\Entities\CustomerCustomerField::create([
                            'customer_id'       => $customer->id,
                            'customer_field_id' => $cfId,
                            'value'             => $value,
                        ]);
                    } elseif ($overwrite || empty(trim($existing->value))) {
                        $existing->value = $value;
                        $existing->save();
                    }
                }
            } catch (\Exception $e) {
                \Log::error('DDChatExtended CRM mapping error: ' . $e->getMessage());
            }
        }

        return $customer;
    }
    
    /**
     * Register the service provider.
     *
     * @return void
     */
    public function register()
    {
        $this->registerTranslations();
    }

    /**
     * Register config.
     *
     * @return void
     */
    protected function registerConfig()
    {
        $this->publishes([
            __DIR__.'/../Config/config.php' => config_path('ddchatextended.php'),
        ], 'config');
        $this->mergeConfigFrom(
            __DIR__.'/../Config/config.php', 'ddchatextended'
        );
    }

    /**
     * Register views.
     *
     * @return void
     */
    public function registerViews()
    {
        $viewPath = resource_path('views/modules/ddchatextended');
        $sourcePath = __DIR__.'/../Resources/views';

        $this->publishes([
            $sourcePath => $viewPath
        ],'views');

        $this->loadViewsFrom(array_merge(array_map(function ($path) {
            return $path . '/modules/ddchatextended';
        }, \Config::get('view.paths')), [$sourcePath]), 'ddchatextended');
    }

    /**
     * Register translations.
     *
     * @return void
     */
    public function registerTranslations()
    {
        $this->loadJsonTranslationsFrom(__DIR__ .'/../Resources/lang');
    }

    /**
     * Register an additional directory of factories.
     */
    public function registerFactories()
    {
        if (! app()->environment('production')) {
            app(Factory::class)->load(__DIR__ . '/../Database/factories');
        }
    }

    /**
     * Get the services provided by the provider.
     *
     * @return array
     */
    public function provides()
    {
        return [];
    }
}
