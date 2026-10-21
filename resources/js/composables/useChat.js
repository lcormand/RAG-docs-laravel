import { ref } from 'vue';
import { api } from '../api';

export function useChat() {
    const messages = ref([]);
    const thinking = ref(false);

    async function ask(question) {
        messages.value.push({ role: 'user', text: question });
        thinking.value = true;

        try {
            const { answer, sources } = await api.ask(question);
            messages.value.push({ role: 'assistant', text: answer, sources });
        } catch (e) {
            messages.value.push({ role: 'error', text: e.message });
        } finally {
            thinking.value = false;
        }
    }

    return { messages, thinking, ask };
}
