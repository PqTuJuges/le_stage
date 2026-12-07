<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatHours } from '@/lib/format';
import type { InternshipSummary, JournalEntryRow } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Mon journal', href: '/etudiant/journal' }],
    },
});

defineProps<{
    internship: InternshipSummary | null;
    entries: JournalEntryRow[];
    totalHours: number;
    createUrl: string;
}>();
</script>

<template>
    <Head title="Mon journal" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Mon journal"
            :description="
                internship
                    ? `Total : ${formatHours(totalHours)} encodées`
                    : 'Votre superviseur n\'a pas encore encodé votre stage.'
            "
        />

        <template v-if="internship">
            <div>
                <Button as-child>
                    <Link :href="createUrl">Encoder une journée</Link>
                </Button>
            </div>

            <p
                v-if="entries.length === 0"
                class="text-sm text-muted-foreground"
            >
                Aucune journée encodée pour le moment.
            </p>

            <table v-else class="w-full text-sm">
                <thead>
                    <tr class="border-b">
                        <th class="py-2 text-left">Date</th>
                        <th class="py-2 text-left">Heures</th>
                        <th class="py-2 text-left">Lieu</th>
                        <th class="py-2 text-left">Tâches</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="entry in entries"
                        :key="entry.id"
                        class="border-b"
                    >
                        <td class="py-2">{{ formatDate(entry.workedOn) }}</td>
                        <td class="py-2">{{ formatHours(entry.hours) }}</td>
                        <td class="py-2">{{ entry.locationLabel }}</td>
                        <td class="py-2">{{ entry.tasks }}</td>
                    </tr>
                </tbody>
            </table>
        </template>
    </div>
</template>
