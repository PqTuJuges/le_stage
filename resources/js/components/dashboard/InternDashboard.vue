<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import StatCard from '@/components/dashboard/StatCard.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatHours } from '@/lib/format';
import type { InternshipSummary, InternStats, JournalEntryRow } from '@/types';

defineProps<{
    internship: InternshipSummary | null;
    stats: InternStats;
    recentEntries: JournalEntryRow[];
    journalUrl: string;
    createUrl: string;
}>();
</script>

<template>
    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Tableau de bord"
            :description="
                internship
                    ? `Stage chez ${internship.companyName}, du ${formatDate(internship.startsOn)} au ${formatDate(internship.endsOn)}`
                    : 'Votre superviseur n\'a pas encore encodé votre stage.'
            "
        />

        <template v-if="internship">
            <div class="grid gap-4 md:grid-cols-4">
                <StatCard
                    label="Heures encodées"
                    :value="formatHours(stats.totalHours)"
                />
                <StatCard label="Journées" :value="stats.entriesCount" />
                <StatCard
                    label="Dernière journée"
                    :value="formatDate(stats.lastEntryOn)"
                />
                <StatCard
                    label="Convention"
                    :value="internship.agreementSigned ? 'Signée' : 'À signer'"
                />
            </div>

            <div class="flex gap-4">
                <Button as-child>
                    <Link :href="createUrl">Encoder une journée</Link>
                </Button>
                <Button as-child variant="outline">
                    <Link :href="journalUrl">Mon journal</Link>
                </Button>
            </div>

            <ul v-if="recentEntries.length" class="text-sm">
                <li
                    v-for="entry in recentEntries"
                    :key="entry.id"
                    class="border-b py-2"
                >
                    {{ formatDate(entry.workedOn) }} –
                    {{ formatHours(entry.hours) }} – {{ entry.tasks }}
                </li>
            </ul>
        </template>
    </div>
</template>
