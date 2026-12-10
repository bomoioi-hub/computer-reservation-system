<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', [
            'notifications' => AppNotification::query()->where('user_id', $request->user()->id)->where('channel', 'database')->latest('id')->paginate(25),
        ]);
    }

    public function readAll(Request $request)
    {
        AppNotification::query()->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
