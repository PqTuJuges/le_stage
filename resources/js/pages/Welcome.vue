<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard, login } from '@/routes';
</script>

<template>
    <Head title="Suivi des stages" />

    <div
        class="flex min-h-screen flex-col bg-[#FDFDFC] text-[#1b1b18] dark:bg-[#0a0a0a] dark:text-[#EDEDEC]"
    >
        <header
            class="mx-auto flex w-full max-w-4xl items-center justify-between p-6"
        >
            <span class="font-semibold">Suivi des stages</span>
            <Link
                v-if="$page.props.auth.user"
                :href="dashboard()"
                class="rounded-sm border px-5 py-1.5 text-sm"
            >
                Tableau de bord
            </Link>
            <Link
                v-else
                :href="login()"
                class="rounded-sm border px-5 py-1.5 text-sm"
            >
                Se connecter
            </Link>
        </header>

        <main
            class="mx-auto flex w-full max-w-4xl flex-1 flex-col justify-center gap-8 p-6"
        >
            <div class="space-y-3">
                <h1 class="text-3xl font-semibold">
                    Le suivi des stages du BES Web Developer
                </h1>
                <p class="max-w-2xl text-muted-foreground">
                    Fini le journal de bord sur papier et les heures recopiées à
                    la main : chaque stagiaire encode ses journées en ligne, et
                    le superviseur voit en continu qui atteindra les 200 heures
                    avant le 1er mai.
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-lg border p-5">
                    <h2 class="mb-2 font-semibold">Pour le superviseur</h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li>
                            Créer les comptes des stagiaires et leurs stages.
                        </li>
                        <li>Joindre le scan de la convention et la signer.</li>
                        <li>Chercher, filtrer et trier tous les stages.</li>
                        <li>
                            Voir les heures de chacun sur le tableau de bord.
                        </li>
                    </ul>
                </div>
                <div class="rounded-lg border p-5">
                    <h2 class="mb-2 font-semibold">Pour le stagiaire</h2>
                    <ul class="list-disc space-y-1 pl-5 text-sm">
                        <li>Encoder ses journées : heures, lieu et tâches.</li>
                        <li>Suivre son total d'heures sur 200.</li>
                        <li>
                            L'encodage s'ouvre dès que la convention est signée.
                        </li>
                    </ul>
                </div>
            </div>
        </main>

        <footer
            class="mx-auto flex w-full max-w-4xl gap-4 p-6 text-sm text-muted-foreground"
        >
            <span>IFOSUP Wavre · 5XDYN · 2026-2027</span>
            <Link href="/a-propos" class="underline">À propos</Link>
            <Link href="/mentions-legales" class="underline">
                Mentions légales
            </Link>
        </footer>
    </div>
</template>
