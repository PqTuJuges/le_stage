<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import InternDashboard from "@/components/dashboard/InternDashboard.vue";
import SupervisorDashboard from "@/components/dashboard/SupervisorDashboard.vue";
import { dashboard } from "@/routes";
import type {
    InternshipRow,
    InternshipSummary,
    InternStats,
    JournalEntryRow,
    Role,
    SupervisorStats,
} from "@/types";

defineOptions({
    layout: {
        breadcrumbs: [{ title: "Tableau de bord", href: dashboard() }],
    },
});

defineProps<{
    role: Role;
    stats: SupervisorStats | InternStats;
    internships?: InternshipRow[];
    internship?: InternshipSummary | null;
    recentEntries?: JournalEntryRow[];
    journalUrl?: string;
    createUrl?: string;
}>();
</script>

<template>
    <Head title="Tableau de bord" />

    <SupervisorDashboard
        v-if="role === 'supervisor'"
        :stats="stats as SupervisorStats"
        :internships="internships ?? []"
    />
    <InternDashboard
        v-else
        :internship="internship ?? null"
        :stats="stats as InternStats"
        :recent-entries="recentEntries ?? []"
        :journal-url="journalUrl ?? ''"
        :create-url="createUrl ?? ''"
    />
</template>
