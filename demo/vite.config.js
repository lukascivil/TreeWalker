import { defineConfig } from 'vite';
import { fileURLToPath } from 'node:url';

// @php-wasm/web bundles binaries for every PHP version it supports, but the demo
// only offers the versions TreeWalker supports (>= 8.3) and never loads the intl
// extension. Drop the unused binaries so the Pages deploy stays smaller. The small
// JS loaders stay, so nothing referenced at build time goes missing.
const UNUSED_ASSET = /^assets\/(php_(5_2|7_4|8_0|8_1|8_2)-.*\.wasm|icu-.*\.dat|intl-.*\.so)$/;

const pruneUnusedPhpBinaries = {
  name: 'prune-unused-php-binaries',
  apply: 'build',
  generateBundle(_options, bundle) {
    for (const fileName of Object.keys(bundle)) {
      if (UNUSED_ASSET.test(fileName)) {
        delete bundle[fileName];
      }
    }
  },
};

export default defineConfig({
  plugins: [pruneUnusedPhpBinaries],
  // Relative asset paths so the build works under any Pages path or custom domain.
  base: './',
  // @php-wasm/web imports its .wasm/.dat assets with `import`; let Vite treat them as assets.
  assetsInclude: [/\.dat$/, /\.so$/, /\.la$/],
  optimizeDeps: {
    exclude: ['@php-wasm/web'],
  },
  build: {
    target: 'es2022',
  },
  server: {
    // Allow `?raw` imports of ../src/TreeWalker.php and ../example/json/*.json.
    fs: {
      allow: [fileURLToPath(new URL('..', import.meta.url))],
    },
  },
});
