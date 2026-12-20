import { defineStore } from 'pinia';
import api, { resetCsrf } from '../api';

export const useAuth = defineStore('auth', {
    state: () => ({ user: null, config: null, loaded: false }),
    getters: {
        isAdmin: (s) => s.user?.role === 'admin',
        isProfileComplete: (s) =>
            Boolean(
                s.user?.profile_complete ??
                    (s.user?.name && s.user?.birth_date && s.user?.gender && s.user?.phone),
            ),
    },
    actions: {
        async init() {
            const [cfg] = await Promise.all([api.get('/config'), this.fetchUser()]);
            this.config = cfg.data;
            this.loaded = true;
        },
        async fetchUser() {
            try {
                this.user = (await api.get('/me')).data;
            } catch {
                this.user = null;
            }
        },
        async logout() {
            await api.post('/logout');
            resetCsrf();
            this.user = null;
        },
    },
});
