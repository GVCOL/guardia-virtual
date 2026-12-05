import { readFileSync } from 'node:fs';

const rules = JSON.parse(
  readFileSync(new URL('../rules/cameras.json', import.meta.url), 'utf8'),
);

if (rules.meta?.placeholder !== false) {
  console.error(
    'rules/cameras.json still has meta.placeholder = true: placeholder prices must not be published',
  );
  process.exit(1);
}
console.log('Pricing rules are ready (meta.placeholder = false)');
