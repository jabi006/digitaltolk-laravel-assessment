<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Translations\TranslationExportService;
use App\Support\TagNormalizer;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TranslationExportController extends Controller
{
    public function __invoke(
        Request $request,
        string $locale,
        TranslationExportService $translationExportService
    ): Response {
        $export = $translationExportService->export(
            strtolower($locale),
            TagNormalizer::normalize($request->input('tags'))
        );
        $quotedEtag = '"'.$export['etag'].'"';

        if ($request->header('If-None-Match') === $quotedEtag) {
            return response('', Response::HTTP_NOT_MODIFIED, [
                'Cache-Control' => 'public, no-cache',
                'ETag' => $quotedEtag,
            ]);
        }

        $response = response($export['body'], Response::HTTP_OK, [
            'Content-Type' => 'application/json',
            'Cache-Control' => 'public, no-cache',
            'Surrogate-Control' => 'max-age=60, stale-while-revalidate=30',
            'ETag' => $quotedEtag,
        ]);

        if ($export['last_modified'] !== null) {
            $response->setLastModified(new \DateTimeImmutable($export['last_modified']));
        }

        return $response;
    }
}
