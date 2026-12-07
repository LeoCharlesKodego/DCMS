<?php

namespace App\Providers;

use App\Services\DocumentPreviewConverter;
use App\Services\DocumentPreviewService;
use App\Services\LibreOfficePreviewConverter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DocumentPreviewConverter::class, function ($app) {
            $converter = new LibreOfficePreviewConverter();
            if (! $converter->isAvailable()) {
                return $converter;
            }

            return $converter;
        });

        $this->app->singleton(DocumentPreviewService::class, function ($app) {
            $service = new DocumentPreviewService(
                $app->make(\App\Services\DocumentAuditService::class)
            );
            $service->setConverter($app->make(DocumentPreviewConverter::class));
            return $service;
        });

        $this->app->singleton(\App\Services\DocumentFontReader::class, function ($app) {
            return new \App\Services\DocumentFontReader();
        });
    }

    public function boot(): void
    {
        // Run cleanup at process start and at most once every 5 minutes, never
        // on every request. The first call is made immediately so a long-running
        // process still cleans up, but per-request calls are throttled.
        try {
            app(DocumentPreviewService::class)->cleanupOldTempFiles();
        } catch (\Throwable $e) {
            // Cleanup must never break application boot.
        }
    }
}
