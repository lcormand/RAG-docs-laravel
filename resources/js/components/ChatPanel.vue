<script setup>
import { nextTick, ref, watch } from 'vue';
import { useChat } from '../composables/useChat';
import MessageText from './MessageText.vue';

const { messages, thinking, ask } = useChat();
const question = ref('');
const list = ref(null);

const examples = [
    '¿Cuánto cuesta alquilar una bici eléctrica?',
    '¿Hasta cuándo puedo cancelar gratis?',
    '¿Cuántos días de vacaciones hay?',
];

function send(text = question.value) {
    const q = text.trim();
    if (q.length < 3 || thinking.value) return;
    question.value = '';
    ask(q);
}

watch(() => messages.value.length, async () => {
    await nextTick();
    list.value?.scrollTo({ top: list.value.scrollHeight, behavior: 'smooth' });
});
</script>

<template>
    <section class="flex h-[calc(100vh-9rem)] min-h-[480px] min-w-0 flex-col rounded-xl border border-stone-200 bg-white">
        <div ref="list" class="flex-1 space-y-4 overflow-y-auto p-4">
            <div v-if="!messages.length" class="flex h-full flex-col items-center justify-center gap-3 text-center">
                <p class="text-stone-500">Haz una pregunta sobre tus documentos.</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <button
                        v-for="example in examples"
                        :key="example"
                        type="button"
                        class="rounded-full border border-stone-200 px-3 py-1 text-sm hover:bg-stone-50"
                        @click="send(example)"
                    >
                        {{ example }}
                    </button>
                </div>
            </div>

            <div v-for="(message, i) in messages" :key="i" :class="message.role === 'user' ? 'flex justify-end' : ''">
                <div v-if="message.role === 'user'" class="max-w-[80%] rounded-2xl rounded-br-sm bg-stone-900 px-4 py-2 text-white">
                    {{ message.text }}
                </div>

                <div v-else-if="message.role === 'error'" class="rounded-lg bg-red-50 px-4 py-2 text-sm text-red-700">
                    {{ message.text }}
                </div>

                <div v-else class="max-w-[90%] space-y-3">
                    <div class="rounded-2xl rounded-bl-sm bg-stone-100 px-4 py-2 leading-relaxed">
                        <MessageText :text="message.text" />
                    </div>

                    <details v-if="message.sources?.length" class="text-sm">
                        <summary class="cursor-pointer text-stone-500">Fuentes ({{ message.sources.length }})</summary>
                        <ol class="mt-2 space-y-2">
                            <li v-for="(source, n) in message.sources" :key="source.chunk_id" class="rounded-lg border border-stone-200 p-3">
                                <div class="mb-1 flex items-center justify-between gap-2 text-xs text-stone-500">
                                    <span><b class="text-emerald-700">[{{ n + 1 }}]</b> {{ source.document }}</span>
                                    <span>similitud {{ source.score }}</span>
                                </div>
                                <p class="whitespace-pre-line text-stone-700">{{ source.content }}</p>
                            </li>
                        </ol>
                    </details>
                </div>
            </div>

            <p v-if="thinking" class="animate-pulse text-sm text-stone-500">Buscando en los documentos…</p>
        </div>

        <form class="flex gap-2 border-t border-stone-200 p-3" @submit.prevent="send()">
            <input
                v-model="question"
                placeholder="Escribe tu pregunta…"
                class="min-w-0 flex-1 rounded-lg border border-stone-300 px-3 py-2"
                :disabled="thinking"
            >
            <button :disabled="thinking || question.trim().length < 3" class="rounded-lg bg-emerald-600 px-4 py-2 font-medium text-white disabled:opacity-50">
                Preguntar
            </button>
        </form>
    </section>
</template>
