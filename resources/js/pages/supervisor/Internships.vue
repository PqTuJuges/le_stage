<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Stages', href: '/superviseur/stages' }],
    },
});

type Internship = {
    id: number;
    company_name: string;
    starts_on: string;
    ends_on: string;
    agreement_status: 'pending' | 'signed';
    intern: { id: number; name: string; email: string };
};

defineProps<{
    internships: Internship[];
}>();

const statut = (s: string) =>
    s === 'signed' ? 'Signée' : 'En attente de signature';
</script>

<template>
    <Head title="Liste des stages" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <h1 class="text-xl font-semibold">Stages</h1>

        <p v-if="!internships.length" class="text-muted-foreground">
            Aucun stage pour le moment.
        </p>

        <table v-else class="w-full text-left text-sm">
            <thead>
                <tr class="border-b">
                    <th class="py-2">Étudiant</th>
                    <th>Entreprise</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>Convention</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="s in internships" :key="s.id" class="border-b">
                    <td class="py-2">
                        {{ s.intern.name }}<br />
                        <span class="text-muted-foreground">{{
                            s.intern.email
                        }}</span>
                    </td>
                    <td>{{ s.company_name }}</td>
                    <td>{{ s.starts_on }}</td>
                    <td>{{ s.ends_on }}</td>
                    <td>{{ statut(s.agreement_status) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
