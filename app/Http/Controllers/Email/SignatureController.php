<?php

namespace App\Http\Controllers\Email;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Content\RichText;
use App\Support\Email\SignatureDesigns;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A staff member's own email signature (REQ §3 "Email Signature"): plain
 * text, formatted text with pictures, or a ready-made template.
 */
class SignatureController extends Controller
{
    private const MAX_RICH_LENGTH = 20000;

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $format = $request->validate(['format' => ['nullable', Rule::in(['text', 'rich', 'template'])]])['format'] ?? 'text';
        $design = null;

        if ($format === 'template') {
            [$template, $fields] = $this->template($request);
            $design = ['template' => $template, 'fields' => $fields];
            $body = SignatureDesigns::render($template, $fields);
        } else {
            $limit = $format === 'rich' ? self::MAX_RICH_LENGTH : 2000;
            $body = trim((string) ($request->validate(['body' => ['nullable', 'string', 'max:'.$limit]])['body'] ?? ''));

            if ($format === 'rich') {
                $body = SignatureDesigns::cleanRich($body);

                // An editor left empty still sends "<p></p>".
                if (RichText::text($body) === '' && ! str_contains($body, '<img')) {
                    $body = '';
                }
            }
        }

        if ($body === '') {
            $user->emailSignature()->delete();
        } else {
            $user->emailSignature()->updateOrCreate([], ['body' => $body, 'format' => $format, 'design' => $design]);
        }

        $this->toast(['type' => 'success', 'message' => $body === '' ? __('Signature removed.') : __('Signature saved.')]);

        return back();
    }

    /** The HTML a template would produce, for the live preview. */
    public function preview(Request $request): JsonResponse
    {
        [$template, $fields] = $this->template($request, preview: true);

        return response()->json(['html' => SignatureDesigns::render($template, $fields)]);
    }

    /**
     * A signature picture. Recipients' mail apps load it from the website, so
     * it is public. Old pictures are kept: emails already sent still use them.
     */
    public function image(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ], [
            'image.mimes' => __('Choose a JPG or PNG picture.'),
            'image.max' => __('The picture must be 2 MB or smaller.'),
        ]);

        $file = $request->file('image');
        $path = $file->storeAs(SignatureDesigns::folder($request->user()), Str::random(40).'.'.$file->extension(), 'public');

        if ($path === false) {
            throw ValidationException::withMessages(['image' => __('The picture could not be saved. Try again.')]);
        }

        return response()->json(['path' => $path, 'url' => SignatureDesigns::photoUrl($path)]);
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function template(Request $request, bool $preview = false): array
    {
        $data = $request->validate([
            'template' => ['required', Rule::in(array_keys(SignatureDesigns::TEMPLATES))],
            'fields' => ['required', 'array'],
            'fields.name' => [$preview ? 'nullable' : 'required', 'string', 'max:100'],
            'fields.job_title' => ['nullable', 'string', 'max:150'],
            'fields.company' => ['nullable', 'string', 'max:120'],
            'fields.phones' => ['nullable', 'string', 'max:150'],
            'fields.email' => ['nullable', 'string', 'max:150', ...($preview ? [] : ['email:rfc'])],
            'fields.website' => ['nullable', 'string', 'max:150', 'regex:/^[^\s<>"\']+$/'],
            'fields.locations' => ['nullable', 'array', 'max:'.SignatureDesigns::MAX_LOCATIONS],
            'fields.locations.*.label' => ['nullable', 'string', 'max:20'],
            'fields.locations.*.address' => ['nullable', 'string', 'max:200'],
            'fields.photo' => ['nullable', 'string', 'max:200'],
        ], [], ['fields.name' => __('name'), 'fields.email' => __('email'), 'fields.website' => __('website')]);

        $fields = $data['fields'];

        if (filled($fields['photo'] ?? null) && ! $this->ownsPhoto($request->user(), $fields['photo'])) {
            throw ValidationException::withMessages(['fields.photo' => __('Upload the photo again.')]);
        }

        return [$data['template'], $fields];
    }

    private function ownsPhoto(User $user, string $path): bool
    {
        $folder = SignatureDesigns::folder($user).'/';

        return str_starts_with($path, $folder)
            && preg_match('/^[A-Za-z0-9]+\.(jpe?g|png)$/', substr($path, strlen($folder))) === 1
            && Storage::disk('public')->exists($path);
    }
}
