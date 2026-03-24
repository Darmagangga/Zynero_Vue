import mysql from 'mysql2/promise';

// Create a connection pool to reuse connections
const pool = mysql.createPool({
  // Force IPv4 loopback to avoid Windows IPv6 resolution delay
  host: (process.env.DB_HOST === 'localhost' ? '127.0.0.1' : process.env.DB_HOST) || '127.0.0.1',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASSWORD || '',
  database: process.env.DB_NAME || 'synero',
  waitForConnections: true,
  connectionLimit: 10,
  queueLimit: 0,
  connectTimeout: 10000 // 10 seconds timeout
});

export const useDb = () => pool;
