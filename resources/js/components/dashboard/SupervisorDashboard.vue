<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import StatCard from '@/components/dashboard/StatCard.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { formatDate, formatHours } from '@/lib/format';
import type { InternshipRow, SupervisorStats } from '@/types';

defineProps<{
    stats: SupervisorStats;
    internships: InternshipRow[];
}>();

function sign(url: string): void {
    if (!window.confirm('Signer cette convention de stage ?')) {
        return;
    }

    router.patch(url, {}, { preserveScroll: true });
}
</script>

<template>
    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Tableau de bord"
            description="Vue d'ensemble des stages et des heures encodées"
        />

        <div class="grid gap-4 md:grid-cols-3">
            <StatCard label="Étudiants" :value="stats.interns" />
            <StatCard label="Sans stage" :value="stats.withoutInternship" />
            <StatCard
                label="Heures encodées"
                :value="formatHours(stats.totalHours)"
            />
            <StatCard label="Conventions à signer" :value="stats.pending" />
            <StatCard label="Conventions signées" :value="stats.signed" />
        </div>

        <p
            v-if="internships.length === 0"
            class="text-sm text-muted-foreground"
        >
            Aucun stage pour le moment.
        </p>

        <table v-else class="w-full text-sm">
            <thead>
                <tr class="border-b">
                    <th class="py-2 text-left">Étudiant</th>
                    <th class="py-2 text-left">Entreprise</th>
                    <th class="py-2 text-left">Période</th>
                    <th class="py-2 text-left">Convention</th>
                    <th class="py-2 text-left">Journées</th>
                    <th class="py-2 text-left">Heures</th>
                    <th class="py-2 text-left">Dernière journée</th>
                    <th class="py-2 text-left">Action</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="internship in internships"
                    :key="internship.id"
                    class="border-b"
                >
                    <td class="py-2">{{ internship.internName }}</td>
                    <td class="py-2">{{ internship.companyName }}</td>
                    <td class="py-2">
                        {{ formatDate(internship.startsOn) }} –
                        {{ formatDate(internship.endsOn) }}
                    </td>
                    <td class="py-2">
                        {{ internship.agreementSigned ? 'Signée' : 'À signer' }}
                    </td>
                    <td class="py-2">{{ internship.entriesCount }}</td>
                    <td class="py-2">{{ formatHours(internship.hours) }}</td>
                    <td class="py-2">
                        {{ formatDate(internship.lastEntryOn) }}
                    </td>
                    <td class="py-2">
                        <Button
                            v-if="internship.signUrl"
                            type="button"
                            data-test="sign-agreement"
                            @click="sign(internship.signUrl)"
                        >
                            Signer la convention
                        </Button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
