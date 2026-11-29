import { ref } from 'vue';

/**
 * Lets any website component open the video consultation booking popup that
 * ConsultationModal (in the website layout) owns. Each call bumps a counter
 * the modal watches, the same way the live chat panel is opened.
 */
export const consultationRequests = ref(0);

/**
 * A link with this address opens the booking popup instead of a page. Used by
 * "Book a consultation" buttons; admins can type it into any CMS button link.
 */
export const CONSULTATION_LINK = '#book-consultation';

export function openConsultationBooking(): void {
    consultationRequests.value++;
}
