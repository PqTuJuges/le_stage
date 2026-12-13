<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Stages', href: '/superviseur/stages' },
            { title: 'Nouveau stage', href: '/superviseur/stages/creer' },
        ],
    },
});

defineProps<{
    interns: { id: number; name: string }[];
}>();

const form = useForm({
    user_id: '',
    company_name: '',
    company_number: '',
    mentor_name: '',
    mentor_email: '',
    mentor_phone: '',
    starts_on: '',
    ends_on: '',
    already_employed: false,
    agreement_file: null as File | null,
});

function choisirFichier(event: Event): void {
    form.agreement_file = (event.target as HTMLInputElement).files?.[0] ?? null;
}

function submit(): void {
    form.post('/superviseur/stages');
}
</script>

<template>
    <Head title="Nouveau stage" />

    <form class="flex max-w-2xl flex-col gap-4 p-4" @submit.prevent="submit">
        <h1 class="text-xl font-semibold">Nouveau stage</h1>

        <div class="grid gap-2">
            <Label for="user_id">Stagiaire</Label>
            <select
                id="user_id"
                v-model="form.user_id"
                class="h-9 rounded-md border bg-transparent px-3 text-sm"
            >
                <option value="">Choisir un stagiaire</option>
                <option v-for="i in interns" :key="i.id" :value="i.id">
                    {{ i.name }}
                </option>
            </select>
            <InputError :message="form.errors.user_id" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="company_name">Entreprise</Label>
                <Input id="company_name" v-model="form.company_name" />
                <InputError :message="form.errors.company_name" />
            </div>
            <div class="grid gap-2">
                <Label for="company_number">N° d'entreprise (BCE)</Label>
                <Input
                    id="company_number"
                    v-model="form.company_number"
                    placeholder="0000.000.000"
                />
                <InputError :message="form.errors.company_number" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="grid gap-2">
                <Label for="mentor_name">Maître de stage</Label>
                <Input id="mentor_name" v-model="form.mentor_name" />
                <InputError :message="form.errors.mentor_name" />
            </div>
            <div class="grid gap-2">
                <Label for="mentor_email">E-mail du maître de stage</Label>
                <Input
                    id="mentor_email"
                    v-model="form.mentor_email"
                    type="email"
                />
                <InputError :message="form.errors.mentor_email" />
            </div>
            <div class="grid gap-2">
                <Label for="mentor_phone">Téléphone</Label>
                <Input id="mentor_phone" v-model="form.mentor_phone" />
                <InputError :message="form.errors.mentor_phone" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="starts_on">Date de début</Label>
                <Input id="starts_on" v-model="form.starts_on" type="date" />
                <InputError :message="form.errors.starts_on" />
            </div>
            <div class="grid gap-2">
                <Label for="ends_on">Date de fin (avant le 1er mai)</Label>
                <Input id="ends_on" v-model="form.ends_on" type="date" />
                <InputError :message="form.errors.ends_on" />
            </div>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input v-model="form.already_employed" type="checkbox" />
            Travaille déjà dans l'entreprise
        </label>

        <div class="grid gap-2">
            <Label for="agreement_file"
                >Scan de la convention (PDF, 5 Mo max)</Label
            >
            <input
                id="agreement_file"
                type="file"
                accept="application/pdf"
                class="text-sm"
                @change="choisirFichier"
            />
            <InputError :message="form.errors.agreement_file" />
        </div>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing"
                >Enregistrer</Button
            >
            <Button as="a" href="/superviseur/stages" variant="outline"
                >Annuler</Button
            >
        </div>
    </form>
</template>
