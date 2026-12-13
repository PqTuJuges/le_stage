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
            {
                title: 'Nouveau stagiaire',
                href: '/superviseur/etudiants/creer',
            },
        ],
    },
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/superviseur/etudiants', {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
}
</script>

<template>
    <Head title="Nouveau stagiaire" />

    <form class="flex max-w-md flex-col gap-4 p-4" @submit.prevent="submit">
        <h1 class="text-xl font-semibold">Nouveau stagiaire</h1>

        <div class="grid gap-2">
            <Label for="name">Nom et prénom</Label>
            <Input id="name" v-model="form.name" autocomplete="off" />
            <InputError :message="form.errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="email">E-mail</Label>
            <Input
                id="email"
                v-model="form.email"
                type="email"
                placeholder="prenom.nom@etu.example"
            />
            <InputError :message="form.errors.email" />
        </div>

        <div class="grid gap-2">
            <Label for="password">Mot de passe provisoire</Label>
            <Input
                id="password"
                v-model="form.password"
                type="password"
                autocomplete="new-password"
            />
            <InputError :message="form.errors.password" />
        </div>

        <div class="grid gap-2">
            <Label for="password_confirmation">Confirmer le mot de passe</Label>
            <Input
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                autocomplete="new-password"
            />
        </div>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing"
                >Créer le compte</Button
            >
            <Button as="a" href="/superviseur/stages" variant="outline"
                >Annuler</Button
            >
        </div>
    </form>
</template>
