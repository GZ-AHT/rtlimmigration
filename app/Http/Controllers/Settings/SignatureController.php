<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\Signature;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/** The signed-in user's own signature for money receipts. */
class SignatureController extends Controller
{
    public function show(Request $request): Response
    {
        $bytes = Signature::bytes($request->user());
        abort_if($bytes === null, 404);

        return response($bytes, 200, [
            'Content-Type' => 'image/png',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(Signature::allowedFor($request->user()), 403);

        $request->validate([
            'signature' => ['required', 'file', 'mimes:png,jpg,jpeg', 'mimetypes:image/png,image/jpeg', 'max:1024', 'dimensions:max_width=4000,max_height=4000'],
            'remove_background' => ['sometimes', 'boolean'],
        ]);

        Signature::store($request->user(), $request->file('signature'), $request->boolean('remove_background'));
        $this->flash(__('Signature saved. It now prints on your money receipts.'));

        return back();
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless(Signature::allowedFor($request->user()) && Signature::exists($request->user()), 403);

        $data = $request->validate(['enabled' => ['required', 'boolean']]);
        $request->user()->forceFill(['signature_enabled' => $data['enabled']])->save();
        $this->flash($data['enabled'] ? __('Signature will print on receipts.') : __('Signature will no longer print on receipts.'));

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        Signature::remove($request->user());
        $this->flash(__('Signature removed.'));

        return back();
    }

    private function flash(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);
    }
}
