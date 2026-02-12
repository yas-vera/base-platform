<?php

// app/Http/Middleware/InjectRequestData.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InjectRequestData
{
    public function handle(Request $request, Closure $next)
    {
        // 1. Generar un ID único para esta petición
        $requestId = (string) Str::uuid();

        // 2. Usar un "Processor" para añadir este ID a TODOS los logs de esta petición
        Log::withContext([
            'request_id' => $requestId,
        ]);

        // Opcional: También puedes añadir el ID a la cabecera de la respuesta
        // para poder rastrearlo desde el cliente (frontend).
        $response = $next($request);
        $response->headers->set('X-Request-ID', $requestId);

        return $response;
    }
}
