<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

final class SetLocaleFromHeader
{
    /**
     * @param  list<string>  $supportedLocales
     */
    public function __construct(
        private readonly array $supportedLocales = ['en'],
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Accept-Language');

        if (is_string($header) && $header !== '') {
            $locale = strtolower(substr($header, 0, 2));

            if (in_array($locale, $this->supportedLocales, true)) {
                App::setLocale($locale);
            }
        }

        return $next($request);
    }
}
