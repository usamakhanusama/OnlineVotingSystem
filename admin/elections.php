<?php
// D:\laragon\www\ovs\admin\elections.php
require __DIR__.'/../api/auth.php';
if (($_SESSION['role']??'VOTER')!=='ADMIN'){ header('Location:/dashboard.php'); exit; }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Elections · Admin</title>
<style>
body{font-family:system-ui;background:#f6fbf8;margin:0}
.wrap{max-width:900px;margin:24px auto;padding:16px}
h1{color:#0e9f6e;margin:6px 0 16px}
.card{background:#fff;border:1px solid #e6ece8;border-radius:14px;padding:14px;margin-bottom:12px}
.row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
input{height:40px;padding:8px;border:1px solid #d7e2da;border-radius:10px}
.btn{background:#0e9f6e;color:#fff;border:0;border-radius:10px;padding:8px 12px;cursor:pointer}
.btn.warn{background:#c2410c} .btn.gray{background:#6b7280}
.tbl{width:100%;border-collapse:collapse;margin-top:10px}
.tbl th,.tbl td{padding:8px;border-bottom:1px solid #edf2ef;text-align:left}
.badge{padding:2px 8px;border-radius:999px;border:1px solid #b9f2d6;background:#e8fff5;color:#0e9f6e}
.msg{display:none;margin-top:10px;border-radius:10px;padding:10px}
.ok{background:#e9fff3;border:1px solid #b9f2d6;color:#0e7a55}
.err{background:#ffe9ea;border:1px solid #ffb8bf;color:#8a0010}
</style>
</head><body>
<div class="wrap">
  <h1>Manage Elections</h1>

  <div class="card">
    <h3>Create new election</h3>
    <div class="row">
      <input id="title" placeholder="Title (e.g., OVS 2025)">
      <input id="start" type="datetime-local">
      <input id="end"   type="datetime-local">
      <button class="btn" id="createBtn">Create</button>
    </div>
    <div id="msg" class="msg"></div>
  </div>

  <div class="card">
    <h3>All elections</h3>
    <table class="tbl" id="tbl">
      <thead><tr><th>#</th><th>Title</th><th>Window</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<script>
const $ = s=>document.querySelector(s);
const msg = $('#msg'), tbody = document.querySelector('#tbl tbody');

function show(type,text){ msg.className='msg '+(type==='ok'?'ok':'err'); msg.textContent=text; msg.style.display='block'; }

async function load(){
  const res = await fetch('/api/admin/elections_all_full.php');
  const data = await res.json();
  tbody.innerHTML = (data.length? data.map(e=>`
    <tr>
      <td>${e.id}</td>
      <td>${e.title}</td>
      <td>${e.starts_at||'-'} → ${e.ends_at||'-'}</td>
      <td><span class="badge">${e.status}</span></td>
      <td>
        <a class="btn gray" href="/admin/positions.php?e=${e.id}">Positions</a>
        <button class="btn" onclick="setStatus(${e.id},'DRAFT')">Draft</button>
        <button class="btn" onclick="setStatus(${e.id},'RUNNING')">Run</button>
        <button class="btn warn" onclick="setStatus(${e.id},'CLOSED')">Close</button>
      </td>
    </tr>
  `).join('') : '<tr><td colspan="5">No elections</td></tr>');
}
document.getElementById('createBtn').onclick = async ()=>{
  msg.style.display='none';
  const fd = new FormData();
  fd.append('title',$('#title').value.trim());
  fd.append('starts_at',$('#start').value);
  fd.append('ends_at',$('#end').value);
  const res = await fetch('/api/admin/election_create.php',{method:'POST',body:fd});
  const data = await res.json().catch(()=>null);
  if(!res.ok){ show('err', data?.error||'Failed'); return; }
  show('ok','Created'); $('#title').value=''; $('#start').value=''; $('#end').value=''; load();
};
window.setStatus = async (id,status)=>{
  msg.style.display='none';
  const fd = new FormData(); fd.append('id',id); fd.append('status',status);
  const res = await fetch('/api/admin/election_status.php',{method:'POST',body:fd});
  const data = await res.json().catch(()=>null);
  if(!res.ok){ show('err', data?.error||'Failed'); return; }
  show('ok','Updated to '+status); load();
};
load();
</script>
</body></html>
