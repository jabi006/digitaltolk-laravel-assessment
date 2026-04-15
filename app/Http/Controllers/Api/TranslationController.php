<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Translation\SearchTranslationsRequest;
use App\Http\Requests\Translation\StoreTranslationRequest;
use App\Http\Requests\Translation\UpdateTranslationRequest;
use App\Http\Resources\TranslationResource;
use App\Models\Translation;
use App\Repositories\TranslationRepository;
use App\Services\Translations\TranslationService;
use App\Support\TagNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TranslationController extends Controller
{
    public function index(
        SearchTranslationsRequest $request,
        TranslationRepository $translationRepository
    ): AnonymousResourceCollection {
        $translations = $translationRepository->search([
            ...$request->validated(),
            'tags' => TagNormalizer::normalize($request->input('tags')),
        ]);

        return TranslationResource::collection($translations);
    }

    public function store(
        StoreTranslationRequest $request,
        TranslationService $translationService
    ): JsonResponse {
        $translation = $translationService->create($request->validated());

        return TranslationResource::make($translation)
            ->response()
            ->setStatusCode(JsonResponse::HTTP_CREATED);
    }

    public function show(Translation $translation): TranslationResource
    {
        $translation->loadMissing(['locale', 'translationKey.tags']);

        return TranslationResource::make($translation);
    }

    public function update(
        UpdateTranslationRequest $request,
        Translation $translation,
        TranslationService $translationService
    ): TranslationResource {
        return TranslationResource::make(
            $translationService->update($translation, $request->validated())
        );
    }
}
