/**
 * Build Checker Script
 * Validates the production build before deployment
 */

import fs from 'fs'
import path from 'path'

console.log('🔍 Checking production build...\n')

const checks = []

// Check 1: .output directory exists
const outputExists = fs.existsSync('.output')
checks.push({
  name: 'Output directory exists',
  passed: outputExists,
  message: outputExists ? '✅ .output/ directory found' : '❌ .output/ directory not found. Run npm run build first.'
})

// Check 2: Server entry point exists
const serverExists = fs.existsSync('.output/server/index.mjs')
checks.push({
  name: 'Server entry point exists',
  passed: serverExists,
  message: serverExists ? '✅ Server entry point found' : '❌ Server entry point missing'
})

// Check 3: .env file exists (warning only)
const envExists = fs.existsSync('.env')
checks.push({
  name: 'Environment file exists',
  passed: envExists,
  message: envExists ? '✅ .env file found' : '⚠️  .env file not found. Make sure to create it on server.',
  isWarning: !envExists
})

// Check 4: Database tables SQL files exist
const coaTablesExists = fs.existsSync('database/coa_tables.sql')
const cashTablesExists = fs.existsSync('database/cash_tables.sql')
const journalTablesExists = fs.existsSync('database/journal_tables.sql')
const allTablesExist = coaTablesExists && cashTablesExists && journalTablesExists

checks.push({
  name: 'Database schema files exist',
  passed: allTablesExist,
  message: allTablesExist ? '✅ All database schema files found' : '⚠️  Some database schema files missing',
  isWarning: !allTablesExist
})

// Print results
console.log('Build Check Results:')
console.log('='.repeat(50))

let hasErrors = false
let hasWarnings = false

checks.forEach(check => {
  console.log(check.message)
  if (!check.passed && !check.isWarning) {
    hasErrors = true
  }
  if (check.isWarning) {
    hasWarnings = true
  }
})

console.log('='.repeat(50))

if (hasErrors) {
  console.log('\n❌ Build check FAILED. Please fix errors before deploying.\n')
  process.exit(1)
} else if (hasWarnings) {
  console.log('\n⚠️  Build check passed with warnings. Review before deploying.\n')
  process.exit(0)
} else {
  console.log('\n✅ Build check PASSED. Ready to deploy!\n')
  console.log('Next steps:')
  console.log('1. Upload .output/ folder to server')
  console.log('2. Upload package.json and package-lock.json')
  console.log('3. Run: npm install --production')
  console.log('4. Setup .env file on server')
  console.log('5. Import database schema')
  console.log('6. Start with: pm2 start npm --name "zynero-finance" -- run start\n')
  process.exit(0)
}
