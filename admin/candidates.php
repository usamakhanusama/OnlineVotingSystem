<?php
// D:\laragon\www\ovs\admin\candidates.php
require __DIR__ . '/../api/auth.php';

// only admin allowed
if (($_SESSION['role'] ?? 'VOTER') !== 'ADMIN') {
  // redirect back to front dashboard (relative)
  header('Location: ../dashboard.php');
  exit;
}

// position id from query (int)
$posId = (int)($_GET['p'] ?? 0);
if (!$posId) {
  // redirect to positions list (relative)
  header('Location: positions.php');
  exit;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Manage Candidates · Admin</title>
  <style>
    body{font-family:system-ui;background:#f6fbf8;margin:0}
    .wrap{max-width:900px;margin:22px auto;padding:16px}
    h1{color:#0e9f6e;margin:6px 0 16px}
    .card{background:#fff;border:1px solid #e6ece8;border-radius:14px;padding:14px;margin-bottom:12px}
    .row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
    input,textarea{padding:8px;border:1px solid #d7e2da;border-radius:10px}
    input{height:40px} textarea{min-height:70px;width:100%}
    .btn{background:#0e9f6e;color:#fff;border:0;border-radius:10px;padding:8px 12px;cursor:pointer}
    .btn.gray{background:#6b7280}
    .grid{display:grid;grid-template-columns: 1fr 1fr;gap:12px}
    .tbl{width:100%;border-collapse:collapse;margin-top:10px}
    .tbl th,.tbl td{padding:8px;border-bottom:1px solid #edf2ef;text-align:left;vertical-align:top}
    img{max-height:56px;border-radius:8px;border:1px solid #e5e7eb}
    .msg{display:none;margin-top:10px;border-radius:10px;padding:10px}
    .ok{background:#e9fff3;border:1px solid #b9f2d6;color:#0e7a55}
    .err{background:#ffe9ea;border:1px solid #ffb8bf;color:#8a0010}
    a{color:#0e9f6e}
    /* small responsive */
    @media (max-width:640px){
      .grid{grid-template-columns: 1fr}
      input, textarea { width:100%; }
    }
  </style>
</head>
<body>
<div class="wrap">
  <h1>Manage Candidates</h1>

  <div class="card" id="posMeta">Loading...</div>

  <div class="card">
    <h3>Add Candidate</h3>
    <div class="grid">
      <div><label>Name<br><input id="cdName" placeholder="Candidate name"></label></div>
      <div><label>Photo (jpg/png/webp, ≤2MB)<br><input id="cdPhoto" type="file" accept="image/*"></label></div>
    </div>
    <div style="margin-top:8px"><label>Manifesto<br><textarea id="cdMani" placeholder="Short manifesto"></textarea></label></div>
    <button class="btn" id="addCdBtn" style="margin-top:8px">Add Candidate</button>
    <div id="msg" class="msg"></div>
  </div>

  <div class="card">
    <h3>Candidates</h3>
    <table class="tbl"><thead><tr><th>#</th><th>Photo</th><th>Name</th><th>Manifesto</th><th>Actions</th></tr></thead>
    <tbody id="cdBody"></tbody></table>
  </div>

  <p><a href="positions.php" id="backLink">← Back to positions</a></p>
</div>

<script>
// use integer safely from PHP
const posId = <?= (int)$posId ?>;
const meta   = document.getElementById('posMeta');
const body   = document.getElementById('cdBody');
const msg    = document.getElementById('msg');
const addBtn = document.getElementById('addCdBtn');
const back   = document.getElementById('backLink');

function show(type,text){
  msg.className = 'msg ' + (type === 'ok' ? 'ok' : 'err');
  msg.textContent = text;
  msg.style.display = 'block';
  // auto-hide after 3s
  setTimeout(()=> { msg.style.display='none'; }, 3000);
}

async function loadList(){
  msg.style.display='none';
  // NOTE: API endpoints are relative to project: ../api/admin/...
  const res = await fetch('../api/admin/candidates_list.php?p='+encodeURIComponent(posId));
  const data = await res.json().catch(()=>null);
  if(!res.ok || !data){
    meta.textContent='Error loading';
    body.innerHTML = '<tr><td colspan="5">Error loading candidates</td></tr>';
    return;
  }
  meta.innerHTML = `<b>Election:</b> ${data.election?.title||''} [${data.election?.status||''}]<br>
                    <b>Position:</b> ${data.position?.name||''}`;
  // set back link to include election id if present
  back.href = 'positions.php?e=' + (data.election?.id || '');
  const list = data.candidates || [];
  if(list.length === 0){
    body.innerHTML = `<tr><td colspan="5">No candidates</td></tr>`;
    return;
  }
  body.innerHTML = list.map((c,i)=>{
    // photo_path from API should be relative to project root or admin/uploads; we prefix ../ if necessary
    let photoSrc = '-';
    if (c.photo_path) {
      // if API already returns path starting with 'admin/' or 'uploads/' adjust; otherwise use returned path
      const p = c.photo_path.startsWith('/') ? c.photo_path : ('../' + c.photo_path);
      photoSrc = `<img src="${p}" alt="">`;
    }
    return `
      <tr>
        <td>${i+1}</td>
        <td>${photoSrc}</td>
        <td><input class="nm" data-id="${c.id}" value="${escapeHtml(c.name || '')}" style="width:220px"></td>
        <td><textarea class="mf" data-id="${c.id}" style="width:100%;min-height:60px">${escapeHtml(c.manifesto||'')}</textarea></td>
        <td>
          <label style="font-size:12px">Change photo <input type="file" accept="image/*" class="ph" data-id="${c.id}"></label><br>
          <button class="btn gray" onclick="updateCd(${c.id})">Save</button>
          <button class="btn" style="background:#c2410c" onclick="delCd(${c.id})">Delete</button>
        </td>
      </tr>
    `;
  }).join('');
}

// small helper to avoid injecting HTML
function escapeHtml(str){
  return String(str)
    .replace(/&/g,'&amp;')
    .replace(/</g,'&lt;')
    .replace(/>/g,'&gt;')
    .replace(/"/g,'&quot;')
    .replace(/'/g,'&#39;');
}

addBtn.addEventListener('click', async ()=>{
  msg.style.display='none';
  const name = document.getElementById('cdName').value.trim();
  const mf   = document.getElementById('cdMani').value.trim();
  const ph   = document.getElementById('cdPhoto').files[0] || null;
  if(!name){ show('err','Name required'); return; }
  const fd = new FormData();
  fd.append('position_id', posId);
  fd.append('name', name);
  fd.append('manifesto', mf);
  if(ph) fd.append('photo', ph);

  const res = await fetch('../api/admin/candidate_create.php', { method:'POST', body: fd });
  const data = await res.json().catch(()=>null);
  if (!res.ok) { show('err', data?.error || 'Failed'); return; }
  show('ok','Candidate added');
  document.getElementById('cdName').value='';
  document.getElementById('cdMani').value='';
  document.getElementById('cdPhoto').value='';
  loadList();
});

window.updateCd = async (id)=>{
  msg.style.display='none';
  const nm = document.querySelector(`.nm[data-id="${id}"]`)?.value.trim() || '';
  const mf = document.querySelector(`.mf[data-id="${id}"]`)?.value.trim() || '';
  const ph = document.querySelector(`.ph[data-id="${id}"]`)?.files[0] || null;

  if(!nm){ show('err','Name required'); return; }
  const fd = new FormData();
  fd.append('id', id);
  fd.append('name', nm);
  fd.append('manifesto', mf);
  if(ph) fd.append('photo', ph);

  const res = await fetch('../api/admin/candidate_update.php', { method:'POST', body: fd });
  const data = await res.json().catch(()=>null);
  if(!res.ok){ show('err', data?.error || 'Failed'); return; }
  show('ok','Saved');
  loadList();
};

window.delCd = async (id)=>{
  msg.style.display='none';
  if(!confirm('Delete this candidate?')) return;
  const fd = new FormData(); fd.append('id', id);
  const res = await fetch('../api/admin/candidate_delete.php', { method:'POST', body: fd });
  const data = await res.json().catch(()=>null);
  if(!res.ok){ show('err', data?.error || 'Failed'); return; }
  show('ok','Deleted');
  loadList();
};

// initial load
loadList();
</script>
</body>
</html>
