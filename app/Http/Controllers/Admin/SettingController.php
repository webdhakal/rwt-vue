<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Models\Store;
use App\Models\Option;
use App\Models\Plugin;
use App\Models\WebHook;
use App\Models\Logistic;
use Illuminate\Support\Str;
use App\Models\ManagePlugin;
use Illuminate\Http\Request;
use App\Helpers\GetImageColor;
use App\Models\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\ManagePaymentGateway;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class SettingController extends Controller
{

    public function index()
    {
        $page = request('page');
        return match ($page) {
            'social' => $this->social(),
            'label' => $this->label(),
            'store' => $this->store(),
            'plugins' => $this->plugins(),
            'payment_gateway' => $this->paymentGateway(),
            'webhook' => $this->webhook(),
            'custom_domain' => $this->custom_domain(),
            default => $this->general(),
        };
    }

    private function general()
    {
        $options = Option::whereIn(
            'key',
            [
                'logo',
                'company_name',
                'company_slogan',
                'address',
                'phone',
                'email',
                'favicon',
                'logo_footer',
            ]
        )->get()
            ->pluck('value', 'key');
        $options['logo'] = $options['logo'] ? Storage::url('uploads/' . $options['logo']) : route('logo.main.image', 'orderflow.png');
        $options['logo_footer'] = route('logo.main.image', $options['logo_footer'] ?? 'orderflow.png');
        $options['favicon'] = route('logo.main.image', $options['favicon'] ?? 'favicon.png');

        return Inertia::render('Admin/Settings/Pages/General', [
            'options' => $options,
        ]);
    }

    private function label()
    {
        $options = Option::whereIn(
            'key',
            [
                'default_store',
                'default_label',
                'print_product_label',
                'print_product_label_logistic'

            ]
        )->get()
            ->pluck('value', 'key');
        $options['print_product_label'] = ($options['print_product_label'] ?? 0) == 1;


        return Inertia::render('Admin/Settings/Pages/Label', [
            'options' => $options,
            'stores' => Store::get(['id', 'name']),
        ]);
    }

    private function social()
    {
        $options = Option::whereIn(
            'key',
            [
                'facebook',
                'twitter',
                'whatsapp',
                'linkedin',
                'youtube',
                'instagram'
            ]
        )->get()
            ->pluck('value', 'key');

        return Inertia::render('Admin/Settings/Pages/Social', [
            'options' => $options,
        ]);
    }

    private function store()
    {
        $options = Option::whereIn(
            'key',
            [
                'enable_website',
                'color',
                'currency',
                'default_delivery_charge',
                'auto_dispatch_riders',
                'auto_pickup',
            ]
        )->get()
            ->pluck('value', 'key');
        $options['enable_website'] = ($options['enable_website'] ?? 0) == 1;
        $options['auto_dispatch_riders'] = ($options['auto_dispatch_riders'] ?? 0) == 1;
        $options['auto_pickup'] = ($options['auto_pickup'] ?? 1) == 1;


        return Inertia::render('Admin/Settings/Pages/Store', [
            'options' => $options,
            'stores' => Store::get(['id', 'name']),
        ]);
    }

    private function plugins()
    {
        $managePlugins = ManagePlugin::where('status', 1)->get();
        $plugins = Plugin::with('manage_plugin')->get()->keyBy('manage_plugin_id');

        $merged = $managePlugins->map(function ($managePlugin) use ($plugins) {
            $plugin = $plugins->get($managePlugin->id);
            $managePlugin->preference = $plugin ? $plugin->data : null;
            $managePlugin->local_status = $plugin?->status ?? 1;
            return $managePlugin;
        });

        $installed = $merged->filter(fn($item) => $item['preference'] !== null)->values();
        $available = $merged->filter(fn($item) => $item['preference'] === null)->values();

        return Inertia::render('Admin/Settings/Pages/Plugin', [
            'installed' => $installed,
            'available' => $available,
        ]);
    }


    private function custom_domain()
    {
        return Inertia::render(
            'Admin/Settings/Pages/CustomDomain',
            [
                'options' => [
                    'current' => route('home'),
                    'custom_domain' => Option::where('key', 'custom_domain')->first()?->value ?? '',
                ]
            ],
        );
    }

    private function paymentGateway()
    {

        $managePaymentGateways = ManagePaymentGateway::where('status', 1)->get();
        $paymentGateways = PaymentGateway::with('manage_gateway')->get()->keyBy('manage_payment_gateway_id');

        $merged = $managePaymentGateways->map(function ($managePaymentGateway) use ($paymentGateways) {
            $paymentGateway = $paymentGateways->get($managePaymentGateway->id);
            $managePaymentGateway->auth = $paymentGateway ? $paymentGateway->auth : null;
            $managePaymentGateway->qr = $paymentGateway?->qr ?? '';
            $managePaymentGateway->qr_mode = $paymentGateway?->qr_mode ?? 0;
            $managePaymentGateway->local_status = $paymentGateway?->status ?? 1;
            $managePaymentGateway->instructions = $managePaymentGateway?->attributes['instructions'] ?? '';
            return $managePaymentGateway;
        });

        $installed = $merged->filter(fn($item) => $item['auth'] !== null)->values();
        $available = $merged->filter(fn($item) => $item['auth'] === null)->values();

        return Inertia::render('Admin/Settings/Pages/PaymentGateway', [
            'installed' => $installed,
            'available' => $available,
        ]);
    }

    private function webhook()
    {
        $webhooks = WebHook::get();
        $logistics = Logistic::with('user:id,name')->where('manage_logistic_id', '!=', 0)->get();
        return Inertia::render('Admin/Settings/Pages/WebHook', [
            'logistics' => $logistics,
            'webhooks' => $webhooks
        ]);
    }


    public function storeInfo(Request $request)
    {
        $data = $request->only([
            'logo',
            'company_name',
            'company_slogan',
            'address',
            'phone',
            'email',
            'favicon',
            'facebook',
            'twitter',
            'whatsapp',
            'linkedin',
            'youtube',
            'instagram',
            'enable_website',
            'color',
            'currency',
            'default_delivery_charge',
            'default_store',
            'default_label',
            'print_product_label',
            'print_product_label_logistic',
            'auto_dispatch_riders',
            'auto_pickup',

            'default-header-page',
            'default-footer-page',
            'default-home-page',


            // plugins
            'gtm_id',
            'whatsapp_chat',
            'meta_loader',

            'custom_domain',
        ]);

        // if meta_loader allow only meta tag
        if (($data['meta_loader'] ?? '') != null) {
            $data['meta_loader'] = strip_tags($data['meta_loader'], '<meta>');
        }

        foreach ($data as $key => $value) {
            Option::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
        return redirect()->back()->with('success', 'Settings updated successfully.');
    }

    public function generate_webhook(Request $request)
    {
        $request->validate([
            'logistic_id' => 'required'
        ]);
        $secret_key = Str::random(20);
        $token = Str::random(64);
        WebHook::updateOrCreate([
            'tenant_id' => tenant('id'),
            'integration_id' => $request->logistic_id
        ], [
            'secret_key' => $secret_key,
            'token' => $token
        ]);

        return redirect()->back()->with('success', ' Token generate successfully.');
    }

    public function storeImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'logo.0' => 'required|mimes:png|max:2048',
            'key' => 'in:logo,logo_footer,favicon'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->with('error', 'Changes not uploaded due to invalid file.');
        }

        $fileName = time() . '.' . $request->logo[0]->extension();

        // Store file using the configured disk (MinIO/S3)
        $filePath = Storage::putFileAs('uploads', $request->logo[0], $fileName);
        Option::updateOrCreate(
            ['key' => $request->key],
            ['value' => $fileName]
        );

        if ($request->key == 'logo') {
            $colors = ['#000000'];
            if (config('app.env') == 'production') {
                $colors = GetImageColor::getDominantColor(route('logo.main.image', $fileName));
            }

            Option::updateOrCreate(
                ['key' => 'color'],
                ['value' => $colors[0]]
            );
        }

        return redirect()->back()->with('success', ucfirst($request->key) . ' uploaded successfully.');
    }
}
