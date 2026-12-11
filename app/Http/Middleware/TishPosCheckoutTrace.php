<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

final class TishPosCheckoutTrace
{
    public function handle(Request $request, Closure $next)
    {
        $isSale = $request->isMethod('POST')
            && $request->is('restaurant/pos/orders');

        $isPreview = $request->isMethod('GET')
            && $request->is('restaurant/pos/cart-availability');

        if (!$isSale && !$isPreview) {
            return $next($request);
        }

        $trace = (string) Str::uuid();

        $context = [
            'trace' => $trace,
            'stage' => $isSale ? 'SALE' : 'PREFLIGHT',
            'location_id' => $request->integer('location_id'),
            'item_count' => count((array)$request->input('items',[])),
        ];

        $started = microtime(true);

        $write = static function ($message,$data) {
            try {
                Log::build([
                    'driver' => 'single',
                    'path' => storage_path(
                        'logs/tish-pos-checkout-v34.log'
                    ),
                    'level' => 'info',
                ])->info($message,$data);
            } catch (Throwable $ignored) {
                // Diagnostics must never interrupt a sale.
            }
        };

        $write('POS_REQUEST',$context);

        try {

            $response = $next($request);

            $context['status'] = $response->getStatusCode();

            $context['user_id'] = $request->user()?->id;

            $context['duration_ms'] = round(
                (microtime(true)-$started)*1000
            );

            $contentType = (string)$response
                ->headers->get('Content-Type');

            if (str_contains($contentType,'json')) {

                $data = json_decode(
                    $response->getContent(),true
                );

                if (is_array($data)) {

                    $context['ok'] = $data['ok'] ?? null;

                    $context['order_id'] =
                        $data['order_id'] ?? null;

                    $context['order_number'] =
                        $data['order_number'] ?? null;

                    $context['unavailable_ids'] =
                        $data['unavailable_ids'] ?? [];

                    $context['ingredient_shortages'] =
                        $data['ingredient_shortages'] ?? [];

                    $context['error_fields'] = array_keys(
                        (array)($data['errors'] ?? [])
                    );

                    if ($context['status'] === 422) {

                        $context['validation_errors'] =
                            $data['errors'] ?? [];
                    }
                }
            }

            $write('POS_RESPONSE',$context);

            $response->headers->set(
                'X-Tish-POS-Trace',$trace
            );

            return $response;

        } catch (Throwable $error) {

            $context['exception'] = get_class($error);

            $context['exception_message'] =
                mb_substr($error->getMessage(),0,500);

            $context['file'] = $error->getFile();

            $context['line'] = $error->getLine();

            $write('POS_EXCEPTION',$context);

            throw $error;
        }
    }
}
