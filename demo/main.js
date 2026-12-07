import { PHP } from '@php-wasm/universal';
import { loadWebRuntime } from '@php-wasm/web';
// The library is read straight from the repository, so the demo always runs the current source.
import treeWalkerSource from '../src/TreeWalker.php?raw';
import runnerSource from './runner.php?raw';

const SIGNATURES = {
  getdiff: '$treeWalker->getdiff($struct1, $struct2, $slashtoobject)',
  structMerge: '$treeWalker->structMerge($struct1, $struct2, $slashtoobject)',
  walker: '$treeWalker->walker($struct1, function (&$struct, $key, &$value) { … })',
  createDynamicallyObjects: '$treeWalker->createDynamicallyObjects($struct1, $keypath)',
  getDynamicallyValue: '$treeWalker->getDynamicallyValue($struct1, $keypath)',
  setDynamicallyValue: '$treeWalker->setDynamicallyValue($struct1, $keypath, $value)',
};

// Same structures as example/index.php.
const STRUCT3 = { casa: 1, b: '5', cafeina: { ss1: '1', ss2: '2' }, oi: 5, 1: '255' };
const STRUCT4 = { casa: 2, cafeina: { ss: { ff: 21, ff1: 22 } }, oi2: 5, 1: '', ss: 'dddddf' };

const EXAMPLES = {
  getdiff: { struct1: STRUCT4, struct2: STRUCT3 },
  structMerge: { struct1: STRUCT4, struct2: STRUCT3 },
  walker: {
    struct1: STRUCT4,
    callback: [
      'if ($key == "ff") {',
      '    unset($struct[$key]);',
      '}',
      'if ($key == "ff1") {',
      '    $value = array("son" => "tiago");',
      '}',
    ].join('\n'),
  },
  createDynamicallyObjects: { struct1: STRUCT3, path: ['cafeina', 'novo'] },
  getDynamicallyValue: { struct1: STRUCT4, path: ['cafeina', 'ss'] },
  setDynamicallyValue: { struct1: STRUCT4, path: ['cafeina', 'ss'], value: 'newvalue' },
};

const $ = (id) => document.getElementById(id);
const el = {
  method: $('method'),
  returntype: $('returntype'),
  phpVersion: $('php-version'),
  slash: $('slashtoobject'),
  debug: $('debug'),
  run: $('run'),
  reset: $('reset'),
  signature: $('signature'),
  struct1: $('struct1'),
  struct1Label: $('struct1-label'),
  struct2: $('struct2'),
  callback: $('callback'),
  path: $('path'),
  value: $('value'),
  output: $('output'),
  meta: $('meta'),
};

const pretty = (value) => JSON.stringify(value, null, 2);

function loadExample(method) {
  const ex = EXAMPLES[method];
  el.struct1.value = pretty(ex.struct1);
  el.struct2.value = ex.struct2 ? pretty(ex.struct2) : '';
  el.callback.value = ex.callback ?? '';
  el.path.value = ex.path ? JSON.stringify(ex.path) : '';
  el.value.value = ex.value ?? '';
}

function updateVisibility() {
  const method = el.method.value;
  for (const node of document.querySelectorAll('[data-for]')) {
    node.hidden = !node.dataset.for.split(' ').includes(method);
  }
  el.struct1Label.textContent = ['getdiff', 'structMerge'].includes(method) ? 'struct1' : 'struct';
  el.signature.textContent = SIGNATURES[method];
}

// One PHP instance per version, created on first use.
const runtimes = new Map();

function getPhp(version) {
  if (!runtimes.has(version)) {
    const promise = (async () => {
      const php = new PHP(await loadWebRuntime(version));
      php.mkdir('/app');
      php.writeFile('/app/TreeWalker.php', treeWalkerSource);
      php.writeFile('/app/runner.php', runnerSource);
      return php;
    })();
    // Let a failed download be retried on the next run.
    promise.catch(() => runtimes.delete(version));
    runtimes.set(version, promise);
  }
  return runtimes.get(version);
}

function parseJsonField(text, name) {
  try {
    return JSON.parse(text);
  } catch (e) {
    throw new Error(`${name} is not valid JSON: ${e.message}`);
  }
}

function collectInput() {
  const method = el.method.value;
  const input = {
    method,
    returntype: el.returntype.value,
    debug: el.debug.checked,
    slashtoobject: el.slash.checked,
    // Validate here for a clearer error, but send the raw text: TreeWalker decodes JSON strings itself.
    struct1: el.struct1.value,
    struct2: el.struct2.value,
    path: [],
    value: null,
  };
  parseJsonField(input.struct1, ['getdiff', 'structMerge'].includes(method) ? 'struct1' : 'struct');
  if (['getdiff', 'structMerge'].includes(method)) {
    parseJsonField(input.struct2, 'struct2');
  }
  if (['createDynamicallyObjects', 'getDynamicallyValue', 'setDynamicallyValue'].includes(method)) {
    const path = parseJsonField(el.path.value, 'keypath');
    if (!Array.isArray(path) || path.length === 0) {
      throw new Error('keypath must be a non-empty JSON array, e.g. ["cafeina", "ss"]');
    }
    input.path = path.map(String);
  }
  if (method === 'setDynamicallyValue') {
    // Accept JSON (numbers, objects, true…) and fall back to a plain string.
    try {
      input.value = JSON.parse(el.value.value);
    } catch {
      input.value = el.value.value;
    }
  }
  return input;
}

function formatOutput(result, returntype) {
  if (returntype === 'jsonstring') {
    try {
      return pretty(JSON.parse(result.output));
    } catch {
      // Not JSON (e.g. an error string from TreeWalker): show as-is.
    }
  }
  return result.output;
}

function setOutput(text, { error = false, meta = '' } = {}) {
  el.output.textContent = text;
  el.output.classList.toggle('error', error);
  el.meta.textContent = meta;
}

// Runs are serialized: a request made while one is in flight re-runs once it finishes,
// so the output always reflects the latest inputs (e.g. switching PHP version mid-run).
let running = false;
let rerun = false;

async function run() {
  if (running) {
    rerun = true;
    return;
  }
  running = true;
  try {
    await runOnce();
  } finally {
    running = false;
    if (rerun) {
      rerun = false;
      run();
    }
  }
}

async function runOnce() {
  let input;
  try {
    input = collectInput();
  } catch (e) {
    setOutput(e.message, { error: true });
    return;
  }

  const version = el.phpVersion.value;
  el.run.disabled = true;
  el.run.textContent = runtimes.has(version) ? 'Running…' : `Loading PHP ${version}…`;

  try {
    const php = await getPhp(version);
    php.writeFile('/app/input.json', JSON.stringify(input));
    php.writeFile(
      '/app/callback.php',
      `<?php\nreturn function (&$struct, $key, &$value) {\n${el.callback.value}\n};\n`,
    );

    const started = performance.now();
    const response = await php.run({ scriptPath: '/app/runner.php' });
    const elapsed = Math.round(performance.now() - started);

    let result;
    try {
      result = JSON.parse(response.text);
    } catch {
      // Fatal errors (e.g. a syntax error in the callback) bypass runner.php's JSON envelope.
      setOutput(response.text || response.errors || 'PHP produced no output.', { error: true });
      return;
    }

    if (!result.ok) {
      setOutput(result.error, { error: true, meta: `PHP ${result.php}` });
      return;
    }
    setOutput(formatOutput(result, input.returntype), {
      meta: `PHP ${result.php} · returns ${result.phpType} · ${elapsed} ms`,
    });
  } catch (e) {
    setOutput(`Failed to run PHP: ${e.message ?? e}`, { error: true });
  } finally {
    el.run.disabled = rerun;
    el.run.textContent = rerun ? 'Running…' : 'Run ▶';
  }
}

el.method.addEventListener('change', () => {
  loadExample(el.method.value);
  updateVisibility();
  run();
});
for (const control of [el.returntype, el.phpVersion, el.slash, el.debug]) {
  control.addEventListener('change', run);
}
el.reset.addEventListener('click', () => {
  loadExample(el.method.value);
  run();
});
el.run.addEventListener('click', run);
document.addEventListener('keydown', (e) => {
  if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
    run();
  }
});

loadExample(el.method.value);
updateVisibility();
run();
