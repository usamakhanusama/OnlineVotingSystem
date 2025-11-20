<?php
// vote.php
require __DIR__.'/api/auth.php'; // লগইন লাগবে
?>
<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vote · OVS</title>
<style>
:root{--bg:#f6fbf8;--accent:#0e9f6e;--muted:#5f6b62}
body{margin:0;background:var(--bg);font-family:system-ui}
.wrap{max-width:960px;margin:24px auto;padding:16px}
h1{color:var(--accent);margin:0 0 12px}
.card{background:#fff;border:1px solid #e6ece8;border-radius:14px;padding:14px;margin-bottom:12px}
.pos{border:1px solid #e8eee9;border-radius:12px;padding:12px;margin:10px 0}
.pos h3{margin:4px 0 10px}
.cand{display:flex;align-items:center;gap:10px;padding:8px;border:1px solid #edf2ef;border-radius:10px;margin:6px 0}
.cand img{height:44px;width:44px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb}
.btn{background:var(--accent);color:#fff;border:0;border-radius:10px;padding:8px 12px;cursor:pointer}
.badge{padding:2px 8px;border-radius:999px;border:1px solid #b9f2d6;background:#e8fff5;color:#0e9f6e;margin-left:8px}
.msg{display:none;margin:10px 0;padding:10px;border-radius:10px}
.ok{background:#e9fff3;border:1px solid #b9f2d6;color:#0e7a55}
.err{background:#ffe9ea;border:1px solid #ffb8bf;color:#8a0010}
</style>
</head>
<body>
<div class="wrap">
  <h1 id="title">Loading...</h1>
  <div id="globalMsg" class="msg"></div>
  <div id="list"></div>
</div>

<script>
const q  = new URLSearchParams(location.search);
const eid = q.get('e');

const title = document.getElementById('title');
const list  = document.getElementById('list');
const gmsg  = document.getElementById('globalMsg');

function showGlobal(type,text){ gmsg.className='msg '+(type==='ok'?'ok':'err'); gmsg.textContent=text; gmsg.style.display='block'; }

async function load(){
  try{
    const res = await fetch('/api/public/ballot_data.php?e='+encodeURIComponent(eid));
    const data = await res.json();
    if(!res.ok){ showGlobal('err', data?.error||'Load failed'); title.textContent='Vote'; return; }
    title.textContent = 'Vote · '+ data.election.title;

    if(!data.positions?.length){ list.innerHTML = '<div class="card">No positions found.</div>'; return; }

    list.innerHTML = data.positions.map(p=>{
      const voted = p.voted_candidate_id;
      const rows = p.candidates.map(c=>`
        <label class="cand">
          <input type="radio" name="pos_${p.id}" value="${c.id}" ${voted===c.id?'checked':''} ${voted?'disabled':''}>
          ${c.photo_path?`<img src="/${c.photo_path}" alt="">`:''}
          <div>
            <div><b>${c.name}</b></div>
            ${c.manifesto?`<div style="font-size:13px;color:#374151">${c.manifesto}</div>`:''}
          </div>
        </label>
      `).join('');

      return `
        <div class="card pos" data-pos="${p.id}">
          <h3>${p.name} ${voted?`<span class="badge">You voted</span>`:''}</h3>
          ${rows}
          <div style="margin-top:8px">
            <button class="btn" onclick="cast(${p.id})" ${voted?'disabled':''}>Vote for this position</button>
          </div>
          <div class="msg" id="msg_${p.id}"></div>
        </div>`;
    }).join('');
  }catch(e){
    showGlobal('err','Network error: '+e.message);
  }
}

window.cast = async function(posId){
  const box = document.querySelector(`.pos[data-pos="${posId}"]`);
  const msg = document.getElementById('msg_'+posId);
  const show = (t,x)=>{ msg.className='msg '+(t==='ok'?'ok':'err'); msg.textContent=x; msg.style.display='block'; };

  const sel = box.querySelector(`input[name="pos_${posId}"]:checked`);
  if(!sel){ show('err','একজন প্রার্থী সিলেক্ট করুন'); return; }

  const fd = new FormData();
  fd.append('election_id', eid);
  fd.append('position_id', posId);
  fd.append('candidate_id', sel.value);

  try{
    const res = await fetch('/api/vote_cast.php',{method:'POST', body: fd});
    const data = await res.json().catch(()=>null);
    if(!res.ok){ show('err', data?.error||'Failed'); return; }
    show('ok','ভোট সফল হয়েছে');
    // disable radios & button
    box.querySelectorAll('input[type="radio"]').forEach(i=>i.disabled=true);
    box.querySelector('button').disabled = true;
    // mark badge
    const h3 = box.querySelector('h3');
    if(h3 && !h3.querySelector('.badge')){
      const b = document.createElement('span'); b.className='badge'; b.textContent='You voted';
      h3.appendChild(b);
    }
  }catch(e){
    show('err','Network error: '+e.message);
  }
  const res = await fetch('/api/public/ballot_data.php?e='+encodeURIComponent(eid));

};

load();
</script>
</body>
</html>
