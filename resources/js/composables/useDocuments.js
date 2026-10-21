import { ref } from 'vue';
import { api } from '../api';

export function useDocuments() {
    const documents = ref([]);
    const loading = ref(false);
    const error = ref('');

    async function run(action) {
        loading.value = true;
        error.value = '';
        try {
            await action();
            documents.value = await api.documents();
        } catch (e) {
            error.value = e.message;
        } finally {
            loading.value = false;
        }
    }

    return {
        documents,
        loading,
        error,
        refresh: () => run(async () => {}),
        uploadFiles: (files) => run(async () => {
            for (const file of files) await api.uploadFile(file);
        }),
        uploadText: (title, content) => run(() => api.uploadText(title, content)),
        remove: (id) => run(() => api.deleteDocument(id)),
    };
}
