import { defineStore } from 'pinia';

const getSystemTheme = () =>
    window.matchMedia('(prefers-color-scheme: dark)').matches
        ? 'dark'
        : 'light';

export const useThemeStore = defineStore('theme', {
    state: () => ({
        mode: localStorage.getItem('theme_mode') || 'system',
    }),

    getters: {
        resolvedTheme(state) {
            return state.mode === 'system' ? getSystemTheme() : state.mode;
        },
    },

    actions: {
        applyTheme() {
            document.documentElement.classList.toggle(
                'dark',
                this.resolvedTheme === 'dark'
            );
        },

        setMode(mode) {
            this.mode = mode;
            localStorage.setItem('theme_mode', mode);
            this.applyTheme(); // 🔑 REQUIRED
        },

        init() {
            this.applyTheme();

            window
                .matchMedia('(prefers-color-scheme: dark)')
                .addEventListener('change', () => {
                    if (this.mode === 'system') {
                        this.applyTheme();
                    }
                });
        },
    },
});
