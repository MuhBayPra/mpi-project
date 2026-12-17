<?php
/**
 * Dashboard Guru Pengampu — Monitoring Hasil Belajar MPI
 * Mata Pelajaran : Koding dan Kecerdasan Artifisial (X PPLG / Fase E)
 * SMKS Bhakti Insani Bogor — Guru Pengampu: Suseno Khaidir, S.Kom
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Dashboard Guru — MPI Berpikir Komputasional | X PPLG</title>
  <style>
    :root {
      --bg: #f1f5f9;
      --surface: #ffffff;
      --dark: #0f172a;
      --primary: #2563eb;
      --success: #059669;
      --warning: #d97706;
      --danger: #dc2626;
      --border: #cbd5e1;
      --muted: #475569;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Segoe UI', system-ui, sans-serif;
      background: var(--bg);
      color: #0f172a;
      font-size: 16px;
      line-height: 1.5;
    }
    .header {
      background: linear-gradient(135deg, #0f172a, #1e3a8a);
      color: #fff;
      padding: 20px 28px;
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 14px;
    }
    .wrap {
      max-width: 1360px;
      margin: 24px auto;
      padding: 0 20px 40px;
    }
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
      margin-bottom: 22px;
    }
    .stat-card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 18px;
    }
    .stat-val {
      font-size: 32px;
      font-weight: 900;
      color: var(--primary);
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 20px;
      margin-bottom: 20px;
    }
    .btn {
      padding: 10px 16px;
      border-radius: 10px;
      border: none;
      font-weight: 700;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 14px;
    }
    .btn-primary { background: var(--primary); color: #fff; }
    .btn-success { background: var(--success); color: #fff; }
    .btn-danger  { background: var(--danger); color: #fff; }
    .btn-outline { background: #fff; color: #0f172a; border: 1px solid var(--border); }
    .controls {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 16px;
      align-items: center;
    }
    input, select {
      padding: 10px 12px;
      border-radius: 10px;
      border: 1px solid var(--border);
      font-size: 15px;
    }
    .table-wrap {
      overflow-x: auto;
      border: 1px solid var(--border);
      border-radius: 12px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
    }
    th, td {
      padding: 11px 12px;
      border-bottom: 1px solid #e2e8f0;
      text-align: left;
      font-size: 14px;
    }
    th {
      background: #1e293b;
      color: #fff;
    }
    .pill {
      display: inline-block;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 700;
      background: #dbeafe;
      color: #1e3a8a;
    }
    .pill-ok { background: #d1fae5; color: #065f46; }
    .pill-warn { background: #fef3c7; color: #92400e; }
    .modal-bg {
      position: fixed;
      inset: 0;
      background: rgba(15,23,42,0.65);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
      z-index: 50;
    }
    .modal-bg.open { display: flex; }
    .modal-card {
      background: #fff;
      border-radius: 16px;
      max-width: 960px;
      width: 100%;
      max-height: 88vh;
      overflow-y: auto;
      padding: 24px;
    }
  </style>
</head>
<body>
  <header class="header">
    <div>
      <h1 style="margin:0; font-size:24px;">👩‍🏫 Dashboard Guru — MPI Berpikir Komputasional</h1>
      <div style="color:#cbd5e1; font-size:14px;">Koding &amp; Kecerdasan Artifisial • Kelas X PPLG • SMKS Bhakti Insani Bogor • Guru Pengampu: Suseno Khaidir, S.Kom</div>
    </div>
    <div style="display:flex; gap:10px; flex-wrap:wrap;">
      <a class="btn btn-outline" href="index.html">🎮 Buka Aplikasi MPI</a>
      <a class="btn btn-success" href="api.php?action=export_csv">📥 Ekspor Rekap CSV</a>
      <button class="btn btn-primary" onclick="loadDashboard()">🔄 Muat Ulang Data</button>
    </div>
  </header>

  <main class="wrap">
    <div id="db-alert" class="card" style="display:none; background:#fee2e2; border-color:#dc2626; color:#7f1d1d;"></div>

    <div class="stats-grid">
      <div class="stat-card">
        <div style="color:var(--muted); font-weight:700;">Total Sesi Siswa / Kelompok</div>
        <div class="stat-val" id="stat-total">0</div>
      </div>
      <div class="stat-card">
        <div style="color:var(--muted); font-weight:700;">Rata-rata Progres Misi</div>
        <div class="stat-val" id="stat-progress">0%</div>
      </div>
      <div class="stat-card">
        <div style="color:var(--muted); font-weight:700;">Rata-rata Skor Kuis Akhir</div>
        <div class="stat-val" id="stat-quiz">-</div>
      </div>
      <div class="stat-card">
        <div style="color:var(--muted); font-weight:700;">Proyek PjBL Tervalidasi</div>
        <div class="stat-val" id="stat-pjbl">0</div>
      </div>
    </div>

    <div class="card">
      <h2 style="margin-top:0;">Daftar Capaian Peserta Didik &amp; Kelompok</h2>
      <div class="controls">
        <input id="filter-search" type="text" placeholder="Cari nama siswa atau kelompok..." oninput="renderSessionsTable()" style="min-width:260px;" />
        <select id="filter-class" onchange="renderSessionsTable()">
          <option value="">Semua Kelas</option>
          <option value="X PPLG 1">X PPLG 1</option>
          <option value="X PPLG 2">X PPLG 2</option>
          <option value="X PPLG 3">X PPLG 3</option>
        </select>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Nama Siswa / Ketua</th>
              <th>Kelas</th>
              <th>Kelompok</th>
              <th>Progres</th>
              <th>XP</th>
              <th>Badges</th>
              <th>Skor Kuis</th>
              <th>PjBL</th>
              <th>Refleksi</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody id="sessions-tbody">
            <tr><td colspan="10">Memuat data dari MySQL...</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <h2 style="margin-top:0;">Analisis Ketuntasan Per Butir Soal Kuis Akhir (15 Soal)</h2>
      <div class="table-wrap">
        <table>
          <thead>
            <tr><th>No</th><th>Indikator</th><th>Topik</th><th>Jumlah Menjawab</th><th>Menjawab Benar</th><th>Tingkat Ketuntasan</th></tr>
          </thead>
          <tbody id="item-stats-tbody">
            <tr><td colspan="6">Belum ada data kuis.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <div class="modal-bg" id="detail-modal" onclick="if(event.target===this) this.classList.remove('open')">
    <div class="modal-card">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
        <h2 style="margin:0;" id="detail-title">Detail Peserta Didik</h2>
        <button class="btn btn-outline" onclick="document.getElementById('detail-modal').classList.remove('open')">✖ Tutup</button>
      </div>
      <div id="detail-body"></div>
    </div>
  </div>

<script>
let allSessions = [];

async function loadDashboard() {
  const alertBox = document.getElementById('db-alert');
  try {
    const res = await fetch('api.php?action=list_sessions', { cache: 'no-store' });
    const data = await res.json();
    if (!data.ok) throw new Error(data.error || 'Gagal memuat database');
    alertBox.style.display = 'none';
    allSessions = data.sessions || [];
    updateStats();
    renderSessionsTable();
    renderItemStats(data.item_stats || []);
  } catch (err) {
    alertBox.style.display = 'block';
    alertBox.innerHTML = `<strong>Koneksi MySQL belum aktif:</strong> ${err.message}. Pastikan layanan MySQL &amp; Apache pada XAMPP sudah berjalan.`;
    document.getElementById('sessions-tbody').innerHTML = '<tr><td colspan="10">Tidak dapat terhubung ke database.</td></tr>';
  }
}

function updateStats() {
  const total = allSessions.length;
  document.getElementById('stat-total').textContent = total;
  const avgProg = total ? Math.round(allSessions.reduce((a, b) => a + Number(b.progress_percent || 0), 0) / total) : 0;
  document.getElementById('stat-progress').textContent = avgProg + '%';

  const quizRows = allSessions.filter(s => s.latest_quiz_score !== null);
  const avgQuiz = quizRows.length
    ? (quizRows.reduce((a, b) => a + Number(b.latest_quiz_score), 0) / quizRows.length).toFixed(1)
    : '-';
  document.getElementById('stat-quiz').textContent = avgQuiz;
  document.getElementById('stat-pjbl').textContent = allSessions.filter(s => Number(s.pjbl_validated) === 1).length;
}

function renderSessionsTable() {
  const q = document.getElementById('filter-search').value.trim().toLowerCase();
  const cls = document.getElementById('filter-class').value;
  const filtered = allSessions.filter(s => {
    const matchCls = !cls || s.class_name === cls;
    const matchQ = !q || (s.student_name || '').toLowerCase().includes(q) || (s.group_name || '').toLowerCase().includes(q);
    return matchCls && matchQ;
  });

  const tbody = document.getElementById('sessions-tbody');
  if (!filtered.length) {
    tbody.innerHTML = '<tr><td colspan="10">Belum ada data peserta didik yang sesuai filter.</td></tr>';
    return;
  }

  tbody.innerHTML = filtered.map(s => `
    <tr>
      <td><strong>${esc(s.student_name)}</strong><br><small style="color:#64748b;">${esc(s.mode_type)}</small></td>
      <td>${esc(s.class_name)}</td>
      <td>${esc(s.group_name || '-')}</td>
      <td><span class="pill">${s.progress_percent}%</span></td>
      <td>${s.total_xp} XP</td>
      <td>${s.total_badges}/5</td>
      <td>${s.latest_quiz_score !== null ? `<strong>${s.latest_quiz_score}</strong><br><small>${esc(s.latest_predicate)}</small>` : '-'}</td>
      <td>${Number(s.pjbl_validated) === 1 ? '<span class="pill pill-ok">Valid</span>' : '<span class="pill pill-warn">Proses</span>'}</td>
      <td>${esc(s.reflection_mood || '-')}</td>
      <td style="white-space:nowrap;">
        <button class="btn btn-primary" style="padding:6px 10px; font-size:12px;" onclick="viewDetail(${s.session_id})">🔍 Detail</button>
        <button class="btn btn-danger" style="padding:6px 10px; font-size:12px;" onclick="deleteSession(${s.session_id})">🗑️</button>
      </td>
    </tr>
  `).join('');
}

function renderItemStats(items) {
  const tbody = document.getElementById('item-stats-tbody');
  if (!items.length) {
    tbody.innerHTML = '<tr><td colspan="6">Belum ada percobaan kuis yang tersimpan.</td></tr>';
    return;
  }
  tbody.innerHTML = items.map(it => {
    const tot = Number(it.total_answers || 0);
    const cor = Number(it.correct_answers || 0);
    const pct = tot ? Math.round((cor / tot) * 100) : 0;
    return `
      <tr>
        <td>${it.question_number}</td>
        <td><span class="pill">${esc(it.indicator_code)}</span></td>
        <td>${esc(it.topic_name)}</td>
        <td>${tot}</td>
        <td>${cor}</td>
        <td><span class="pill ${pct >= 75 ? 'pill-ok' : 'pill-warn'}">${pct}%</span></td>
      </tr>
    `;
  }).join('');
}

async function viewDetail(id) {
  const res = await fetch('api.php?action=get_session_detail&id=' + id);
  const json = await res.json();
  if (!json.ok) return alert(json.error || 'Gagal memuat detail');
  const d = json.data;
  const s = d.session;
  const p = d.pjbl || {};
  const g = d.gallery || {};
  const r = d.reflection || {};
  const qLatest = (d.quiz_attempts || [])[0] || null;

  document.getElementById('detail-title').textContent = `${s.student_name} (${s.class_name})`;
  document.getElementById('detail-body').innerHTML = `
    <div class="card">
      <h3>Identitas &amp; Lencana</h3>
      <p><strong>Kelompok:</strong> ${esc(s.group_name || '-')} | <strong>Progres:</strong> ${s.progress_percent}% | <strong>Total XP:</strong> ${s.total_xp}</p>
      <p><strong>Badges:</strong> ${(d.badges || []).map(b => `<span class="pill pill-ok">${esc(b.badge_name)}</span>`).join(' ') || 'Belum ada'}</p>
    </div>
    <div class="card">
      <h3>Proyek PjBL (Misi 6)</h3>
      <p><strong>Kasus:</strong> ${esc(p.case_title || '-')}<br>
      <strong>Rumusan Masalah:</strong> ${esc(p.problem_statement || '-')}<br>
      <strong>Dekomposisi:</strong> ${esc(p.decomposition || '-')}<br>
      <strong>Pola:</strong> ${esc(p.pattern_recognition || '-')}<br>
      <strong>Abstraksi Penting:</strong> ${esc(p.abstraction_important || '-')}<br>
      <strong>Teknik Utama:</strong> ${esc(p.main_technique || '-')} — ${esc(p.technique_reason || '-')}<br>
      <strong>Konsep Peta:</strong> ${(p.concepts || []).map(esc).join(', ') || '-'}</p>
    </div>
    <div class="card">
      <h3>Kuis Akhir &amp; Gallery Walk</h3>
      <p><strong>Skor Kuis Terbaru:</strong> ${qLatest ? `${qLatest.score} (${esc(qLatest.predicate)})` : 'Belum ada'}<br>
      <strong>Indikator Perlu Diperkuat:</strong> ${qLatest && qLatest.weak_indicators?.length ? qLatest.weak_indicators.map(esc).join('; ') : 'Tidak ada'}</p>
      <p><strong>Gallery Walk ke:</strong> ${esc(g.target_group || '-')}<br>
      <strong>Kelebihan 1:</strong> ${esc(g.strength_1 || '-')}<br>
      <strong>Kelebihan 2:</strong> ${esc(g.strength_2 || '-')}<br>
      <strong>Pertanyaan Konstruktif:</strong> ${esc(g.constructive_question || '-')}</p>
    </div>
    <div class="card">
      <h3>Refleksi &amp; KSE Kesadaran Sosial</h3>
      <p><strong>Pemahaman:</strong> ${esc(r.understanding_level || '-')}<br>
      <strong>Yang Dipahami:</strong> ${esc(r.learned_summary || '-')}<br>
      <strong>Kesulitan &amp; Strategi:</strong> ${esc(r.confusion_and_strategy || '-')}<br>
      <strong>Sikap Menghargai Perbedaan:</strong> ${esc(r.difference_attitude || '-')}<br>
      <strong>Apresiasi Teman:</strong> ${esc(r.appreciated_peer || '-')}<br>
      <strong>Refleksi 3-2-1:</strong> [3] ${esc(r.reflection_3 || '-')} | [2] ${esc(r.reflection_2 || '-')} | [1] ${esc(r.reflection_1 || '-')}</p>
    </div>
  `;
  document.getElementById('detail-modal').classList.add('open');
}

async function deleteSession(id) {
  if (!confirm('Hapus sesi peserta didik ini dari database?')) return;
  await fetch('api.php?action=delete_session', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id })
  });
  loadDashboard();
}

function esc(val) {
  return String(val ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

loadDashboard();
</script>
</body>
</html>
