<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Tableau de bord', href: dashboard() }],
    },
});

type Entry = { id: number; worked_on: string; hours: string; tasks: string };
type Internship = {
    id: number;
    company_name: string;
    starts_on: string;
    ends_on: string;
    agreement_status: 'pending' | 'signed';
    entries?: Entry[];
};
type Intern = {
    id: number;
    name: string;
    email: string;
    internship: Internship | null;
};

defineProps<{
    role: 'supervisor' | 'intern';
    interns?: Intern[];
    internship?: Internship | null;
    totalHours?: number;
}>();

const statut = (s: string) =>
    s === 'signed' ? 'Signée' : 'En attente de signature';
</script>

<template>
    <Head title="Tableau de bord" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <!-- Superviseur -->
        <template v-if="role === 'supervisor'">
            <h1 class="text-xl font-semibold">Étudiants en stage</h1>
            <p v-if="!interns?.length" class="text-muted-foreground">
                Aucun étudiant pour le moment.
            </p>
            <table v-else class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b">
                        <th class="py-2">Étudiant</th>
                        <th>Entreprise</th>
                        <th>Convention</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="i in interns" :key="i.id" class="border-b">
                        <td class="py-2">
                            {{ i.name }}<br /><span
                                class="text-muted-foreground"
                                >{{ i.email }}</span
                            >
                        </td>
                        <td>
                            {{ i.internship?.company_name ?? 'Aucun stage' }}
                        </td>
                        <td>
                            {{
                                i.internship
                                    ? statut(i.internship.agreement_status)
                                    : '—'
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </template>

        <!-- Étudiant -->
        <template v-else>
            <h1 class="text-xl font-semibold">Mon stage</h1>
            <p v-if="!internship" class="text-muted-foreground">
                Votre superviseur n'a pas encore encodé votre stage.
            </p>
            <template v-else>
                <p>
                    {{ internship.company_name }} — du
                    {{ internship.starts_on }} au {{ internship.ends_on }}<br />
                    Convention : {{ statut(internship.agreement_status) }}<br />
                    Total des heures encodées :
                    <strong>{{ totalHours }} h</strong>
                </p>
                <ul class="text-sm">
                    <li
                        v-for="e in internship.entries"
                        :key="e.id"
                        class="border-b py-2"
                    >
                        {{ e.worked_on }} — {{ e.hours }} h — {{ e.tasks }}
                    </li>
                </ul>
            </template>
        </template>
    </div>
</template>
