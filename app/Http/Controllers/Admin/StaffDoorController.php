<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Support\StaffDoor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffDoorController extends Controller
{
    /** The private link itself: remembers this device and goes to the sign-in page. */
    public function open(string $key): RedirectResponse
    {
        abort_unless(StaffDoor::opensWith($key), 404);

        return redirect()->route('login')->withCookie(StaffDoor::cookie())
            ->withHeaders(['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer']);
    }

    public function show(Request $request): View
    {
        abort_unless($request->user()->isAdmin(), 403);

        return view('admin.settings.staff-door', ['on' => StaffDoor::isOn(), 'link' => StaffDoor::isOn() ? StaffDoor::link() : null]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);
        $action = $request->validate(['action' => ['required', 'in:on,off,renew']])['action'];

        match ($action) {
            'on' => StaffDoor::turnOn(),
            'off' => StaffDoor::turnOff(),
            'renew' => StaffDoor::renew(),
        };
        ActivityLogger::log($request->user()->id, 'staff_door.'.$action, 'auth', 'system_settings');

        return redirect()->route('settings.staff-door')->with('success', match ($action) {
            'on' => 'تم تفعيل الحماية. احفظ رابط الموظفين في مكان آمن.',
            'off' => 'تم إيقاف الحماية، وصفحة الدخول مفتوحة للجميع.',
            'renew' => 'تم إنشاء رابط جديد، وتوقف الرابط القديم.',
        });
    }
}
