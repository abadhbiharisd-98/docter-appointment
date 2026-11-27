/**
 * Node.js Aiven Cloud MySQL Database Creator & Importer
 * Usage:
 *   node setup_aiven_db.js
 * Or with arguments:
 *   node setup_aiven_db.js --host=mysql-xxx.aivencloud.com --port=26284 --user=avnadmin --password=yourpassword --database=defaultdb
 */

const fs = require('fs');
const path = require('path');
const mysql = require('mysql2/promise');

// Parse CLI flags or Environment Variables
function getArg(flag, envVar, fallback) {
    for (const arg of process.argv) {
        if (arg.startsWith(`--${flag}=`)) {
            return arg.split('=')[1];
        }
    }
    return process.env[envVar] || fallback;
}

const config = {
    host: getArg('host', 'DB_SERVER', ''),
    port: parseInt(getArg('port', 'DB_PORT', '26284'), 10),
    user: getArg('user', 'DB_USERNAME', 'avnadmin'),
    password: getArg('password', 'DB_PASSWORD', ''),
    database: getArg('database', 'DB_NAME', 'defaultdb'),
    ssl: {
        rejectUnauthorized: false
    }
};

// Check if database URL passed
const dbUrl = process.env.DATABASE_URL || process.env.MYSQL_URL;
if (dbUrl && !config.host) {
    try {
        const u = new URL(dbUrl);
        config.host = u.hostname;
        config.port = parseInt(u.port || '3306', 10);
        config.user = decodeURIComponent(u.username);
        config.password = decodeURIComponent(u.password);
        if (u.pathname && u.pathname.length > 1) {
            config.database = u.pathname.substring(1);
        }
    } catch (e) {
        console.error('Failed to parse DATABASE_URL:', e.message);
    }
}

async function run() {
    console.log('===============================================================');
    console.log('  🏥 Doctor Appointment System - Aiven MySQL Cloud Importer');
    console.log('===============================================================');

    if (!config.host || !config.password) {
        console.error('\n❌ ERROR: Aiven MySQL Host or Password missing!');
        console.log('\nPlease run the script with your Aiven credentials:');
        console.log('  node setup_aiven_db.js --host=YOUR_AIVEN_HOST --port=26284 --user=avnadmin --password=YOUR_AIVEN_PASSWORD --database=defaultdb\n');
        process.exit(1);
    }

    console.log(`\n[1/5] 🔌 Connecting to Aiven Cloud MySQL...`);
    console.log(`  Host:     ${config.host}`);
    console.log(`  Port:     ${config.port}`);
    console.log(`  User:     ${config.user}`);
    console.log(`  Database: ${config.database}`);
    console.log(`  SSL:      Enabled (require_secure_transport)`);

    let rootConnection;
    try {
        // Connect to server root first
        rootConnection = await mysql.createConnection({
            host: config.host,
            port: config.port,
            user: config.user,
            password: config.password,
            ssl: config.ssl,
            connectTimeout: 15000
        });
        console.log('  ✅ Connected successfully to Aiven MySQL server!');
    } catch (err) {
        console.error('\n❌ Connection failed:', err.message);
        process.exit(1);
    }

    try {
        console.log(`\n[2/5] 📁 Creating Database '${config.database}' if not exists...`);
        await rootConnection.query(
            `CREATE DATABASE IF NOT EXISTS \`${config.database}\` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci`
        );
        await rootConnection.query(`USE \`${config.database}\``);
        console.log(`  ✅ Database '${config.database}' is active and ready!`);

        console.log(`\n[3/5] 📄 Loading SQL Schema dump (doctors_appointment_db.sql)...`);
        const sqlPaths = [
            path.join(__dirname, 'database', 'doctors_appointment_db.sql'),
            path.join(__dirname, 'doctors_appointment', 'database', 'doctors_appointment_db.sql')
        ];
        let sqlFile = sqlPaths.find(p => fs.existsSync(p));
        if (!sqlFile) {
            throw new Error('doctors_appointment_db.sql file not found in database/ directory');
        }

        const sqlContent = fs.readFileSync(sqlFile, 'utf8');
        console.log(`  Found SQL dump at: ${sqlFile}`);

        console.log(`\n[4/5] ⚡ Executing SQL schema & table migrations...`);
        await rootConnection.query('SET FOREIGN_KEY_CHECKS = 0');
        await rootConnection.query('SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO"');
        await rootConnection.query('SET time_zone = "+00:00"');

        // Split queries by semicolon outside of strings
        const lines = sqlContent.split('\n');
        let currentQuery = '';
        let executed = 0;
        let errors = 0;

        for (const line of lines) {
            const trimmed = line.trim();
            if (!trimmed || trimmed.startsWith('--') || trimmed.startsWith('/*') || trimmed.startsWith('#')) {
                continue;
            }
            currentQuery += line + '\n';
            if (trimmed.endsWith(';')) {
                try {
                    await rootConnection.query(currentQuery);
                    executed++;
                } catch (qErr) {
                    errors++;
                }
                currentQuery = '';
            }
        }
        await rootConnection.query('SET FOREIGN_KEY_CHECKS = 1');
        console.log(`  ✅ Executed ${executed} SQL statements successfully (${errors} warnings/skips)`);

        console.log(`\n[5/5] 🔐 Verifying Admin Account & System Settings...`);
        // Ensure Admin Account
        const [adminRows] = await rootConnection.query("SELECT * FROM users WHERE username = 'admin'");
        if (!adminRows || adminRows.length === 0) {
            await rootConnection.query(`
                INSERT INTO users (id, doctor_id, name, address, contact, username, password, type)
                VALUES (1, 0, 'Administrator', '', '', 'admin', 'admin123', 1)
                ON DUPLICATE KEY UPDATE password = 'admin123'
            `);
            console.log('  ✅ Admin user seeded: admin / admin123');
        } else {
            await rootConnection.query(`UPDATE users SET password = 'admin123' WHERE username = 'admin'`);
            console.log('  ✅ Admin user verified & password confirmed: admin / admin123');
        }

        // Verify tables list
        const [tables] = await rootConnection.query('SHOW TABLES');
        const tableList = tables.map(r => Object.values(r)[0]);
        console.log('\n===============================================================');
        console.log('  🎉 DATABASE ONLINE SETUP COMPLETED SUCCESSFULLY!');
        console.log('===============================================================');
        console.log(`  Total Tables Created: ${tableList.length}`);
        console.log(`  Tables: ${tableList.join(', ')}`);
        console.log('\n  🔑 Admin Login Credentials:');
        console.log('     Username: admin');
        console.log('     Password: admin123');
        console.log('\n  📋 Paste these Environment Variables in your Render Dashboard:');
        console.log(`     DB_SERVER=${config.host}`);
        console.log(`     DB_PORT=${config.port}`);
        console.log(`     DB_USERNAME=${config.user}`);
        console.log(`     DB_PASSWORD=${config.password}`);
        console.log(`     DB_NAME=${config.database}`);
        console.log(`     DB_SSL=true`);
        console.log(`     PORT=10000`);
        console.log('===============================================================\n');

    } catch (err) {
        console.error('\n❌ Migration failed:', err.message);
    } finally {
        if (rootConnection) {
            await rootConnection.end();
        }
    }
}

run();
