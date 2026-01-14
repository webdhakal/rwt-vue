<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Modules\General\Entities\StaticOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class SettingController extends Controller
{

    public function index()
    {
        $page = request('page');
        return match ($page) {
            'social' => $this->social(),
            'plugins' => $this->plugins(),
            default => $this->general(),
        };
    }

    private function general()
    {
        $options = StaticOption::whereIn(
            'option_name',
            [
                'company_slogan',
                'address',
                'phone',
                'email',
                'contact_phone',
                'contact_email',
            ]
        )->get()
            ->pluck('option_value', 'option_name');

        return Inertia::render('Backend/Settings/Pages/General', [
            'options' => $options,
        ]);
    }

    private function social()
    {
        $options = StaticOption::whereIn(
            'option_name',
            [
                'facebook',
                'twitter',
                'whatsapp',
                'linkedin',
                'youtube',
                'instagram'
            ]
        )->get()
            ->pluck('option_value', 'option_name');

        return Inertia::render('Backend/Settings/Pages/Social', [
            'options' => $options,
        ]);
    }

    private function plugins()
    {
        $options = StaticOption::whereIn(
            'option_name',
            [
                'facebook',
                'twitter',
                'whatsapp',
                'linkedin',
                'youtube',
                'instagram'
            ]
        )->get()
            ->pluck('option_value', 'option_name');

        return Inertia::render('Backend/Settings/Pages/Plugin', [
            'options' => $options,
        ]);
    }


    public function storeInfo(Request $request)
    {
        $data = $request->only([
            'company_slogan',
            'address',
            'phone',
            'email',
            'contact_phone',
            'contact_email',
            'facebook',
            'twitter',
            'whatsapp',
            'linkedin',
            'youtube',
            'instagram'
        ]);

        foreach ($data as $key => $value) {
            StaticOption::updateOrCreate(
                ['option_name' => $key],
                ['option_value' => $value]
            );
        }
        return redirect()->back()->with('success', 'Settings updated successfully.');
    }


    public function storeImage(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'logo.0' => 'required|mimes:png|max:2048',
            'key' => 'in:logo,favicon'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->with('error', 'Changes not uploaded due to invalid file.');
        }

        $fileName = time() . '.' . $request->logo[0]->extension();
        $request->logo[0]->move(storage_path('uploads/'), $fileName);
        Settings::updateOrCreate(
            ['key' => $request->key],
            ['value' => $fileName]
        );

        return redirect()->back()->with('success', ucfirst($request->key) . ' uploaded successfully.');
    }

    public function getMainLogoImage($filename)
    {
        try {
            return response()->file(storage_path('uploads' . DIRECTORY_SEPARATOR . $filename));
        } catch (\Exception $exception) {

            abort('404');
        }
    }
}
