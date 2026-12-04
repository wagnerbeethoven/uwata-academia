import { closeSync, openSync } from 'node:fs';
import { artisan, databasePath } from './support.js';

closeSync(openSync(databasePath, 'w'));
process.stdout.write(artisan('migrate:fresh', '--force'));
