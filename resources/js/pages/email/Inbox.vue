<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import AppIcon from '@/components/panel/AppIcon.vue';
import ConfirmDialog from '@/components/panel/ConfirmDialog.vue';
import EmailFolderTabs from '@/components/panel/EmailFolderTabs.vue';
import EmptyState from '@/components/panel/EmptyState.vue';
import PageHeader from '@/components/panel/PageHeader.vue';
import PanelCard from '@/components/panel/PanelCard.vue';
import SelectionBar from '@/components/panel/SelectionBar.vue';
import TablePagination from '@/components/panel/TablePagination.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { useSelection } from '@/composables/useSelection';
import { relativeTime } from '@/lib/format';
import type { MailFolderCounts, MailboxMessageRow, Paginated } from '@/types';

type Folder = 'inbox' | 'drafts' | 'spam' | 'trash';

const props = defineProps<{
    folder: Folder;
    q: string;
    account: number | null;
    messages: Paginated<MailboxMessageRow>;
    counts: MailFolderCounts;
    accounts: {
        id: number;
        email: string;
        ready: boolean;
        synced_at: string | null;
        error: string | null;
    }[];
    urls: { inbox: string; sent: string; sync: string; compose: string };
    drafts: {
        id: number;
        to: string | null;
        subject: string | null;
        updated_at: string;
        has_attachments: boolean;
        url: string;
        delete_url: string;
    }[];
}>();

const TITLES: Record<Folder, string> = {
    inbox: 'Inbox',
    drafts: 'Drafts',
    spam: 'Spam',
    trash: 'Trash',
};

const search = useForm({ q: props.q, account: props.account ?? '' });
const syncing = useForm({});
const ready = computed(() => props.accounts.filter((a) => a.ready));
const problems = computed(() => props.accounts.filter((a) => a.error));
const lastSync = computed(() =>
    props.accounts
        .map((a) => a.synced_at)
        .filter((d): d is string => !!d)
        .sort()
        .at(-1),
);

function runSearch(): void {
    router.get(
        props.urls.inbox,
        {
            folder: props.folder,
            q: search.q || undefined,
            account: search.account || undefined,
        },
        { preserveScroll: true, preserveState: true },
    );
}

const selected = useSelection(() => props.messages.data.map((m) => m.id));
const selectedDrafts = useSelection(() => props.drafts.map((d) => d.id));
const working = ref(false);

type BulkAction = 'delete' | 'delete_forever' | 'restore';

// What is waiting for "are you sure?". One dialog serves every delete here.
const confirming = ref<{
    title: string;
    description: string;
    label: string;
    run: () => void;
} | null>(null);

const finish = {
    preserveScroll: true,
    onStart: () => {
        working.value = true;
    },
    onFinish: () => {
        working.value = false;
        confirming.value = null;
    },
};

function bulk(action: BulkAction): void {
    router.post(
        `${props.urls.inbox}/bulk`,
        { action, ids: selected.picked.value },
        { ...finish, onSuccess: () => selected.clear() },
    );
}

function askBulkDelete(): void {
    const count = selected.picked.value.length;
    const inTrash = props.folder === 'trash';
    const what = count === 1 ? '1 email' : `${count} emails`;

    confirming.value = {
        title: inTrash ? `Delete ${what} for good?` : `Move ${what} to Trash?`,
        description: inTrash
            ? 'They are removed from the mailbox too and cannot be restored.'
            : 'They move to Trash in your mailbox as well, and you can restore them from there.',
        label: inTrash ? 'Delete for good' : 'Move to Trash',
        run: () => bulk(inTrash ? 'delete_forever' : 'delete'),
    };
}

function askDeleteDraft(url: string): void {
    confirming.value = {
        title: 'Delete this draft?',
        description: 'It cannot be restored.',
        label: 'Delete draft',
        run: () => router.delete(url, finish),
    };
}

function askDeleteDrafts(): void {
    const ids = selectedDrafts.picked.value;

    confirming.value = {
        title:
            ids.length === 1
                ? 'Delete 1 draft?'
                : `Delete ${ids.length} drafts?`,
        description: 'Deleted drafts cannot be restored.',
        label: 'Delete',
        run: () =>
            router.post(
                `${props.urls.inbox.replace(/inbox$/, 'drafts')}/bulk-delete`,
                { ids },
                finish,
            ),
    };
}

function sync(): void {
    syncing.post(props.urls.sync, { preserveScroll: true });
}

const sender = (m: MailboxMessageRow): string =>
    m.from_name || m.from_email || 'Unknown sender';
</script>

<template>
    <Head :title="TITLES[folder]" />

    <PageHeader
        eyebrow="Email"
        :title="TITLES[folder]"
        description="Mail received in your mailboxes. Webmail is still available for anything not shown here."
    >
        <template #actions>
            <Button
                variant="outline"
                :disabled="syncing.processing || ready.length === 0"
                data-test="inbox-sync"
                @click="sync"
            >
                <AppIcon
                    name="sync"
                    :size="18"
                    :class="syncing.processing && 'animate-spin'"
                />
                Sync
            </Button>
            <Button as-child>
                <Link :href="urls.compose"
                    ><AppIcon name="edit" :size="18" /> Compose</Link
                >
            </Button>
        </template>
    </PageHeader>

    <EmailFolderTabs :active="folder" :urls="urls" :counts="counts" />

    <div
        v-for="a in problems"
        :key="a.id"
        class="mb-3 flex items-start gap-2 rounded-lg border border-danger/30 bg-danger/5 px-3 py-2 text-[13px] text-danger"
        role="alert"
    >
        <AppIcon name="error" :size="16" class="mt-0.5" />
        <span
            ><strong>{{ a.email }}:</strong> {{ a.error }} Showing what was
            received before.</span
        >
    </div>
    <p
        v-if="accounts.length > 0 && ready.length === 0"
        class="mb-3 rounded-lg border border-border bg-muted/40 px-3 py-2 text-[13px] text-muted-foreground"
    >
        Receiving is not set up for your mailbox yet. An administrator needs to
        save the mailbox password and the IMAP server under Email → Settings.
    </p>

    <PanelCard v-if="drafts.length" flush class="mb-4">
        <h2 class="border-b px-4 py-3 text-[13px] font-semibold">
            Saved in the dashboard
        </h2>
        <SelectionBar
            :count="selectedDrafts.picked.value.length"
            :all="selectedDrafts.all.value"
            @toggle-all="selectedDrafts.toggleAll"
        >
            <Button
                size="sm"
                variant="outline"
                class="text-danger"
                @click="askDeleteDrafts"
            >
                <AppIcon name="delete" :size="16" /> Delete selected
            </Button>
        </SelectionBar>
        <ul class="divide-y divide-border">
            <li v-for="d in drafts" :key="d.id" class="flex items-center">
                <label class="flex items-center self-stretch pl-4">
                    <Checkbox
                        :model-value="selectedDrafts.has(d.id)"
                        :aria-label="`Select draft ${d.subject || '(no subject)'}`"
                        @update:model-value="
                            (v) => selectedDrafts.toggle(d.id, v === true)
                        "
                    />
                </label>
                <Link
                    :href="d.url"
                    class="min-w-0 flex-1 px-4 py-3 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none"
                >
                    <span class="flex items-baseline gap-2">
                        <span
                            class="min-w-0 flex-1 truncate text-[13.5px] text-foreground"
                            >{{ d.to || 'No recipient yet' }}</span
                        >
                        <AppIcon
                            v-if="d.has_attachments"
                            name="attach_file"
                            :size="14"
                        />
                        <span class="text-[11px] text-muted-foreground">{{
                            relativeTime(d.updated_at)
                        }}</span>
                    </span>
                    <span
                        class="block truncate text-[13px] text-muted-foreground"
                        >{{ d.subject || '(no subject)' }}</span
                    >
                </Link>
                <Button
                    size="sm"
                    variant="ghost"
                    class="mr-2 text-danger"
                    aria-label="Delete draft"
                    @click="askDeleteDraft(d.delete_url)"
                >
                    <AppIcon name="delete" :size="16" />
                </Button>
            </li>
        </ul>
    </PanelCard>

    <ConfirmDialog
        :open="confirming !== null"
        :title="confirming?.title ?? ''"
        :description="confirming?.description ?? ''"
        :confirm-label="confirming?.label ?? 'Delete'"
        destructive
        :loading="working"
        @update:open="(v: boolean) => !v && (confirming = null)"
        @confirm="confirming?.run()"
    />

    <PanelCard flush>
        <form
            class="flex flex-col gap-2 border-b px-4 py-3 sm:flex-row sm:items-center"
            role="search"
            @submit.prevent="runSearch"
        >
            <div class="relative flex-1">
                <AppIcon
                    name="search"
                    :size="18"
                    class="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground"
                />
                <Input
                    v-model="search.q"
                    type="search"
                    maxlength="100"
                    placeholder="Search sender, subject or text"
                    aria-label="Search email"
                    class="pl-9"
                />
            </div>
            <select
                v-if="accounts.length > 1"
                v-model="search.account"
                class="h-9 rounded-md border border-input bg-background px-2 text-sm"
                aria-label="Mailbox"
                @change="runSearch"
            >
                <option value="">All mailboxes</option>
                <option v-for="a in accounts" :key="a.id" :value="a.id">
                    {{ a.email }}
                </option>
            </select>
            <Button type="submit" variant="secondary">Search</Button>
        </form>

        <EmptyState
            v-if="messages.data.length === 0"
            :icon="folder === 'trash' ? 'delete' : 'inbox'"
            :title="
                folder === 'drafts' && drafts.length && !q
                    ? 'No drafts saved in webmail'
                    : q
                      ? 'No email matches your search'
                      : `${TITLES[folder]} is empty`
            "
            :description="
                q
                    ? 'Try a different word, or clear the search.'
                    : folder === 'inbox' && ready.length > 0
                      ? 'New mail arrives here every few minutes. Press Sync to check now.'
                      : undefined
            "
        />

        <SelectionBar
            v-if="messages.data.length"
            :count="selected.picked.value.length"
            :all="selected.all.value"
            @toggle-all="selected.toggleAll"
        >
            <Button
                v-if="folder === 'trash' || folder === 'spam'"
                size="sm"
                variant="outline"
                :disabled="working"
                @click="bulk('restore')"
            >
                <AppIcon name="move_to_inbox" :size="16" /> Move to Inbox
            </Button>
            <Button
                size="sm"
                variant="outline"
                class="text-danger"
                :disabled="working"
                @click="askBulkDelete"
            >
                <AppIcon name="delete" :size="16" />
                {{ folder === 'trash' ? 'Delete for good' : 'Delete selected' }}
            </Button>
        </SelectionBar>

        <ul
            v-if="messages.data.length"
            class="divide-y divide-border"
            aria-label="Messages"
        >
            <li
                v-for="m in messages.data"
                :key="m.id"
                class="flex"
                :class="selected.has(m.id) && 'bg-muted/50'"
            >
                <label class="flex items-start pt-4 pl-4">
                    <Checkbox
                        :model-value="selected.has(m.id)"
                        :aria-label="`Select ${m.subject ?? '(no subject)'}`"
                        @update:model-value="
                            (v) => selected.toggle(m.id, v === true)
                        "
                    />
                </label>
                <Link
                    :href="`${urls.inbox}/${m.id}`"
                    class="flex min-w-0 flex-1 gap-3 px-4 py-3 transition-colors hover:bg-muted/50 focus-visible:bg-muted/50 focus-visible:outline-none"
                    :class="!m.is_read && 'bg-primary/[0.04]'"
                >
                    <span
                        class="mt-1.5 size-2 shrink-0 rounded-full"
                        :class="m.is_read ? 'bg-transparent' : 'bg-primary'"
                        :aria-label="m.is_read ? undefined : 'Unread'"
                    />
                    <span class="min-w-0 flex-1">
                        <span class="flex items-baseline gap-2">
                            <span
                                class="min-w-0 flex-1 truncate text-[13.5px]"
                                :class="
                                    m.is_read
                                        ? 'text-foreground'
                                        : 'font-bold text-foreground'
                                "
                                >{{ sender(m) }}</span
                            >
                            <AppIcon
                                v-if="m.has_attachments"
                                name="attach_file"
                                :size="14"
                                class="shrink-0 text-muted-foreground"
                                aria-label="Has attachments"
                            />
                            <time
                                class="shrink-0 text-[11px] text-muted-foreground"
                                :datetime="m.received_at ?? undefined"
                                >{{ relativeTime(m.received_at) }}</time
                            >
                        </span>
                        <span
                            class="block truncate text-[13px]"
                            :class="
                                m.is_read
                                    ? 'text-foreground'
                                    : 'font-semibold text-foreground'
                            "
                            >{{ m.subject ?? '(no subject)' }}</span
                        >
                        <span
                            class="block truncate text-[12px] text-muted-foreground"
                            >{{ m.preview }}</span
                        >
                        <span
                            v-if="accounts.length > 1 && m.mailbox"
                            class="block truncate text-[11px] text-muted-foreground"
                            >{{ m.mailbox }}</span
                        >
                    </span>
                </Link>
            </li>
        </ul>
        <TablePagination v-if="messages.last_page > 1" :meta="messages" />
    </PanelCard>

    <p v-if="lastSync" class="mt-3 text-[11px] text-muted-foreground">
        Last checked {{ relativeTime(lastSync) }}. Mail is checked automatically
        every few minutes.
    </p>
</template>
