<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class TishPublicMenuErrors
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $response = $next($request);

        // TISH-PUBLIC-ERROR-PROTECTION-V27.1

        if (
            !$request->is('menu', 'menu/*') &&
            !$request->routeIs('customer-menu.*')
        ) {
            return $response;
        }

        $status = $response->getStatusCode();

        if ($status < 400) {
            return $response;
        }

        $message = match ($status) {

            401, 419 =>
                'انتهت جلسة الطلب. يرجى تحديث الصفحة.',

            403 =>
                'هذه العملية غير متاحة حاليًا.',

            404 =>
                'هذه الصفحة أو الخدمة غير متاحة.',

            409, 422 =>
                'تعذر إتمام الطلب. يرجى مراجعة اختياراتك والمحاولة مرة أخرى.',

            429 =>
                'يرجى المحاولة بعد قليل.',

            default =>
                'نعتذر، حدث خطأ مؤقت. يرجى المحاولة لاحقًا.',
        };

        $payload = [
            'ok' => false,
            'message' => $message,
        ];

        $contentType = strtolower(
            (string)$response->headers->get('Content-Type')
        );

        if ($response instanceof JsonResponse) {

            $response->setData($payload);

        } elseif (
            $request->expectsJson() ||
            str_contains($contentType, 'json')
        ) {

            $response->setContent(json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE |
                JSON_THROW_ON_ERROR
            ));

            $response->headers->set(
                'Content-Type',
                'application/json; charset=UTF-8'
            );

        } else {

            $safe = htmlspecialchars(
                $message,
                ENT_QUOTES,
                'UTF-8'
            );

            $response->setContent(
                '<!DOCTYPE html><html lang="ar" dir="rtl">'.
                '<head><meta charset="UTF-8">'.
                '<meta name="viewport" content="width=device-width,initial-scale=1">'.
                '<title>TISH</title></head>'.
                '<body style="margin:0;background:#f3e5cd;color:#40291b;'.
                'font-family:Arial,sans-serif;display:grid;place-items:center;'.
                'min-height:100vh;text-align:center">'.
                '<main style="max-width:420px;padding:30px">'.
                '<h1 style="color:#ad190f">TISH</h1>'.
                '<p style="font-size:18px;line-height:1.8">'.
                $safe.'</p></main></body></html>'
            );

            $response->headers->set(
                'Content-Type',
                'text/html; charset=UTF-8'
            );
        }

        foreach ([
            'Content-Length',
            'ETag',
            'Last-Modified',
            'X-Debug-Token',
            'X-Debug-Token-Link',
            'X-Debugbar-Id',
        ] as $header) {
            $response->headers->remove($header);
        }

        $response->headers->set(
            'Cache-Control',
            'no-store, private'
        );

        return $response;
    }
}
