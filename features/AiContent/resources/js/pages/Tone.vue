<script setup lang="ts">
import { Form, Head } from '@statamic/cms/inertia';
import { Button, CardPanel, Field, Header, Select, Textarea } from '@statamic/cms/ui';
import { computed, ref } from 'vue';

type Site = { handle: string; name: string; tone: string };

const props = defineProps<{
    sites: Site[];
    site: string;
    submitUrl: string;
}>();

const handle = ref(props.sites.some((site) => site.handle === props.site) ? props.site : (props.sites[0]?.handle ?? ''));
const tones = ref<Record<string, string>>(Object.fromEntries(props.sites.map((site) => [site.handle, site.tone])));
const options = computed(() => props.sites.map((site) => ({ label: site.name, value: site.handle })));
</script>

<template>
    <Head :title="__('AI Tone')" />

    <Form :action="submitUrl" method="post" class="max-w-page mx-auto" v-slot="{ errors, processing }">
        <Header :title="__('AI Tone')" icon="ai-sparks">
            <Button type="submit" variant="primary" :text="__('Save')" :disabled="processing" />
        </Header>

        <CardPanel :heading="__('Tone of voice')">
            <input type="hidden" name="site" :value="handle" />

            <div class="space-y-6">
                <Field v-if="sites.length > 1" :label="__('Site')" :error="errors.site">
                    <Select v-model="handle" :options="options" class="w-64" />
                </Field>

                <Field
                    :label="__('Tone')"
                    :instructions="
                        __(
                            'How the AI writes on this site, for example the form of address, the voice and words to avoid. Added to every generation.',
                        )
                    "
                    :error="errors.tone"
                >
                    <Textarea :key="handle" name="tone" v-model="tones[handle]" :rows="10" />
                </Field>
            </div>
        </CardPanel>
    </Form>
</template>
