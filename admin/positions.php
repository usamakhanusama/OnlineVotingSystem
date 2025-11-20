<?php
// D:\laragon\www\ovs\admin\positions.php
require __DIR__ . '/../api/auth.php';
if (($_SESSION['role'] ?? 'VOTER') !== 'ADMIN') { header('Location:/dashboard.php'); exit; }
$electionId = isset($_GET['e']) ? (int)$_GET['e'] : 0;
?>
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Positions · Admin</title>
<style>
body{font-family:system-ui;background:#f6fbf8;margin:0}
.wrap{max-width:900px;margin:22px auto;padding:16px}
h1{color:#0e9f6e;margin:6px 0 16px}
.card{background:#fff;border:1px solid #e6ece8;border-radius:14px;padding:14px;margin-bottom:12px}
.row{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
input,select{height:40px;padding:8px;border:1px solid #d7e2da;border-radius:10px}
.btn{background:#0e9f6e;color:#fff;border:0;border-radius:10px;padding:8px 12px;cursor:pointer}
.btn.gray{background:#6b7280}
.badge{padding:2px 8px;border-radius:999px;background:#e8fff5;color:#0e9f6e;border:1px solid #b9f2d6;margin-left:6px}
.tbl{width:100%;border-collapse:collapse;margin-top:10px}
.tbl th,.tbl td{padding:8px;border-bottom:1px solid #edf2ef;text-align:left}
a{color:#0e9f6e}
.msg{display:none;margin-top:10px;border-radius:10px;padding:10px}
.ok{background:#e9fff3;border:1px solid #b9f2d6;color:#0e7a55}
.err{background:#ffe9ea;border:1px solid #ffb8bf;color:#8a0010}
</style>
</head><body>
<div class="wrap">
  <h1>Manage Positions</h1>

  <div class="card">
    <div class="row">
      <label>Election:</label>
      <select id="electionSel"></select>
      <button class="btn" id="goBtn">Load</button>
      <span id="eMeta" class="badge" style="display:none"></span>
    </div>
  </div>

  <div class="card">
    <h3>Add Position</h3>
    <div class="row">
      <input id="posName" placeholder="Position name (e.g., President)" style="flex:1">
      <button class="btn" id="addPosBtn">Add</button>
    </div>
    <div id="msg" class="msg"></div>
  </div>

  <div class="card">
    <h3>Positions</h3>
    <table class="tbl" id="posTable">
      <thead><tr><th>#</th><th>Name</th><th>Actions</th></tr></thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<script>
const electionSel = document.getElementById('electionSel');
const goBtn       = document.getElementById('goBtn');
const eMeta       = document.getElementById('eMeta');
const posName     = document.getElementById('posName');
const addPosBtn   = document.getElementById('addPosBtn');
const posTBody    = document.querySelector('#posTable tbody');
const msg         = document.getElementById('msg');

function show(type,text){ msg.className='msg '+(type==='ok'?'ok':'err'); msg.textContent=text; msg.style.display='block'; }

let currentE = <?= $electionId ?> || 0;

async function loadElections(){
  const res = await fetch('/api/admin/elections_all.php');
  const data = await res.json();
  electionSel.innerHTML = data.map(e=>`<option value="${e.id}" ${e.id==currentE?'selected':''}>#${e.id} · ${e.title} [${e.status}]</option>`).join('');
  if(!currentE && data.length) currentE = data[0].id;
  if(currentE) { await loadPositions(); }
}
async function loadPositions(){
  eMeta.style.display='none';
  const res = await fetch('/api/admin/positions_list.php?e='+currentE);
  const data = await res.json();
  if(!res.ok){ posTBody.innerHTML = '<tr><td colspan="3">Error loading</td></tr>'; return; }
  if(!data.positions?.length){
    posTBody.innerHTML = '<tr><td colspan="3">No positions</td></tr>';
  }else{
    posTBody.innerHTML = data.positions.map((p,i)=>`
      <tr>
        <td>${i+1}</td>
        <td>
          <input data-id="${p.id}" class="editName" value="${p.name}" style="width:260px">
        </td>
        <td>
          <a href="/admin/candidates.php?p=${p.id}" class="btn">Manage candidates</a>
          <button class="btn gray" onclick="updatePos(${p.id})">Save</button>
          <button class="btn" style="background:#c2410c" onclick="delPos(${p.id})">Delete</button>
        </td>
      </tr>
    `).join('');
  }
  if(data.election){ eMeta.textContent = data.election.title + ' ['+data.election.status+']'; eMeta.style.display='inline-block'; }
}

goBtn.onclick = ()=>{
  currentE = parseInt(electionSel.value||0);
  if(currentE) { const url = new URL(location.href); url.searchParams.set('e', currentE); history.replaceState({},'',url); loadPositions(); }
};

addPosBtn.onclick = async ()=>{
  msg.style.display='none';
  if(!currentE){ show('err','Choose an election first'); return; }
  const name = posName.value.trim(); if(!name){ show('err','Enter position name'); return; }
  const fd = new FormData(); fd.append('election_id', currentE); fd.append('name', name);
  const res = await fetch('/api/admin/position_create.php',{method:'POST',body:fd});
  const data = await res.json().catch(()=>null);
  if(!res.ok){ show('err', data?.error||'Failed'); return; }
  show('ok','Position added'); posName.value=''; loadPositions();
};

window.updatePos = async (id)=>{
  msg.style.display='none';
  const inp = document.querySelector(`input.editName[data-id="${id}"]`);
  if(!inp) return; const name = inp.value.trim(); if(!name){ show('err','Name required'); return; }
  const fd = new FormData(); fd.append('id',id); fd.append('name',name);
  const res = await fetch('/api/admin/position_update.php',{method:'POST',body:fd});
  const data = await res.json().catch(()=>null);
  if(!res.ok){ show('err', data?.error||'Failed'); return; }
  show('ok','Saved');
};

window.delPos = async (id)=>{
  msg.style.display='none';
  if(!confirm('Delete this position? Candidates & votes under it will also be removed.')) return;
  const fd = new FormData(); fd.append('id',id);
  const res = await fetch('/api/admin/position_delete.php',{method:'POST',body:fd});
  const data = await res.json().catch(()=>null);
  if(!res.ok){ show('err', data?.error||'Failed'); return; }
  show('ok','Deleted'); loadPositions();
};

loadElections();
</script>
</body></html>
