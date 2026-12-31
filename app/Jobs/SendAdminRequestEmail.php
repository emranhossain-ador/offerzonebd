<?php

namespace App\Jobs;

use App\Mail\AdminRequestSubmitted;
use App\Support\AdminNotificationRecipients;
use App\Support\AdminRequestEmailData;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class SendAdminRequestEmail implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;
    public int $timeout = 30;
    public int $uniqueFor = 600;

    public function __construct(
        public string $requestType,
        public int|string $requestId,
    ) {
        // Defensive even if a future caller dispatches while inside a transaction.
        $this->afterCommit();
    }

    public function uniqueId(): string
    {
        $keyType = in_array($this->requestType, ['order', 'sim_package_order', 'public_package_order', 'gaming_order'], true)
            ? 'order'
            : $this->requestType;

        return $keyType . ':' . (string) $this->requestId;
    }

    /** @return list<int> */
    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(
        AdminNotificationRecipients $recipients,
        AdminRequestEmailData $emailData,
    ): void {
        $emails = $recipients->validEmails();

        if ($emails === []) {
            Log::warning('Admin request email skipped because no valid recipients are configured.', [
                'request_type' => $this->requestType,
                'request_id' => (string) $this->requestId,
            ]);

            return;
        }

        $details = $emailData->forRequest($this->requestType, $this->requestId);

        if ($details === null) {
            Log::warning('Admin request email skipped because the persisted request could not be found.', [
                'request_type' => $this->requestType,
                'request_id' => (string) $this->requestId,
            ]);

            return;
        }

        $mail = Mail::to($emails[0]);

        if (count($emails) > 1) {
            $mail->bcc(array_slice($emails, 1));
        }

        $mail->send(new AdminRequestSubmitted($details));

        Log::info('Admin request email handed to mail transport.', [
            'request_type' => $this->requestType,
            'request_id' => (string) $this->requestId,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Admin request email delivery exhausted its queue attempts.', [
            'request_type' => $this->requestType,
            'request_id' => (string) $this->requestId,
            'exception' => $exception ? $exception::class : 'unknown',
            'attempts' => $this->attempts(),
            'smtp_status' => $this->smtpStatusCode($exception),
        ]);
    }

    private function smtpStatusCode(?Throwable $exception): ?int
    {
        if (! $exception instanceof TransportExceptionInterface) {
            return null;
        }

        $code = $exception->getCode();

        return is_int($code) && $code >= 100 && $code <= 599 ? $code : null;
    }
}
