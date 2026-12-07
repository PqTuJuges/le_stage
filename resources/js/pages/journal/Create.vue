<script setup lang="ts">
import { Head, useForm, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import Heading from "@/components/Heading.vue";
import InputError from "@/components/InputError.vue";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { formatDate } from "@/lib/format";
import type { InternshipSummary, LocationOption } from "@/types";

defineOptions({
    layout: {
        breadcrumbs: [
            { title: "Mon journal", href: "/etudiant/journal" },
            { title: "Encoder une journée", href: "/etudiant/journal/encoder" },
        ],
    },
});

const props = defineProps<{
    internship: InternshipSummary;
    storeUrl: string;
    journalUrl: string;
    locations: LocationOption[];
}>();

const page = usePage();

// Erreur de la règle R1 (convention non signée), renvoyée par le serveur.
const agreementError = computed(() => page.props.errors.agreement);

const form = useForm({
    worked_on: "",
    hours: "7.5",
    location: "on_site",
    tasks: "",
});

function submit(): void {
    form.post(props.storeUrl);
}
</script>

<template>
    <Head title="Encoder une journée" />

    <div class="flex flex-col gap-6 p-4">
        <Heading
            title="Encoder une journée"
            :description="`Stage chez ${internship.companyName}, du ${formatDate(internship.startsOn)} au ${formatDate(internship.endsOn)}`"
        />

        <InputError
            :message="
                internship.agreementSigned
                    ? agreementError
                    : 'La convention de stage n\'est pas encore signée : vous ne pouvez pas encoder d\'heures.'
            "
        />

        <form class="space-y-6" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="worked_on">Date</Label>
                <Input
                    id="worked_on"
                    v-model="form.worked_on"
                    type="date"
                    :min="internship.startsOn"
                    :max="internship.endsOn"
                    required
                />
                <InputError :message="form.errors.worked_on" />
            </div>

            <div class="grid gap-2">
                <Label for="hours">Nombre d'heures</Label>
                <Input
                    id="hours"
                    v-model="form.hours"
                    type="number"
                    step="0.25"
                    min="0.25"
                    max="24"
                    required
                />
                <InputError :message="form.errors.hours" />
            </div>

            <div class="grid gap-2">
                <Label>Lieu</Label>
                <div class="flex gap-4">
                    <label
                        v-for="location in locations"
                        :key="location.value"
                        class="flex items-center gap-2 text-sm"
                    >
                        <input
                            v-model="form.location"
                            type="radio"
                            name="location"
                            :value="location.value"
                        />
                        {{ location.label }}
                    </label>
                </div>
                <InputError :message="form.errors.location" />
            </div>

            <div class="grid gap-2">
                <Label for="tasks">Tâches effectuées</Label>
                <textarea
                    id="tasks"
                    v-model="form.tasks"
                    class="w-full rounded-md border px-3 py-2"
                    rows="4"
                    required
                />
                <InputError :message="form.errors.tasks" />
            </div>

            <Button
                type="submit"
                :disabled="form.processing || !internship.agreementSigned"
            >
                Enregistrer la journée
            </Button>
        </form>
    </div>
</template>
