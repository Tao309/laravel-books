<?php

namespace App\Services;

use App\Enums\ProcessRunOperation;
use App\Exceptions\ProcessRunException;
use App\Http\Requests\ParsedProducts\SaveParsedProductsRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class ParsedProductsService
{
    public function __construct(
        private ProcessRunService $processRunService,
    ) {}

    public function saveParsedProducts(SaveParsedProductsRequest $request): void
    {
        $operation = ProcessRunOperation::ParsedProductsSaveToStore;

        if ($this->processRunService->isRunning($operation)) {
            throw new ProcessRunException("Operation {$operation->value} is already running");
        }

        $fileName = sprintf(
            '%s-user-%s-%s',
            $request->toDTO()->shop->value,
            $request->user()->id,
            now()->format('Y-m-d-H-i-s-v')
        );

        $lock = Cache::lock("parsed-products:{$fileName}", 60);

        if (! $lock->get()) {
            throw new ProcessRunException("File for {$operation->value} is locked");
        }

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        $this->processRunService->start($operation);
        try {
            $flePath = 'parsed-products/' . $fileName . '.json';

            Storage::disk('local')->put(
                $flePath,
                json_encode($data, JSON_UNESCAPED_UNICODE)
            );
        } catch (\Throwable $e) {
            $this->processRunService->fail($operation);
            throw $e;
        } finally {
            $lock->release();
            $this->processRunService->complete($operation);
        }
    }
}
