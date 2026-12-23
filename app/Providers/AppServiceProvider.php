<?php

namespace App\Providers;

use App\Models\TicketAttachment;
use App\Policies\AttachmentPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        Gate::policy(TicketAttachment::class, AttachmentPolicy::class);

        $this->configureRateLimiters();

        Queue::failing(function (JobFailed $event): void {
            Log::error('queue.job.failed', [
                'connection' => $event->connectionName,
                'queue' => $event->job->getQueue(),
                'job' => $event->job->resolveName(),
                'exception' => $event->exception::class,
                'message' => $event->exception->getMessage(),
            ]);
        });
    }

    private function configureRateLimiters(): void
    {
        $limiters = [
            'login' => [
                'max' => 5,
                'key' => fn (Request $request): string => mb_strtolower(trim((string) $request->input('email', ''))).'|'.$request->ip(),
                'message' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam 1 menit.',
            ],
            'register' => [
                'max' => 5,
                'key' => fn (Request $request): string => (string) $request->ip(),
                'message' => 'Terlalu banyak percobaan pendaftaran. Silakan coba lagi dalam 1 menit.',
            ],
            'password-reset' => [
                'max' => 5,
                'key' => fn (Request $request): string => mb_strtolower(trim((string) $request->input('email', ''))).'|'.$request->ip(),
                'message' => 'Terlalu banyak permintaan atur ulang kata sandi. Silakan coba lagi dalam 1 menit.',
            ],
            'verification-resend' => [
                'max' => 3,
                'key' => fn (Request $request): string => (string) ($request->user()?->id ?: $request->ip()),
                'message' => 'Terlalu banyak permintaan kirim ulang email verifikasi. Silakan coba lagi dalam 1 menit.',
            ],
            'ticket-create' => [
                'max' => 10,
                'key' => fn (Request $request): string => (string) ($request->user()?->id ?: $request->ip()),
                'message' => 'Terlalu banyak pembuatan Ticket dalam waktu singkat. Silakan coba lagi dalam 1 menit.',
            ],
            'message-create' => [
                'max' => 20,
                'key' => fn (Request $request): string => (string) ($request->user()?->id ?: $request->ip()),
                'message' => 'Terlalu banyak pengiriman balasan Message dalam waktu singkat. Silakan coba lagi dalam 1 menit.',
            ],
        ];

        foreach ($limiters as $name => $config) {
            RateLimiter::for($name, fn (Request $request) => Limit::perMinute($config['max'])
                ->by(($config['key'])($request))
                ->response(fn (Request $req, array $headers): Response => $this->throttleResponse($req, $headers, $config['message']))
            );
        }
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    private function throttleResponse(Request $request, array $headers, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS, $headers);
        }

        return response()->view('errors.429', ['message' => $message], Response::HTTP_TOO_MANY_REQUESTS, $headers);
    }
}
