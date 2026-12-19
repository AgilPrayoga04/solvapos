const fs = require('fs');
const path = require('path');

const rootDir = path.resolve(__dirname, '..');
const appDir = path.join(__dirname, 'app');

fs.rmSync(appDir, { recursive: true, force: true });
fs.mkdirSync(appDir, { recursive: true });

fs.copyFileSync(path.join(rootDir, 'demo.html'), path.join(appDir, 'index.html'));
fs.copyFileSync(path.join(rootDir, 'manifest.webmanifest'), path.join(appDir, 'manifest.webmanifest'));
fs.cpSync(path.join(rootDir, 'assets'), path.join(appDir, 'assets'), { recursive: true });

console.log('Synced web assets into desktop/app');
