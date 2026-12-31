<?php

namespace App\Support;

use App\Jobs\SendAdminRequestEmail;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Log;
use Throwable;

class AdminRequestEmailDispatcher
{
    public function __construct(private Dispatcher $bus)
    {
    }

    /**
     * Queue a single logical email event. Caller supplies a persisted request
     * ID and invokes this only after its transaction has committed.
     */
    public function dispatch(string $requestType, int|string $requestId): void
    {
        try {
            $this->bus->dispatch(new SendAdminRequestEmail($requestType, $requestId));
        } catch (Throwable $exception) {
            // The business request has already committed. Queue/mail failures
            // must not change its success result.
            Log::warning('Admin request email could not be queued.', [
                'request_type' => $requestType,
                'request_id' => (string) $requestId,
                'exception' => $exception::class,
            ]);
        }
    }
}
