<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatDate } from '@/lib/format';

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

const props = defineProps<{
    internships: Internship[];
    filters: {
        search: string;
        status: string;
        sort: string;
        direction: string;
    };
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);
const sort = ref(props.filters.sort);
const direction = ref(props.filters.direction);

const trier = (colonne: string) => {
    direction.value =
        sort.value === colonne && direction.value === 'asc' ? 'desc' : 'asc';
    sort.value = colonne;
    chercher();
};

const fleche = (colonne: string) =>
    sort.value === colonne ? (direction.value === 'asc' ? ' ▲' : ' ▼') : '';

const chercher = () =>
    router.get(
        '/superviseur/stages',
        {
            search: search.value,
            status: status.value,
            sort: sort.value,
            direction: direction.value,
        },
        { preserveState: true, replace: true },
    );

const statut = (s: string) =>
    s === 'signed' ? 'Signée' : 'En attente de signature';
</script>

<template>
    <Head title="Liste des stages" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <h1 class="text-xl font-semibold">Stages</h1>
        <form class="flex gap-2" @submit.prevent="chercher">
            <Input
                v-model="search"
                placeholder="Rechercher un étudiant, une entreprise…"
                class="max-w-sm"
            />
            <select
                v-model="status"
                class="rounded-md border bg-transparent px-3 text-sm"
                @change="chercher"
            >
                <option value="">Convention : toutes</option>
                <option value="signed">Signée</option>
                <option value="pending">En attente</option>
            </select>
            <Button type="submit">Rechercher</Button>
        </form>

        <p v-if="!internships.length" class="text-muted-foreground">
            Aucun stage pour le moment.
        </p>

        <table v-else class="w-full text-left text-sm">
            <thead>
                <tr class="border-b">
                    <th class="py-2">Étudiant</th>
                    <th class="py-2">Étudiant</th>
                    <th class="cursor-pointer" @click="trier('company_name')">
                        Entreprise{{ fleche('company_name') }}
                    </th>
                    <th class="cursor-pointer" @click="trier('starts_on')">
                        Début{{ fleche('starts_on') }}
                    </th>
                    <th class="cursor-pointer" @click="trier('ends_on')">
                        Fin{{ fleche('ends_on') }}
                    </th>
                    <th
                        class="cursor-pointer"
                        @click="trier('agreement_status')"
                    >
                        Convention{{ fleche('agreement_status') }}
                    </th>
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
                    <td>{{ formatDate(s.starts_on) }}</td>
                    <td>{{ formatDate(s.ends_on) }}</td>
                    <td>{{ statut(s.agreement_status) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
