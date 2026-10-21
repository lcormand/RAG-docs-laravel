<script setup>
import { onMounted, ref } from 'vue';
import { useDocuments } from '../composables/useDocuments';

const { documents, loading, error, refresh, uploadFiles, uploadText, remove } = useDocuments();

const mode = ref('file');
const title = ref('');
const content = ref('');
const dragging = ref(false);

onMounted(refresh);

function onFiles(fileList) {
    const files = [...fileList].filter((f) => /\.(md|txt)$/i.test(f.name));
    if (files.length) uploadFiles(files);
}

async function submitText() {
    if (!title.value.trim() || !content.value.trim()) return;
    await uploadText(title.value, content.value);
    if (!error.value) {
        title.value = '';
        content.value = '';
    }
}
</script>

<template>
    <section class="flex min-w-0 flex-col gap-4 rounded-xl border border-stone-200 bg-white p-4">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold">Documentos</h2>
            <div class="flex rounded-lg bg-stone-100 p-0.5 text-sm">
                <button
                    v-for="option in [{ id: 'file', label: 'Archivo' }, { id: 'text', label: 'Texto' }]"
                    :key="option.id"
                    type="button"
                    class="rounded-md px-3 py-1"
                    :class="mode === option.id ? 'bg-white shadow-sm' : 'text-stone-500'"
                    @click="mode = option.id"
                >
                    {{ option.label }}
                </button>
            </div>
        </div>

        <label
            v-if="mode === 'file'"
            class="flex cursor-pointer flex-col items-center gap-1 rounded-lg border-2 border-dashed px-4 py-6 text-center text-sm transition"
            :class="dragging ? 'border-emerald-500 bg-emerald-50' : 'border-stone-300 hover:border-stone-400'"
            @dragover.prevent="dragging = true"
            @dragleave="dragging = false"
            @drop.prevent="dragging = false; onFiles($event.dataTransfer.files)"
        >
            <span class="font-medium">Arrastra archivos .md o .txt</span>
            <span class="text-stone-500">o haz clic para elegirlos</span>
            <input type="file" accept=".md,.txt" multiple class="sr-only" @change="onFiles($event.target.files)">
        </label>

        <form v-else class="flex flex-col gap-2" @submit.prevent="submitText">
            <input v-model="title" placeholder="Título" class="rounded-lg border border-stone-300 px-3 py-2 text-sm">
            <textarea v-model="content" rows="5" placeholder="Pega aquí el texto…" class="rounded-lg border border-stone-300 px-3 py-2 text-sm" />
            <button :disabled="loading" class="rounded-lg bg-stone-900 px-3 py-2 text-sm font-medium text-white disabled:opacity-50">
                Añadir
            </button>
        </form>

        <p v-if="loading" class="text-sm text-stone-500">Indexando… (calculando embeddings)</p>
        <p v-if="error" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

        <ul class="flex flex-col divide-y divide-stone-100">
            <li v-for="doc in documents" :key="doc.id" class="flex items-center justify-between gap-2 py-2">
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">{{ doc.title }}</p>
                    <p class="text-xs text-stone-500">{{ doc.chunks_count }} fragmentos</p>
                </div>
                <button
                    type="button"
                    class="rounded-md px-2 py-1 text-xs text-stone-500 hover:bg-red-50 hover:text-red-700"
                    :aria-label="`Borrar ${doc.title}`"
                    @click="remove(doc.id)"
                >
                    Borrar
                </button>
            </li>
            <li v-if="!documents.length && !loading" class="py-4 text-center text-sm text-stone-500">
                Aún no hay documentos. Sube uno o ejecuta <code class="rounded bg-stone-100 px-1">php artisan rag:samples</code>.
            </li>
        </ul>
    </section>
</template>
