<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class DebugRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        // 🔍 DEBUG: Log COMPLETO da requisição
        Log::info('=============== REQUEST DEBUG ===============');
        Log::info('URL:', [$request->fullUrl()]);
        Log::info('Method:', [$request->method()]);
        Log::info('Headers:', $request->headers->all());
        Log::info('Query Parameters:', $request->query->all());
        Log::info('Body Parameters:', $request->request->all());
        Log::info('JSON Input:', $request->json()->all());
        Log::info('Raw Content:', [$request->getContent()]);
        Log::info('Files:', $request->allFiles());
        Log::info('IP Address:', [$request->ip()]);
        Log::info('User Agent:', [$request->userAgent()]);
        Log::info('Content Type:', [$request->header('Content-Type')]);
        Log::info('Authorization:', [$request->header('Authorization')]);
        Log::info('=============================================');

        $response = $next($request);

        // 🔍 DEBUG: Log da resposta
        Log::info('=============== RESPONSE DEBUG ==============');
        Log::info('Status Code:', [$response->getStatusCode()]);
        Log::info('Response Headers:', $response->headers->all());
        Log::info('Response Content:', [$response->getContent()]);
        Log::info('=============================================');

        return $response;
    }
}