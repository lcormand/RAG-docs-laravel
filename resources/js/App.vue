<script setup>
import DocumentPanel from './components/DocumentPanel.vue';
import ChatPanel from './components/ChatPanel.vue';
</script>

<template>
    <div class="min-h-screen bg-stone-50 text-stone-900">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-4">
                <span class="grid size-9 place-items-center rounded-lg bg-emerald-600 font-semibold text-white">R</span>
                <div>
                    <h1 class="text-lg font-semibold leading-tight">RAG Docs</h1>
                    <p class="text-sm text-stone-500">Pregunta a tus documentos · Laravel + Vue</p>
                </div>
            </div>
        </header>

        <main class="mx-auto grid max-w-6xl grid-cols-1 gap-6 px-4 py-6 lg:grid-cols-[340px_minmax(0,1fr)]">
            <DocumentPanel />
            <ChatPanel />
        </main>
    </div>
</template>
