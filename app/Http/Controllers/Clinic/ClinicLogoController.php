<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Models\Clinic;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClinicLogoController extends Controller
{
    /**
     * Serve the clinic logo (public information: it appears on the login
     * screen and the public website). The file lives on the private disk.
     */
    public function __invoke(): StreamedResponse
    {
        $path = Clinic::current()?->logo_path;

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }
}
