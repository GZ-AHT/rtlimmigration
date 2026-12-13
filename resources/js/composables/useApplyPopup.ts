import { ref } from 'vue';

/**
 * Lets any website component open the application form popup that ApplyModal
 * (in the website layout) owns, the same way the consultation popup is opened.
 */
export const applyRequests = ref(0);

/** Text the next opening puts in the Description box, e.g. the article being read. */
export const applyPrefill = ref('');

/** The next opening asks only for name, number and description. */
export const applySimple = ref(false);

/** A link with this address opens the application popup instead of a page. */
export const APPLY_LINK = '#apply';

export function openApplyPopup(prefill = '', simple = false): void {
    applyPrefill.value = prefill;
    applySimple.value = simple;
    applyRequests.value++;
}
