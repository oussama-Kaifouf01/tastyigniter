<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class InjectOrderAlarmScript
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only inject script for admin pages
        $path = $request->path();
        if (!str_starts_with($path, 'admin') && !str_starts_with($path, '/admin')) {
            return $response;
        }

        // Only inject for HTML responses
        if (!$response instanceof \Illuminate\Http\Response || 
            !str_contains($response->headers->get('Content-Type', ''), 'text/html')) {
            return $response;
        }

        $content = $response->getContent();

        // Inject script before closing body tag
        $script = '<script src="' . asset('js/order-alarm.js') . '"></script>';
        
        if (strpos($content, '</body>') !== false) {
            $content = str_replace('</body>', $script . "\n</body>", $content);
        } elseif (strpos($content, '</html>') !== false) {
            $content = str_replace('</html>', $script . "\n</html>", $content);
        } else {
            // If no body/html tag found, append at the end
            $content .= $script;
        }

        $response->setContent($content);

        return $response;
    }
}
