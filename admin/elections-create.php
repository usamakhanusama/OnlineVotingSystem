<?php require __DIR__.'/../api/auth.php'; if(($_SESSION['role']??'VOTER')!=='ADMIN'){ header('Location:/dashboard.php'); exit; } ?>
<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create Election · Admin</title>
<style>body{font-family:system-ui;background:#f6fbf8;margin:0}
.wrap{max-width:720px;margin:30px auto;background:#fff;border:1px solid #e6ece8;border-radius:14px;padding:16px}
label{display:block;margin:8px 0 4px} input,select{width:100%;height:40px;padding:8px;border:1px solid #d7e2da;border-radius:10px}
.btn{margin-top:12px;background:#0e9f6e;color:#fff;border:0;border-radius:10px;padding:10px 14px;cursor:pointer}
.msg{margin-top:10px;padding:10px;border-radius:10px;display:none}
.ok{background:#e9fff3;border:1px solid #b9f2d6;color:#0e7a55}
.err{background:#ffe9ea;border:1px solid #ffb8bf;color:#8a0010}
</style></head><body>
<div class="wrap">
  <h2>Create Election</h2>
  <form id="frm">
    <label>Title</label><input name="title" required>
    <label>Starts at</label><input type="datetime-local" name="starts_at" required>
    <label>Ends at</label><input type="datetime-local" name="ends_at" required>
    <label>Status</label>
    <select name="status">
      <option value="DRAFT">DRAFT</option>
      <option value="RUNNING">RUNNING</option>
      <option value="CLOSED">CLOSED</option>
    </select>
    <button class="btn">Create</button>
    <div id="msg" class="msg"></div>
  </form>
</div>
<script>
const f=document.getElementById('frm'), m=document.getElementById('msg');
function show(type,t){m.className='msg '+(type==='ok'?'ok':'err');m.textContent=t;m.style.display='block'}
f.addEventListener('submit', async e=>{
  e.preventDefault();
  const res = await fetch('/api/admin/election_create.php', { method:'POST', body:new FormData(f) });
  const data = await res.json().catch(()=>null);
  if(!res.ok) show('err', data?.error||'Failed'); else show('ok','Created! ID='+data.id);
});
</script>
</body></html>
