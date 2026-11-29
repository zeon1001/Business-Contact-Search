const fs = require('fs'), path = require('path'), assert = require('assert/strict'), vm = require('vm');
const compose = fs.readFileSync('compose.yaml', 'utf8');
const readme = fs.readFileSync('README.md', 'utf8');
assert(readme.includes('```yaml\n' + compose + '```'), 'README Compose example must match compose.yaml.');
const dockerfile = fs.readFileSync('Dockerfile', 'utf8');
for (const line of dockerfile.split('\n').filter(line => line.startsWith('COPY '))) {
    const sources = line.split(/\s+/).slice(1, -1);
    for (const source of sources) {
        assert(source !== '.' && source !== 'config/' && !source.includes('config.php'), 'Never broadly copy local configuration.');
        assert(fs.existsSync(source), 'Docker COPY source must exist: ' + source);
    }
}
const ignore = fs.readFileSync('.dockerignore', 'utf8');
assert(ignore.includes('config/config.php*'));
assert(compose.includes('--innodb-buffer-pool-size=${MYSQL_INNODB_BUFFER_POOL_SIZE:-8G}'));
assert(!compose.includes('ALLOW_REMOTE_CONNECTIONS'));
const appFiles = fs.readdirSync('app/api', { recursive: true }).filter(file => file.endsWith('.php'));
for (const file of appFiles) {
    const source = fs.readFileSync(path.join('app/api', file), 'utf8');
    assert(!/require\s+__DIR__\s*\.\s*['"]\/\.\.\/\.\.\/\.\.\/config\/config\.php['"]/.test(source), 'API must use configuration bootstrap: ' + file);
}
for (const template of ['app/views/settings/index.php', 'app/views/system-info/index.php']) {
    const source = fs.readFileSync(template, 'utf8');
    for (const script of source.matchAll(/<script>([\s\S]*?)<\/script>/g)) {
        new vm.Script(script[1].replace(/<\?php[\s\S]*?\?>/g, '/app/'), {filename: template});
    }
}
console.log('PASS: Docker COPY inputs, credential exclusion, API bootstrap coverage, MySQL defaults, README example consistency, and Settings script syntax.');
