const { version } = require('../package.json');
const { writeFileSync } = require('fs');

const fileContent = `export const APP_VERSION = '${version}';\n`;

writeFileSync('./src/environments/version.ts', fileContent);

console.log('✔ Archivo version.ts generado con versión:', version);
