<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GuideVideoController extends Controller
{
    public function __invoke(string $audience): BinaryFileResponse
    {
        $path = resource_path("videos/panduan/{$audience}.mp4");

        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'video/mp4'])->setPrivate();
    }
}
