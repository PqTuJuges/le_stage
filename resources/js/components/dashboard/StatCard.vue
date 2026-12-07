<script setup lang="ts">
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    label: string;
    value: string | number;
}>();
</script>

<template>
    <Card>
        <CardContent>
            <p class="text-sm text-muted-foreground">{{ label }}</p>
            <p class="text-2xl font-semibold">{{ value }}</p>
        </CardContent>
    </Card>
</template>
