<script setup lang="ts">
import { InlineEditForm } from '@statamic/cms';
import { dateFormatter } from '@statamic/cms/api';
import { Head, Link } from '@statamic/cms/inertia';
import { Badge, CardPanel, Description, Header, Table, TableCell, TableColumn, TableColumns, TableRow, TableRows } from '@statamic/cms/ui';
import { nextTick, ref, useTemplateRef, type ComponentPublicInstance } from 'vue';
import { revealLink } from '../revealLink';

interface Source {
    type: 'entry' | 'term' | 'global' | 'nav';
    title: string;
    editUrl: string | null;
    site: string | null;
    field: string;
    fieldHandle: string;
    tab: string | null;
    missing: boolean;
}

interface DeadLink {
    url: string;
    reason: string;
    reasonLabel: string;
    status: number | null;
    sources: Source[];
}

interface Form {
    formComponent: string;
    formComponentProps: Record<string, string>;
    formStackSize: string | null;
}

defineProps<{
    checkedAt: string | null;
    checked: number;
    forms: Record<'entry' | 'term', Form>;
    links: DeadLink[];
}>();

// The edit page opens on the tab of the field, as Statamic remembers a tab in the URL hash.
function editUrl(source: Source): string | null {
    return source.editUrl !== null && source.tab !== null ? `${source.editUrl}#${source.tab}` : source.editUrl;
}

// An entry or term opens in a stack, as the entries and terms fieldtypes open theirs, at the link. Global sets and
// navigations have no such form and open their page.
const editing = ref<{ type: 'entry' | 'term'; item: { title: string; edit_url: string }; key: string } | null>(null);
const inlineForm = useTemplateRef<ComponentPublicInstance>('inlineForm');
const saved = ref<string[]>([]);
let revealing: AbortController | null = null;

function sourceKey(link: DeadLink, index: number): string {
    return `${link.url}|${index}`;
}

async function edit(event: MouseEvent, link: DeadLink, source: Source, index: number): Promise<void> {
    if (
        (source.type !== 'entry' && source.type !== 'term') ||
        source.editUrl === null ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey
    ) {
        return;
    }

    event.preventDefault();
    editing.value = { type: source.type, item: { title: source.title, edit_url: source.editUrl }, key: sourceKey(link, index) };
    await nextTick();

    // Statamic names the publish container of an inline form after the uid of the form component.
    const uid = inlineForm.value?.$.uid;

    if (uid === undefined) {
        return;
    }

    revealing = new AbortController();
    void revealLink(
        { container: `relate-fieldtype-inline-${uid}`, tab: source.tab, field: source.fieldHandle, url: link.url },
        revealing.signal,
    );
}

function closed(): void {
    revealing?.abort();
    editing.value = null;
}

function updated(): void {
    if (editing.value !== null && !saved.value.includes(editing.value.key)) {
        saved.value = [...saved.value, editing.value.key];
    }
}
</script>

<template>
    <Head :title="__('Dead Links')" />

    <div class="max-w-page mx-auto">
        <Header :title="__('Dead Links')" icon="link">
            <template v-if="checkedAt !== null">
                <Badge :prepend="__('Last check')" :text="dateFormatter.format(checkedAt, 'datetime')" />
                <Badge :prepend="__('Links checked')" :text="checked" />
                <Badge :prepend="__('Broken links')" :text="links.length" :color="links.length > 0 ? 'red' : 'green'" />
            </template>
        </Header>

        <CardPanel v-if="checkedAt === null" :heading="__('No check has run yet')">
            <Description>
                {{ __('Run the check with this command on the server:') }}
                <code>php please juicebox:dead-links:check</code>
            </Description>
        </CardPanel>

        <CardPanel v-else :heading="__('Broken links')">
            <Description v-if="links.length === 0" :text="__('The last check found no broken links.')" />

            <template v-else>
                <Description v-if="saved.length > 0" class="mb-4" :text="__('Saved items stay listed until the next check.')" />

                <Table>
                    <TableColumns>
                        <TableColumn v-text="__('URL')" />
                        <TableColumn v-text="__('Reason')" />
                        <TableColumn v-text="__('Found in')" />
                    </TableColumns>
                    <TableRows>
                        <TableRow v-for="link in links" :key="link.url">
                            <TableCell class="break-all" v-text="link.url" />
                            <TableCell class="whitespace-nowrap" v-text="link.reasonLabel" />
                            <TableCell>
                                <div class="space-y-1">
                                    <div
                                        v-for="(source, index) in link.sources"
                                        :key="index"
                                        class="flex flex-wrap items-center gap-x-2 gap-y-1"
                                    >
                                        <a
                                            v-if="source.editUrl && (source.type === 'entry' || source.type === 'term')"
                                            :href="editUrl(source) ?? undefined"
                                            class="text-blue-600 hover:underline dark:text-blue-400"
                                            @click="edit($event, link, source, index)"
                                            v-text="source.title"
                                        />
                                        <Link
                                            v-else-if="source.editUrl"
                                            :href="editUrl(source) ?? undefined"
                                            class="text-blue-600 hover:underline dark:text-blue-400"
                                            v-text="source.title"
                                        />
                                        <span v-else :class="{ 'text-red-600 dark:text-red-400': source.missing }" v-text="source.title" />
                                        <Badge v-if="source.site" size="sm" :prepend="__('Site')" :text="source.site" />
                                        <Badge size="sm" :prepend="__('Field')" :text="source.field" />
                                        <Badge v-if="saved.includes(sourceKey(link, index))" size="sm" color="green" :text="__('Saved')" />
                                    </div>
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableRows>
                </Table>
            </template>
        </CardPanel>

        <InlineEditForm
            v-if="editing"
            ref="inlineForm"
            :item="editing.item"
            :component="forms[editing.type].formComponent"
            :component-props="forms[editing.type].formComponentProps"
            :stack-size="forms[editing.type].formStackSize ?? undefined"
            @updated="updated"
            @closed="closed"
        />
    </div>
</template>
