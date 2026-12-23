import { headers } from '@/composables/useMessageThread';
import { index, store, update } from '@/routes/admin/media';
import type { MediaItem } from '@/types';

/**
 * JSON access to the media library for pickers in every editor. Uploads
 * go through the same server-side checks as the library page.
 */
export function useMediaLibrary() {
    async function list(
        page = 1,
        search = '',
        kind: 'image' | 'video' = 'image',
    ): Promise<{ data: MediaItem[]; last_page: number }> {
        const url = index.url({
            query: { page: String(page), kind, ...(search ? { search } : {}) },
        });
        const response = await fetch(url, {
            headers: headers(),
            credentials: 'same-origin',
        });

        if (!response.ok) {
            throw new Error('Could not load the media library.');
        }

        return response.json();
    }

    /**
     * XMLHttpRequest, because `fetch` cannot report how much has been sent.
     * `onProgress` gets 0 to 100; the server still checks the file after 100.
     */
    function upload(
        file: File,
        onProgress?: (percent: number) => void,
    ): Promise<MediaItem> {
        const body = new FormData();
        body.append('file', file);

        return new Promise((resolve, reject) => {
            const request = new XMLHttpRequest();
            request.open('POST', store.url());

            for (const [name, value] of Object.entries(headers())) {
                // The browser sets the multipart type and boundary itself.
                if (name.toLowerCase() !== 'content-type') {
                    request.setRequestHeader(name, value);
                }
            }

            request.upload.onprogress = (event) => {
                if (event.lengthComputable) {
                    onProgress?.(
                        Math.round((event.loaded / event.total) * 100),
                    );
                }
            };
            request.onload = () => {
                let data;

                try {
                    data = JSON.parse(request.responseText);
                } catch {
                    data = null;
                }

                if (request.status >= 200 && request.status < 300 && data) {
                    resolve(data as MediaItem);

                    return;
                }

                const first = data?.errors
                    ? (Object.values(data.errors)[0] as string[])[0]
                    : null;
                reject(
                    new Error(
                        request.status === 413
                            ? 'This file is larger than the server allows.'
                            : (first ?? data?.message ?? 'Upload failed.'),
                    ),
                );
            };
            request.onerror = () =>
                reject(new Error('Upload failed. Check your connection.'));
            request.send(body);
        });
    }

    async function updateMeta(
        id: number,
        payload: { name?: string; alt?: string | null },
    ): Promise<MediaItem> {
        const response = await fetch(update(id).url, {
            method: 'PATCH',
            headers: {
                ...headers(),
                'Content-Type': 'application/json',
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });

        const data = await response.json().catch(() => null);

        if (!response.ok || !data) {
            const first = data?.errors
                ? (Object.values(data.errors)[0] as string[])[0]
                : null;
            throw new Error(
                first ?? data?.message ?? 'Could not update image details.',
            );
        }

        return data as MediaItem;
    }

    return { list, upload, updateMeta };
}
