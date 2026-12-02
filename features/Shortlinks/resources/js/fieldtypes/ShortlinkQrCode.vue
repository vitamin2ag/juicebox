<script setup lang="ts">
import { Fieldtype } from '@statamic/cms';
import { Button, Description } from '@statamic/cms/ui';

// Statamic defines the props and events every fieldtype takes; oxlint cannot see through the reference.
// oxlint-disable-next-line vue/valid-define-emits
defineEmits(Fieldtype.emits);
// oxlint-disable-next-line vue/valid-define-props
const props = defineProps(Fieldtype.props);

const config = props.config as { qr_url?: string; url?: string };
</script>

<template>
    <div v-if="config.qr_url" class="flex flex-col items-start gap-3">
        <img :src="config.qr_url" :alt="__('QR code of :url', { url: config.url })" />
        <!-- A plain link: the Inertia link a button uses for its href cannot download a file. -->
        <Button as="a" :href="config.qr_url" :text="__('Download QR code')" icon="download" size="sm" class="w-full" />
    </div>
    <Description v-else :text="__('The QR code appears after saving.')" />
</template>
