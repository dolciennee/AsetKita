<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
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

        // Jika token CSRF kedaluwarsa (HTTP 419, mis. halaman lama / klik ganda saat login),
        // arahkan kembali secara halus alih-alih menampilkan halaman putih 419.
        $this->renderable(function (HttpExceptionInterface $e, $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi halaman telah kedaluwarsa.'], 419);
            }

            if (auth()->check()) {
                return redirect()->route(auth()->user()->isStaff() ? 'admin.dashboard' : 'user.dashboard');
            }

            return redirect()
                ->route('login')
                ->withInput($request->except('password', 'password_confirmation', '_token'))
                ->withErrors(['email' => 'Sesi halaman telah kedaluwarsa. Silakan coba masuk lagi.']);
        });
    }
}
