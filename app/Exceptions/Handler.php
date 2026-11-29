<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Laravel converts TokenMismatchException → HttpException(419) before renderables run.
        $this->renderable(function (HttpException $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            $message = 'Your session expired. Please refresh and try again.';

            // PHP drops the whole POST body when it exceeds post_max_size; CSRF then fails as 419.
            if (
                $request->isMethod('POST')
                && $request->all() === []
                && (int) $request->server('CONTENT_LENGTH', 0) > 0
            ) {
                $message = 'The form upload was too large and was dropped by the server. Use smaller KYC files (max 4MB each) and try again.';
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 419);
            }

            // Keep the user on the form when still authenticated (common on agent KYC create).
            if ($request->user()) {
                $back = $request->headers->get('referer');
                if (! is_string($back) || $back === '') {
                    $back = url()->previous();
                }

                return redirect()
                    ->to($back)
                    ->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->with('error', $message);
            }

            return redirect()
                ->route('login')
                ->with('status', $message);
        });
    }
}
