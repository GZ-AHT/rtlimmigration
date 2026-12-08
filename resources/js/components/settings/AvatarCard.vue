<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { getInitials } from '@/composables/useInitials';
import { destroy, store } from '@/routes/avatar';

const page = usePage();
const user = computed(() => page.props.auth.user);
const input = ref<HTMLInputElement | null>(null);
const error = ref('');
const busy = ref(false);

function upload(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file) {
        return;
    }

    error.value = '';
    router.post(
        store().url,
        { avatar: file },
        {
            forceFormData: true,
            preserveScroll: true,
            onStart: () => (busy.value = true),
            onError: (errors) => (error.value = errors.avatar ?? ''),
            onFinish: () => {
                busy.value = false;

                // So that choosing the same file again fires "change".
                if (input.value) {
                    input.value.value = '';
                }
            },
        },
    );
}

function remove(): void {
    router.delete(destroy().url, { preserveScroll: true });
}
</script>

<template>
    <div class="flex flex-col space-y-4">
        <Heading
            variant="small"
            title="Profile photo"
            description="JPG, PNG or WebP, up to 4 MB"
        />
        <div class="flex items-center gap-4">
            <img
                v-if="user.avatar"
                :src="user.avatar"
                :alt="user.name"
                class="size-20 rounded-full border object-cover"
            />
            <span
                v-else
                class="grid size-20 place-items-center rounded-full bg-accent text-xl font-bold text-accent-foreground"
                >{{ getInitials(user.name) }}</span
            >
            <input
                ref="input"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                class="sr-only"
                aria-label="Profile photo"
                @change="upload"
            />
            <Button type="button" :disabled="busy" @click="input?.click()">
                {{ user.avatar ? 'Change photo' : 'Upload photo' }}
            </Button>
            <Button
                v-if="user.avatar"
                type="button"
                variant="outline"
                @click="remove"
            >
                Remove
            </Button>
        </div>
        <InputError :message="error" />
    </div>
</template>
