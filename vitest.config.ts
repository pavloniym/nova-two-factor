import { fileURLToPath } from 'node:url'
import vue from '@vitejs/plugin-vue'
import { defineConfig } from 'vitest/config'

export default defineConfig({
    plugins: [vue()],
    resolve: { alias: { '~': fileURLToPath(new URL('./resources/js', import.meta.url)) } },
    test: {
        environment: 'happy-dom',
        include: ['tests/**/*.spec.ts'],
        setupFiles: ['tests/setup.ts'],
        restoreMocks: true,
        unstubGlobals: true,
        coverage: {
            provider: 'v8',
            reporter: ['text', 'html', 'lcov', 'json-summary'],
            reportsDirectory: './coverage/frontend',
            include: ['resources/js/**/*.{ts,vue}'],
            exclude: ['**/*.types.ts', '**/*.d.ts'],
            thresholds: { lines: 100, statements: 100, functions: 100, branches: 100 },
        },
    },
})
