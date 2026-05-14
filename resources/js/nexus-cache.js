const DB_NAME = 'nexus_web_cache';
const DB_VERSION = 1;
const MESSAGE_STORE = 'messages';
const CONVERSATION_STORE = 'conversationMetadata';
const STATIC_STORE = 'staticInfo';

class NexusCacheManager {
    constructor() {
        this.db = null;
        this.openDatabase();
    }

    openDatabase() {
        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onupgradeneeded = (event) => {
            const db = event.target.result;

            if (!db.objectStoreNames.contains(MESSAGE_STORE)) {
                const store = db.createObjectStore(MESSAGE_STORE, { keyPath: 'messageId' });
                store.createIndex('conversationId_createdAt', ['conversationId', 'createdAt']);
                store.createIndex('conversationId_messageId', ['conversationId', 'messageId']);
                store.createIndex('conversationId_status', ['conversationId', 'status']);
            }

            if (!db.objectStoreNames.contains(CONVERSATION_STORE)) {
                db.createObjectStore(CONVERSATION_STORE, { keyPath: 'conversationId' });
            }

            if (!db.objectStoreNames.contains(STATIC_STORE)) {
                db.createObjectStore(STATIC_STORE, { keyPath: 'key' });
            }
        };

        request.onsuccess = (event) => {
            this.db = event.target.result;
        };

        request.onerror = () => {
            console.warn('NexusCacheManager: IndexedDB database open failed.');
        };
    }

    saveConversationPointer(conversationId) {
        try {
            window.localStorage.setItem('nexus_activeConversationId', conversationId);
        } catch (error) {
            console.warn('NexusCacheManager: Failed to save active conversation pointer.', error);
        }
    }

    async cacheMessage(message) {
        if (!this.db) return;
        const tx = this.db.transaction(MESSAGE_STORE, 'readwrite');
        const store = tx.objectStore(MESSAGE_STORE);
        store.put(message);
        return tx.complete;
    }

    async getConversationMessages(conversationId, limit = 50, direction = 'desc') {
        if (!this.db) return [];
        return new Promise((resolve) => {
            const tx = this.db.transaction(MESSAGE_STORE, 'readonly');
            const index = tx.objectStore(MESSAGE_STORE).index('conversationId_createdAt');
            const range = IDBKeyRange.bound([conversationId, ''], [conversationId, '\uffff']);
            const request = index.openCursor(range, direction === 'desc' ? 'prev' : 'next');
            const results = [];

            request.onsuccess = (event) => {
                const cursor = event.target.result;
                if (cursor && results.length < limit) {
                    results.push(cursor.value);
                    cursor.continue();
                } else {
                    resolve(direction === 'desc' ? results : results.reverse());
                }
            };

            request.onerror = () => resolve([]);
        });
    }

    async storeStaticInfo(key, value) {
        if (!this.db) return;
        const tx = this.db.transaction(STATIC_STORE, 'readwrite');
        tx.objectStore(STATIC_STORE).put({ key, value, updatedAt: new Date().toISOString() });
        return tx.complete;
    }

    async getStaticInfo(key) {
        if (!this.db) return null;
        return new Promise((resolve) => {
            const tx = this.db.transaction(STATIC_STORE, 'readonly');
            const request = tx.objectStore(STATIC_STORE).get(key);
            request.onsuccess = (event) => resolve(event.target.result?.value ?? null);
            request.onerror = () => resolve(null);
        });
    }

    async clearConversationCache(conversationId) {
        if (!this.db) return;
        const tx = this.db.transaction(MESSAGE_STORE, 'readwrite');
        const index = tx.objectStore(MESSAGE_STORE).index('conversationId_messageId');
        const range = IDBKeyRange.bound([conversationId, ''], [conversationId, '\uffff']);
        const request = index.openCursor(range);

        request.onsuccess = (event) => {
            const cursor = event.target.result;
            if (cursor) {
                cursor.delete();
                cursor.continue();
            }
        };

        return tx.complete;
    }
}

window.NexusCacheManager = new NexusCacheManager();

if (window.Livewire) {
    window.Livewire.on('message-received', (event) => {
        if (event && event.conversationId) {
            try {
                window.localStorage.setItem('nexus_lastMessageConversationId', event.conversationId);
            } catch (error) {
                console.warn('NexusCacheManager: Unable to persist last message conversation id.', error);
            }
        }
    });
}

export default window.NexusCacheManager;
