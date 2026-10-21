// Pequeño cliente para la API de /api. Devuelve el JSON o lanza un Error con el mensaje del servidor.
async function request(method, url, body) {
    const isForm = body instanceof FormData;

    const response = await fetch(`/api${url}`, {
        method,
        headers: {
            Accept: 'application/json',
            ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
    });

    if (response.status === 204) return null;

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
        throw new Error(firstError ?? data.message ?? `Error ${response.status}`);
    }

    return data;
}

export const api = {
    documents: () => request('GET', '/documents'),
    uploadFile: (file) => {
        const form = new FormData();
        form.append('file', file);
        return request('POST', '/documents', form);
    },
    uploadText: (title, content) => request('POST', '/documents', { title, content }),
    deleteDocument: (id) => request('DELETE', `/documents/${id}`),
    ask: (question) => request('POST', '/ask', { question }),
};
