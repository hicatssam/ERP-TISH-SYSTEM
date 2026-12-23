<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OpeningStockDraftController extends Controller
{
    private function owned(Request $request)
    {
        abort_unless($request->user(), 403);

        $query = DB::table('opening_stock_drafts')
            ->where('created_by', $request->user()->id);

        if (!$request->user()->isAdmin()) {
            $location = $request->user()->primaryLocation()?->id;

            $query->where(function ($q) use ($location) {
                $q->whereNull('location_id');

                if ($location) {
                    $q->orWhere('location_id', $location);
                }
            });
        }

        return $query;
    }

    private function checkLocation(Request $request, $location): void
    {
        if (!$location) {
            return;
        }

        abort_unless(
            $request->user()->isAdmin() ||
            (int) $location ===
                (int) $request->user()->primaryLocation()?->id,
            403
        );
    }

    public function index(Request $request)
    {
        $drafts = $this->owned($request)
            ->where('status', 'draft')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get();

        $result = $drafts->map(function ($draft) {
            $payload = json_decode($draft->payload, true);

            return [
                'token' => $draft->token,
                'revision' => $draft->revision,
                'location_id' => $draft->location_id,
                'location_name' => DB::table('locations')
                    ->where('id', $draft->location_id)
                    ->value('name'),
                'opening_date' => $payload['opening_date'] ?? null,
                'items_count' => count($payload['items'] ?? []),
                'updated_at' => $draft->updated_at,
            ];
        });

        return response()->json(['drafts' => $result]);
    }

    public function show(Request $request, string $token)
    {
        $draft = $this->owned($request)
            ->where('token', $token)
            ->where('status', 'draft')
            ->first();

        abort_unless($draft, 404);

        return response()->json([
            'token' => $draft->token,
            'revision' => $draft->revision,
            'payload' => json_decode($draft->payload, true),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'uuid'],
            'revision' => ['required', 'integer', 'min:0'],

            'payload' => [
                'required',
                'array:location_id,opening_date,note,items'
            ],

            'payload.location_id' => [
                'nullable', 'integer', 'exists:locations,id'
            ],

            'payload.opening_date' => [
                'nullable', 'date_format:Y-m-d'
            ],

            'payload.note' => [
                'nullable', 'string', 'max:1000'
            ],

            'payload.items' => [
                'present', 'array', 'max:100'
            ],

            'payload.items.*' => [
                'array:product_id,label,quantity,unit_cost,batch_number,manufacturing_date,expiry_date'
            ],

            'payload.items.*.product_id' => [
                'nullable', 'integer', 'exists:products,id'
            ],

            'payload.items.*.label' => [
                'nullable', 'string', 'max:500'
            ],

            'payload.items.*.quantity' => [
                'nullable', 'numeric', 'min:0', 'max:999999'
            ],

            'payload.items.*.unit_cost' => [
                'nullable', 'numeric', 'min:0', 'max:999999'
            ],

            'payload.items.*.batch_number' => [
                'nullable', 'string', 'max:100'
            ],

            'payload.items.*.manufacturing_date' => [
                'nullable', 'date_format:Y-m-d'
            ],

            'payload.items.*.expiry_date' => [
                'nullable', 'date_format:Y-m-d'
            ],
        ]);

        $payload = $data['payload'];
        $location = $payload['location_id'] ?? null;

        $this->checkLocation($request, $location);

        $encoded = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $revision = DB::transaction(function () use (
            $request, $data, $location, $encoded
        ) {
            $draft = DB::table('opening_stock_drafts')
                ->where('token', $data['token'])
                ->lockForUpdate()
                ->first();

            if (!$draft) {
                abort_unless((int) $data['revision'] === 0, 409);

                DB::table('opening_stock_drafts')->insert([
                    'token' => $data['token'],
                    'created_by' => $request->user()->id,
                    'location_id' => $location,
                    'status' => 'draft',
                    'payload' => $encoded,
                    'revision' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return 1;
            }

            abort_unless(
                (int) $draft->created_by ===
                    (int) $request->user()->id,
                404
            );

            $this->checkLocation($request, $draft->location_id);

            abort_unless($draft->status === 'draft', 409);

            abort_unless(
                (int) $data['revision'] ===
                    (int) $draft->revision,
                409,
                'تم تعديل المسودة من جهاز آخر. أعد فتحها.'
            );

            $next = (int) $draft->revision + 1;

            DB::table('opening_stock_drafts')
                ->where('id', $draft->id)
                ->update([
                    'location_id' => $location,
                    'payload' => $encoded,
                    'revision' => $next,
                    'updated_at' => now(),
                ]);

            return $next;
        });

        return response()->json([
            'ok' => true,
            'token' => $data['token'],
            'revision' => $revision,
        ]);
    }

    public function destroy(Request $request, string $token)
    {
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($request, $token, $data) {
            $draft = $this->owned($request)
                ->where('token', $token)
                ->where('status', 'draft')
                ->lockForUpdate()
                ->first();

            abort_unless($draft, 404);

            abort_unless(
                (int) $draft->revision === (int) $data['revision'],
                409,
                'تم تعديل المسودة. أعد تحميل القائمة.'
            );

            DB::table('opening_stock_drafts')
                ->where('id', $draft->id)
                ->update([
                    'status' => 'cancelled',
                    'revision' => $draft->revision + 1,
                    'updated_at' => now(),
                ]);
        });

        return response()->json(['ok' => true]);
    }
}
