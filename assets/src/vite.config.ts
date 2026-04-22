import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tsconfigPaths from 'vite-tsconfig-paths'
import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const __dirname = path.dirname(fileURLToPath(import.meta.url))

// Source lives at Assets/src; the Vite build targets Assets/build.
const TARGET_DIR = path.resolve(__dirname, '..', 'build')
const SOURCE_ASSETS = ['images'] as const

function copyRecursive(src: string, dst: string): void {
  const stat = fs.statSync(src)
  if (stat.isDirectory()) {
    fs.mkdirSync(dst, { recursive: true })
    for (const entry of fs.readdirSync(src)) {
      copyRecursive(path.join(src, entry), path.join(dst, entry))
    }
  } else {
    fs.copyFileSync(src, dst)
  }
}

function copyStaticAssets() {
  return {
    name: 'copy-static-assets',
    apply: 'build' as const,
    closeBundle() {
      for (const asset of SOURCE_ASSETS) {
        const src = path.resolve(__dirname, asset)
        if (!fs.existsSync(src)) {
          console.warn(`[copy] skipped, not found: ${src}`)
          continue
        }
        const dst = path.join(TARGET_DIR, asset)
        fs.rmSync(dst, { recursive: true, force: true })
        copyRecursive(src, dst)
        console.log(`[copy] ${asset}/ -> ${dst}`)
      }
      console.log(`[build] published to ${TARGET_DIR}`)
    },
  }
}

// https://vite.dev/config/
export default defineConfig({
  base: '/wp-content/plugins/visifib-door-configurator/assets/build/',
  plugins: [
    react(),
    tsconfigPaths(),
    copyStaticAssets(),
  ],
  build: {
    outDir: TARGET_DIR,
    emptyOutDir: true,
    manifest: true,
  },
  resolve: {
    alias: [{ find: '@', replacement: '/src' }],
  },
})
