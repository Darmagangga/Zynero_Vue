import mysql from 'mysql2/promise';

async function testConnection() {
  console.log('Testing connection to 127.0.0.1...');
  try {
    const connection = await mysql.createConnection({
      host: '127.0.0.1',
      user: 'root',
      password: '',
      database: 'synero',
      connectTimeout: 5000
    });
    console.log('✅ Connection successful!');
    
    console.log('Testing query on coa_accounts...');
    const [rows] = await connection.execute('SELECT count(*) as count FROM coa_accounts');
    console.log('✅ Query successful! Row count:', rows[0].count);
    
    await connection.end();
    process.exit(0);
  } catch (error) {
    console.error('❌ Connection failed:', error.message);
    process.exit(1);
  }
}

testConnection();
