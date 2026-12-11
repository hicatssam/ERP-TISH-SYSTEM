<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderFollowupNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PosOrderFollowupNoteController extends Controller
{
    private function authorizeAccess(Request $request, Order $order): void
    {
        $user = $request->user();

        abort_unless($user, 403);

        abort_unless(
            $user->isAdmin() ||
            $user->can('restaurant_pos.orders.notes.create'),
            403
        );

        Gate::forUser($user)->authorize('view', $order);

        abort_unless(
            $order->restaurant_service_type !== null,
            404
        );
    }

    private function canAdd(Order $order): bool
    {
        return in_array(
            $order->statusValue(),
            ['confirmed', 'completed'],
            true
        );
    }

    private function serializeNote(OrderFollowupNote $note): array
    {
        return [
            'id' => $note->id,
            'body' => $note->body,
            'author_name' => $note->author_name,
            'print_on_invoice' => $note->print_on_invoice,
            'created_at' => $note->created_at
                ?->timezone('Asia/Gaza')
                ->format('Y-m-d H:i'),
        ];
    }

    public function index(Request $request, Order $order)
    {
        $this->authorizeAccess($request, $order);

        return response()->json([
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'can_add' => $this->canAdd($order),
            'can_print' => (bool) $order->invoice?->isActive(),
            'notes' => OrderFollowupNote::query()
                ->where('order_id', $order->id)
                ->orderByDesc('id')
                ->get()
                ->map(fn ($note) => $this->serializeNote($note))
                ->values(),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Order $order)
    {
        $this->authorizeAccess($request, $order);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'print_on_invoice' => ['sometimes', 'boolean'],
            'request_token' => ['required', 'uuid'],
        ]);

        $body = trim($data['body']);

        if ($body === '') {
            throw ValidationException::withMessages([
                'body' => 'يرجى كتابة الملاحظة.',
            ]);
        }

        $print = (bool) ($data['print_on_invoice'] ?? false);

        $note = DB::transaction(function () use (
            $request, $order, $data, $body, $print
        ) {
            $locked = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            $this->authorizeAccess($request, $locked);

            $existing = OrderFollowupNote::query()
                ->where('order_id', $locked->id)
                ->where('request_token', $data['request_token'])
                ->first();

            if ($existing) {
                abort_unless(
                    (int) $existing->created_by ===
                        (int) $request->user()->id &&
                    $existing->body === $body &&
                    $existing->print_on_invoice === $print,
                    409
                );

                return $existing;
            }

            if (!$this->canAdd($locked)) {
                throw ValidationException::withMessages([
                    'order' => 'يمكن إضافة الملاحظات للطلبات المؤكدة والمكتملة فقط.',
                ]);
            }

            if ($print && !$locked->invoice?->isActive()) {
                throw ValidationException::withMessages([
                    'print_on_invoice' => 'لا توجد فاتورة فعالة لهذا الطلب.',
                ]);
            }

            return OrderFollowupNote::query()->create([
                'order_id' => $locked->id,
                'created_by' => $request->user()->id,
                'author_name' => mb_substr(
                    trim((string) $request->user()->name)
                        ?: trim((string) $request->user()->username)
                        ?: ('موظف #' . $request->user()->id),
                    0,
                    255
                ),
                'body' => $body,
                'print_on_invoice' => $print,
                'request_token' => $data['request_token'],
            ]);
        }, 3);

        return response()->json([
            'message' => 'تم حفظ الملاحظة بنجاح.',
            'note' => $this->serializeNote($note),
        ], $note->wasRecentlyCreated ? 201 : 200);
    }
}
