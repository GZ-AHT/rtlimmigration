<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Chat\FloatingChat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Live Chat → Chat widget: the ON/OFF switch and the position of the floating chat button in every dashboard. */
class ChatWidgetSettingsController extends Controller
{
    public function edit(FloatingChat $widget): Response
    {
        Gate::authorize('chat.manage');

        return Inertia::render('admin/chat/Widget', [
            'enabled' => $widget->enabled(),
            'position' => $widget->position(),
            'limits' => ['x' => FloatingChat::MAX_X, 'y' => FloatingChat::MAX_Y],
            'defaults' => FloatingChat::DEFAULT_POSITION,
        ]);
    }

    public function update(Request $request, FloatingChat $widget): RedirectResponse
    {
        Gate::authorize('chat.manage');

        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'side' => ['required', 'in:left,right'],
            'x' => ['required', 'integer', 'min:0', 'max:'.FloatingChat::MAX_X],
            'y' => ['required', 'integer', 'min:0', 'max:'.FloatingChat::MAX_Y],
        ]);

        $widget->save((bool) $data['enabled'], ['side' => $data['side'], 'x' => (int) $data['x'], 'y' => (int) $data['y']]);

        activity('chat')->causedBy($request->user())->withProperties(['enabled' => (bool) $data['enabled'], 'side' => $data['side'], 'x' => (int) $data['x'], 'y' => (int) $data['y']])->log('Floating chat widget settings updated');

        $this->toast(['type' => 'success', 'message' => __('Chat widget settings saved.')]);

        return back();
    }
}
