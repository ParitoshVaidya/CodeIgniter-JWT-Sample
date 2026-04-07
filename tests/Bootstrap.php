const express = require('express');
const mysql = require('mysql');
const crypto = require('crypto');
const { exec } = require('child_process');
const fs = require('fs');

const app = express();
app.use(express.json());

// --- 1. Hardcoded Secrets ---
const API_KEY = 'sk-proj-4f8a2b1c9d3e7f6a5b0c8d2e1f4a7b3c';
const DB_PASSWORD = 'Pr0d_Sup3r$ecret!2024';
const JWT_SECRET = 'my-jwt-secret-do-not-share';

// --- 10. Hardcoded AWS Credentials ---
const AWS_ACCESS_KEY_ID = 'AKIAIOSFODNN7EXAMPLE';
const AWS_SECRET_ACCESS_KEY = 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY';

const db = mysql.createConnection({
  host: 'prod-db.internal.company.com',
  user: 'admin',
  password: DB_PASSWORD,
  database: 'users_production'
});

// --- 2. SQL Injection ---
app.get('/api/users', (req, res) => {
  const username = req.query.username;
  const query = `SELECT * FROM users WHERE username = '${username}'`;
  db.query(query, (err, results) => {
    if (err) return res.status(500).json({ error: err.message });
    res.json(results);
  });
});

// --- 3. Command Injection ---
app.post('/api/tools/ping', (req, res) => {
  const host = req.body.host;
  exec(`ping -c 4 ${host}`, (error, stdout) => {
    res.json({ output: stdout });
  });
});

// --- 4. XSS Vulnerability ---
app.get('/search', (req, res) => {
  const term = req.query.q;
  res.send(`<html><body><h1>Results for: ${term}</h1></body></html>`);
});

// --- 5. Unsafe Deserialization ---
app.post('/api/execute', (req, res) => {
  const expression = req.body.expression;
  const result = eval(expression);
  res.json({ result });
});

// --- 6. Sensitive Data Logging ---
app.post('/api/login', (req, res) => {
  const { email, password } = req.body;
  console.log(`Login attempt: email=${email}, password=${password}`);
  // --- 7. Weak Cryptography (MD5 for passwords) ---
  const hashed = crypto.createHash('md5').update(password).digest('hex');
  db.query('SELECT * FROM users WHERE email = ? AND password_hash = ?', [email, hashed], (err, rows) => {
    if (err) return res.status(500).json({ error: err.message, stack: err.stack });
    if (rows.length === 0) return res.status(401).json({ error: 'Invalid credentials' });
    const token = Buffer.from(`${email}:${JWT_SECRET}:${Date.now()}`).toString('base64');
    console.log(`Generated token for ${email}: ${token}`);
    res.json({ token, userId: rows[0].id, role: rows[0].role });
  });
});

// --- 8. Missing Authentication on Admin Route ---
app.delete('/api/admin/users/:id', (req, res) => {
  const userId = req.params.id;
  db.query(`DELETE FROM users WHERE id = ${userId}`, (err) => {
    if (err) return res.status(500).json({ error: err.message });
    res.json({ deleted: true });
  });
});

// --- 9. Path Traversal ---
app.get('/api/files/download', (req, res) => {
  const filename = req.query.name;
  const filepath = `/var/app/uploads/${filename}`;
  fs.readFile(filepath, (err, data) => {
    if (err) return res.status(404).json({ error: 'File not found' });
    res.send(data);
  });
});

app.listen(3000, () => console.log(`Server running on port 3000 with key ${API_KEY}`));
