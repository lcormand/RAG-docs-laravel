<script setup>
import { computed } from 'vue';

const props = defineProps({ text: { type: String, required: true } });

// Separa las citas tipo [1] para resaltarlas sin usar v-html (evita XSS).
const parts = computed(() =>
    props.text.split(/(\[\d+\])/g).filter(Boolean).map((value) => ({
        value,
        cite: /^\[\d+\]$/.test(value),
    })),
);
</script>

<template>
    <p class="whitespace-pre-line">
        <template v-for="(part, i) in parts" :key="i">
            <sup v-if="part.cite" class="mx-0.5 rounded bg-emerald-100 px-1 font-semibold text-emerald-800">{{ part.value }}</sup>
            <template v-else>{{ part.value }}</template>
        </template>
    </p>
</template>
