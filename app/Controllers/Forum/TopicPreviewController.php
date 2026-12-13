<?php

declare(strict_types=1);

namespace App\Controllers\Forum;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\Sanitizer;

class TopicPreviewController extends Controller
{
    public function preview(Request $request): Response
    {
        $this->requireUser();
        $sanitizer = $this->container->make(Sanitizer::class);
        $format = in_array($request->input('content_format'), ['html', 'markdown', 'bbcode'], true)
            ? (string) $request->input('content_format')
            : 'html';

        return $this->json([
            'html' => $sanitizer->render((string) $request->input('content', ''), $format),
        ]);
    }
}
