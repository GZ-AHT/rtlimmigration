<?php

namespace App\Http\Controllers\Admin\Cms;

use App\Http\Controllers\Controller;
use App\Models\TickerMessage;
use App\Support\Cms\ScrollAnimation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Website CMS → Scroll animation: animation settings, per-section controls and the news ticker. */
class ScrollAnimationController extends Controller
{
    public function edit(ScrollAnimation $animation): Response
    {
        Gate::authorize('cms.manage');

        return Inertia::render('admin/cms/ScrollAnimation', [
            'config' => $animation->config(),
            'messages' => $animation->messages(),
            'sections' => collect(ScrollAnimation::sections())->map(fn ($meta, $key) => [
                'key' => $key,
                'label' => $meta['label'],
                'elements' => $meta['elements'],
            ])->values(),
            'limits' => ScrollAnimation::LIMITS,
        ]);
    }

    public function update(Request $request, ScrollAnimation $animation): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $nullable = fn (string $limit) => ['nullable', 'numeric', 'between:'.implode(',', ScrollAnimation::LIMITS[$limit])];
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'type' => ['required', Rule::in(ScrollAnimation::TYPES)],
            'direction' => ['required', Rule::in(ScrollAnimation::DIRECTIONS)],
            'speed' => ['required', ...$nullable('speed')],
            'delay' => ['required', ...$nullable('delay')],
            'distance' => ['required', ...$nullable('distance')],
            'sections' => ['required', 'array'],
            'sections.*.enabled' => ['boolean'],
            'sections.*.type' => ['nullable', Rule::in(ScrollAnimation::TYPES)],
            'sections.*.direction' => ['nullable', Rule::in(ScrollAnimation::DIRECTIONS)],
            'sections.*.speed' => $nullable('speed'),
            'sections.*.delay' => $nullable('delay'),
            'sections.*.distance' => $nullable('distance'),
            'sections.*.elements' => ['array'],
            'sections.*.elements.*' => ['boolean'],
            'ticker' => ['required', 'array'],
            'ticker.enabled' => ['boolean'],
            'ticker.position' => ['required', Rule::in(['top', 'bottom'])],
            'ticker.direction' => ['required', Rule::in(['left_to_right', 'right_to_left'])],
            'ticker.speed' => ['required', 'integer', 'between:20,200'],
            'ticker.pause_on_hover' => ['boolean'],
            'ticker.label' => ['nullable', 'string', 'max:30'],
        ]);

        $animation->save($data);
        activity('cms')->causedBy($request->user())->withProperties(['enabled' => $data['enabled'], 'ticker' => $data['ticker']['enabled'] ?? false])
            ->log('Scroll animation settings updated');
        $this->toast(['type' => 'success', 'message' => __('Scroll animation settings saved.')]);

        return back();
    }

    public function store(Request $request, ScrollAnimation $animation): RedirectResponse
    {
        Gate::authorize('cms.manage');

        TickerMessage::create([...$this->validated($request), 'sort_order' => (int) TickerMessage::max('sort_order') + 10]);
        $animation->flush();
        $this->toast(['type' => 'success', 'message' => __('Ticker message added.')]);

        return back();
    }

    public function updateMessage(Request $request, TickerMessage $message, ScrollAnimation $animation): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $message->update($this->validated($request));
        $animation->flush();
        $this->toast(['type' => 'success', 'message' => __('Ticker message saved.')]);

        return back();
    }

    public function destroy(TickerMessage $message, ScrollAnimation $animation): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $message->delete();
        $animation->flush();
        $this->toast(['type' => 'success', 'message' => __('Ticker message deleted.')]);

        return back();
    }

    public function reorder(Request $request, ScrollAnimation $animation): RedirectResponse
    {
        Gate::authorize('cms.manage');

        $order = $request->validate(['order' => ['required', 'array'], 'order.*' => ['integer']])['order'];
        DB::transaction(function () use ($order) {
            foreach (array_values($order) as $i => $id) {
                TickerMessage::whereKey($id)->update(['sort_order' => ($i + 1) * 10]);
            }
        });
        $animation->flush();

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:200'],
            'url' => ['nullable', 'string', 'max:500', 'regex:/^(\/(?!\/)|https?:\/\/)/i'],
            'is_active' => ['boolean'],
        ], ['url.regex' => 'Use a full https:// address or a path starting with /.']);

        return ['text' => $data['text'], 'url' => ($data['url'] ?? null) ?: null, 'is_active' => (bool) ($data['is_active'] ?? true)];
    }
}
