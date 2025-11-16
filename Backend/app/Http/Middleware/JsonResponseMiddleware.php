<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\ResponseFactory;
use Illuminate\Support\ViewErrorBag;

class JsonResponseMiddleware
{
    /**
     * @var ResponseFactory
     */
    protected $responseFactory;

    /**
     * JsonResponseMiddleware constructor.
     */
    public function __construct(ResponseFactory $responseFactory)
    {
        $this->responseFactory = $responseFactory;
    }

    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // First, set the header so any other middleware knows we're
        // dealing with a should-be JSON response.
        $request->headers->set('Accept', 'application/json');

        // Get the response
        $response = $next($request);
        if ($response instanceof RedirectResponse) {
            $data = $response->getSession()->all();
            unset($data['_flash']);
            if (array_key_exists('errors', $data) && $data['errors'] instanceof ViewErrorBag) {
                $data['errors'] = $data['errors']->toArray();
                if (!array_key_exists('message', $data)) {
                    $data['message'] = "The given data was invalid.";
                }
            }
            $response = $this->responseFactory->json(
                $data,
                200,
                array_merge($response->headers->all(), ['content-type' => 'application/json'])
            );
        }

        // If the response is not strictly a JsonResponse, we make it
        if (!$response instanceof JsonResponse) {
            $response = $this->responseFactory->json(
                $response->getOriginalContent()->getData(),
                $response->status(),
                array_merge($response->headers->all(), ['content-type' => 'application/json'])
            );
        }

        return $response;
    }
}