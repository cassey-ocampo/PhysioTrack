<?php

namespace App\Providers;

use App\Models\Profile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function (ViewInstance $view): void {
            $profilePhotoPath = auth()->check()
                ? Profile::where('user_id', auth()->id())->value('profile_photo_path')
                : null;

            $view->with(
                'sidebarProfilePhotoUrl',
                $profilePhotoPath ? Storage::disk('public')->url($profilePhotoPath) : null,
            );
        });

        $host = request()->getHost();

        if (str_contains($host, 'github.dev') || str_contains($host, 'app.github.dev')) {
            URL::forceScheme('https');
            URL::forceRootUrl('https://'.$host);
        }
    }
}
