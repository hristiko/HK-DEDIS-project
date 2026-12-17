<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Http\Exception\HttpException;
use Cake\Http\Response;
use Cake\Log\Log;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

class ApiErrorsMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!str_starts_with($request->getUri()->getPath(), '/api/')) return $handler->handle($request);
        try {
            return $handler->handle($request);
        } catch (Throwable $e) {
            $code = $e instanceof HttpException ? $e->getCode() : 500;
            if ($code >= 500) Log::error($e->getMessage());
            $message = match ($code) {
                400 => 'Invalid request.',
                403 => 'Invalid request token. Reload the page.',
                404 => 'Resource not found.',
                405 => 'Method not allowed.',
                default => 'Unable to process the request.',
            };
            return (new Response())->withStatus($code)->withType('application/json')
                ->withHeader('Cache-Control', 'no-store')
                ->withStringBody(json_encode(['status' => 'error', 'message' => $message]));
        }
    }
}
