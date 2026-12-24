<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Chat\ChatController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\NotificationController;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

/**
 * Answers the cashier screen's background reads in one request.
 *
 * Every part runs the same controller method, with the same permission checks,
 * as its own address does; a part that fails never affects the others.
 */
class PosPulseController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $asked = $request->validate([
            'parts' => ['required', 'array', 'max:5'],
            'parts.*' => ['nullable', 'string', 'max:500'],
            'etags' => ['sometimes', 'array', 'max:5'],
            'etags.*' => ['nullable', 'string', 'max:200'],
        ]);

        $answers = [];
        foreach (array_intersect_key($this->readers(), $asked['parts']) as $name => $read) {
            $answers[$name] = $this->answer($request, $read,
                (string) ($asked['parts'][$name] ?? ''), $asked['etags'][$name] ?? null);
        }

        return response()->json(['parts' => (object) $answers])
            ->header('Cache-Control', 'private, no-store');
    }

    /** @return array<string, Closure(Request): SymfonyResponse> */
    private function readers(): array
    {
        return [
            'alerts' => fn (Request $part) => app(RestaurantPosController::class)->qrOrders($part),
            'ready' => function (Request $part) {
                Gate::authorize('orders.view'); // The route's own middleware.

                return app(RestaurantPosController::class)->kitchenReadyOrders($part);
            },
            'catalog' => fn (Request $part) => app(RestaurantPosController::class)->catalog($part),
            'chat' => fn (Request $part) => app(ChatController::class)->unreadCount($part),
            'notifications' => fn (Request $part) => app(NotificationController::class)->checkNew($part),
        ];
    }

    private function answer(Request $request, Closure $read, string $query, ?string $etag): array
    {
        parse_str($query, $input);
        $part = $request->duplicate($input);
        $part->headers->remove('If-None-Match');
        if ($etag) {
            $part->headers->set('If-None-Match', $etag);
        }

        try {
            $response = $read($part);
        } catch (Throwable $exception) {
            report($exception); // Expected refusals (403, 422) are not logged by Laravel.
            $response = app(\Illuminate\Contracts\Debug\ExceptionHandler::class)->render($part, $exception);
        }

        $body = $response->getStatusCode() === Response::HTTP_NOT_MODIFIED
            ? null
            : json_decode((string) $response->getContent());

        return ['status' => $response->getStatusCode(), 'etag' => $response->headers->get('ETag'), 'body' => $body];
    }
}
