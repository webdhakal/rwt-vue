<?php

use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Modules\General\Entities\SiteSetting;

if (App::environment('local')) {
    Route::get('site-setting', function () {
        $setting = SiteSetting::first();
        return $setting;
    });

    Route::get('x-clean-product', function () {
        // Permanently delete soft-deleted products older than 30 days
        Modules\Ecommerce\Entities\Product::onlyTrashed()
            // ->where('deleted_at', '<', Carbon::now()->subDays(30))
            ->whereNotNull('deleted_at')
            ->forceDelete();

        dd('Force deleted products');
    });

    Route::get('preview/{view}', function (Request $request, string $view) {

        $baseView = "mail.$view";

        $type = $request->query('type'); // html | markdown | null (auto)

        $data = mailPreviewData($view);

        // 🔵 Force HTML
        if ($type === 'html') {
            abort_unless(View::exists($baseView), 404, 'HTML mail view not found');
            return view($baseView, $data);
        }

        // 🔵 Force Markdown
        if ($type === 'markdown') {
            abort_unless(View::exists($baseView), 404, 'Markdown mail view not found');
            $markdown = new Markdown(view(), config('mail.markdown'));
            return $markdown->render($baseView, $data);
        }

        // 🟡 AUTO MODE (default)
        // Prefer HTML if available
        if (View::exists($baseView)) {
            return view($baseView, $data);
        }

        // Fallback to Markdown
        $markdown = new Markdown(view(), config('mail.markdown'));
        return $markdown->render($baseView, $data);
    });
}
