<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import FormField from '@/components/website/FormField.vue';
import RecaptchaNotice from '@/components/website/RecaptchaNotice.vue';
import { fieldClass, selectClass } from '@/components/website/form';
import {
    applyPrefill,
    applyRequests,
    applySimple,
} from '@/composables/useApplyPopup';
import { useRecaptcha } from '@/composables/useRecaptcha';
import { store } from '@/routes/apply';

/**
 * "Apply now" popup: a short application that arrives in the dashboard as a
 * website lead (EnquiryController::apply).
 */
// Keep both lists in step with EnquiryController.
const TESTS = ['IELTS', 'Duolingo', 'PTE', 'TOEFL', 'MOI', 'Other'];
const ACADEMICS = [
    'SSC',
    'HSC',
    'O Level',
    'A Level',
    'Diploma',
    "Bachelor's",
    "Master's",
    'Other',
];

const open = ref(false);
const sent = ref(false);
const form = useForm({
    name: '',
    phone: '',
    last_academic: '',
    proficiency: [] as string[],
    description: '',
    website: '', // honeypot, hidden from people
    recaptcha_token: '',
});
const { token } = useRecaptcha();

// What the last opening filled in, so it does not follow the visitor to another page.
let filled = '';

watch(applyRequests, () => {
    if (form.description === filled) {
        form.description = applyPrefill.value;
    }

    filled = applyPrefill.value;

    // Nothing hidden from the visitor is sent with the short form.
    if (applySimple.value) {
        form.reset('last_academic', 'proficiency');
    }

    sent.value = false;
    form.clearErrors();
    open.value = true;
});

/** Same rule as EnquiryController::apply, so a wrong number shows at once. */
function checkPhone(): boolean {
    const number = form.phone.replace(/[\s\-()]/g, '');

    if (/^(\+?88)?01[3-9]\d{8}$/.test(number)) {
        form.clearErrors('phone');

        return true;
    }

    form.setError(
        'phone',
        'Enter a valid Bangladeshi mobile number, like 01712345678.',
    );

    return false;
}

async function submit(): Promise<void> {
    if (!checkPhone()) {
        return;
    }

    form.recaptcha_token = await token('apply');
    form.submit(store(), {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            sent.value = true;
            form.reset();
        },
    });
}

/** On touch screens, don't open the keyboard before the form has been seen. */
function keepKeyboardClosed(event: Event): void {
    if (window.matchMedia('(pointer: coarse)').matches) {
        event.preventDefault();
        (event.target as HTMLElement).focus();
    }
}

const invalid = (key: keyof typeof form.errors) =>
    form.errors[key] ? true : undefined;
const describedBy = (key: keyof typeof form.errors, id: string) =>
    form.errors[key] ? `${id}-err` : undefined;
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            class="max-h-[92dvh] gap-0 overflow-y-auto rounded-[20px] border-site-line bg-white p-0 font-site text-site-ink sm:max-w-130"
            @open-auto-focus="keepKeyboardClosed"
        >
            <div class="px-5 pt-6 sm:px-8 sm:pt-8">
                <p
                    class="text-[11px] font-semibold tracking-wide text-site-red uppercase"
                >
                    Start your journey
                </p>
                <DialogTitle
                    class="mt-1 text-[22px] leading-tight font-bold sm:text-[26px]"
                >
                    {{ applySimple ? 'Talk to an adviser' : 'Apply now' }}
                </DialogTitle>
                <DialogDescription class="mt-1 text-sm text-site-muted">
                    Share a few details and our team will contact you.
                </DialogDescription>
            </div>

            <div
                v-if="sent"
                class="flex flex-col items-center px-5 py-10 text-center sm:px-8"
                role="status"
            >
                <span
                    class="flex size-16 items-center justify-center rounded-full bg-site-red/10 text-site-red"
                >
                    <AppIcon name="check" :size="32" />
                </span>
                <p class="mt-4 text-lg font-semibold">
                    {{ applySimple ? 'Request sent' : 'Application sent' }}
                </p>
                <p class="mt-1 text-sm text-site-muted">
                    Thank you! Our team will be in touch soon.
                </p>
                <button
                    type="button"
                    class="mt-6 h-11 cursor-pointer rounded-site-btn bg-site-red px-8 text-sm font-semibold text-white transition-colors hover:bg-site-red-dark"
                    @click="open = false"
                >
                    Done
                </button>
            </div>

            <form
                v-else
                class="grid gap-3 px-5 pt-4 sm:grid-cols-2 sm:gap-4 sm:px-8 sm:pt-5"
                novalidate
                @submit.prevent="submit"
            >
                <FormField
                    id="apply-name"
                    label="Name"
                    :error="form.errors.name"
                >
                    <input
                        id="apply-name"
                        v-model="form.name"
                        :class="[fieldClass, 'max-sm:h-11 max-sm:text-base']"
                        autocomplete="name"
                        placeholder="Your full name"
                        maxlength="120"
                        required
                        :aria-invalid="invalid('name')"
                        :aria-describedby="describedBy('name', 'apply-name')"
                    />
                </FormField>
                <FormField
                    id="apply-phone"
                    label="Number"
                    :error="form.errors.phone"
                >
                    <input
                        id="apply-phone"
                        v-model="form.phone"
                        type="tel"
                        :class="[fieldClass, 'max-sm:h-11 max-sm:text-base']"
                        autocomplete="tel"
                        placeholder="01XXXXXXXXX"
                        inputmode="tel"
                        maxlength="20"
                        required
                        @blur="form.phone && checkPhone()"
                        @input="form.clearErrors('phone')"
                        :aria-invalid="invalid('phone')"
                        :aria-describedby="describedBy('phone', 'apply-phone')"
                    />
                </FormField>
                <FormField
                    v-if="!applySimple"
                    id="apply-academic"
                    label="Last academic"
                    class="sm:col-span-2"
                    :error="form.errors.last_academic"
                >
                    <div class="relative">
                        <select
                            id="apply-academic"
                            v-model="form.last_academic"
                            :class="[
                                selectClass,
                                'max-sm:h-11 max-sm:text-base',
                                !form.last_academic && 'text-site-muted',
                            ]"
                            :aria-invalid="invalid('last_academic')"
                            :aria-describedby="
                                describedBy('last_academic', 'apply-academic')
                            "
                        >
                            <option value="" disabled>Select one</option>
                            <option
                                v-for="level in ACADEMICS"
                                :key="level"
                                :value="level"
                                class="text-site-ink"
                            >
                                {{ level }}
                            </option>
                        </select>
                        <AppIcon
                            name="expand_more"
                            :size="20"
                            class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-site-muted"
                        />
                    </div>
                </FormField>

                <fieldset v-if="!applySimple" class="sm:col-span-2">
                    <legend class="mb-2 text-sm leading-[19.5px] font-medium">
                        Proficiency
                    </legend>
                    <div class="grid grid-cols-3 gap-2">
                        <label
                            v-for="test in TESTS"
                            :key="test"
                            class="flex h-12.5 cursor-pointer items-center justify-center gap-2 rounded-[10px] border border-site-field-border bg-site-field px-2 text-sm font-medium transition-colors hover:border-site-red/50 has-checked:border-site-red has-checked:bg-site-red/5 has-checked:text-site-red has-focus-visible:ring-3 has-focus-visible:ring-site-red/15 max-[359px]:gap-1 max-[359px]:px-1 max-[359px]:text-xs max-sm:h-11"
                        >
                            <input
                                v-model="form.proficiency"
                                type="checkbox"
                                :value="test"
                                class="size-4 shrink-0 accent-site-red"
                            />
                            {{ test }}
                        </label>
                    </div>
                </fieldset>

                <FormField
                    id="apply-description"
                    label="Description"
                    class="sm:col-span-2"
                    :error="form.errors.description"
                >
                    <textarea
                        id="apply-description"
                        v-model="form.description"
                        :class="[
                            fieldClass,
                            'h-24 resize-none py-3 max-sm:h-18 max-sm:text-base',
                        ]"
                        placeholder="Preferred country or course"
                        maxlength="2000"
                        :aria-invalid="invalid('description')"
                        :aria-describedby="
                            describedBy('description', 'apply-description')
                        "
                    />
                </FormField>

                <!-- Honeypot -->
                <input
                    v-model="form.website"
                    type="text"
                    name="website"
                    class="hidden"
                    tabindex="-1"
                    autocomplete="off"
                    aria-hidden="true"
                />

                <!-- Stays in view while the form scrolls, unless the screen is very short. -->
                <div
                    class="bottom-0 -mx-5 bg-white px-5 pt-2 pb-4 sm:col-span-2 sm:-mx-8 sm:px-8 sm:pb-6 [@media(min-height:500px)]:sticky"
                >
                    <button
                        type="submit"
                        class="h-12.5 w-full cursor-pointer rounded-site-btn bg-site-red text-sm font-semibold text-white transition-colors hover:bg-site-red-dark focus-visible:ring-4 focus-visible:ring-site-red/30 focus-visible:outline-none disabled:opacity-60"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? 'Sending…'
                                : applySimple
                                  ? 'Send'
                                  : 'Submit application'
                        }}
                    </button>
                    <p class="mt-2 text-center text-xs text-site-muted">
                        By submitting, you agree that we may contact you.
                    </p>
                    <RecaptchaNotice class="mt-2 text-center" />
                </div>
            </form>
        </DialogContent>
    </Dialog>
</template>
