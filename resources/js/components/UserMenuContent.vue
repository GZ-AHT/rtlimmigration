<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import AppIcon from '@/components/panel/AppIcon.vue';
import {
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
} from '@/components/ui/dropdown-menu';
import UserInfo from '@/components/UserInfo.vue';
import { logout } from '@/routes';
import { edit } from '@/routes/profile';
import type { User } from '@/types';

type Props = {
    user: User;
};

const handleLogout = () => {
    router.flushAll();
};

defineProps<Props>();
</script>

<template>
    <DropdownMenuLabel class="p-0 font-normal">
        <div class="flex items-center gap-2 px-1 py-1.5 text-left text-sm">
            <UserInfo :user="user" :show-email="true" />
        </div>
    </DropdownMenuLabel>
    <DropdownMenuSeparator />
    <DropdownMenuGroup>
        <DropdownMenuItem :as-child="true">
            <a
                class="flex w-full cursor-pointer items-center"
                href="/"
                target="_blank"
                rel="noopener"
            >
                <AppIcon name="language" :size="16" class="mr-2" />
                Visit website
            </a>
        </DropdownMenuItem>
        <DropdownMenuItem :as-child="true">
            <Link
                class="flex w-full cursor-pointer items-center"
                :href="edit()"
                prefetch
            >
                <AppIcon name="settings" :size="16" class="mr-2" />
                Settings
            </Link>
        </DropdownMenuItem>
    </DropdownMenuGroup>
    <DropdownMenuSeparator />
    <DropdownMenuItem :as-child="true">
        <Link
            class="block w-full cursor-pointer"
            :href="logout()"
            @click="handleLogout"
            as="button"
            data-test="logout-button"
        >
            <AppIcon name="logout" :size="16" class="mr-2 align-text-bottom" />
            Log out
        </Link>
    </DropdownMenuItem>
</template>
