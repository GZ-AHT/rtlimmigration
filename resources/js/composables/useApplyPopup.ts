import { ref } from 'vue';

/**
 * Lets any website component open the application form popup that ApplyModal
 * (in the website layout) owns, the same way the consultation popup is opened.
 */
export const applyRequests = ref(0);

/** A link with this address opens the application popup instead of a page. */
export const APPLY_LINK = '#apply';

export function openApplyPopup(): void {
    applyRequests.value++;
}
