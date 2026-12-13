/**
 * Copy to the clipboard. `navigator.clipboard` exists only on https and
 * localhost, so other addresses use a hidden text box.
 */
export async function copyText(text: string): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch {
        const box = document.createElement('textarea');
        box.value = text;
        box.style.position = 'fixed';
        box.style.opacity = '0';
        document.body.appendChild(box);
        box.select();
        const copied = document.execCommand('copy');
        box.remove();

        return copied;
    }
}
