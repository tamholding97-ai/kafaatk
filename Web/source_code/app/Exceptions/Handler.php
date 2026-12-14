<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Throwable;

use function abort;
use function globalSetting;
use function response;
use function strpos;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->renderable(function (RouteNotFoundException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or missing named route.',
                ], 404);
            }
        });

        $this->renderable(function (AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'result' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }
        });

        $this->renderable(function (NotFoundHttpException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'The requested API endpoint could not be found.',
                ], 404);
            }
        });

    }

    public function report(Throwable $exception)
    {
        if (strpos($exception->getMessage(), 'Tenant could not be identified on domain') !== false) {
            abort(
                response(_trans('common.Tenant Could not be found! Or if you subscribe then waiting for approval').'. '._trans('common.If you have any query please feel free to reach out at this mail: ').globalSetting('email', 'brand'), 404));
        }

        parent::report($exception);
    }
}
