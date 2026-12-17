<?php
require __DIR__.'/config.php';if(!loggedIn()){header('Location: login.php');exit;}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Uji Tambahan | GUDANGKU</title><link rel="stylesheet" href="style.css"></head><body>
<header><strong>GUDANGKU</strong><nav><a href="index.php">Dashboard</a><a href="uji.php">13 test case awal</a><a href="logout.php">Keluar</a></nav></header>
<main><h1>Uji tambahan GUDANGKU</h1><p>Pengujian risiko integritas stok dan validasi panjang kode bahan. Hasil diambil langsung dari API.</p>
<section class="panel"><p><strong>Pemberitahuan:</strong> pengujian mereset data khusus gudangku_staging. Pastikan CSV 13 skenario awal sudah disimpan. Jangan gunakan pada data produksi.</p>
<button id="run">Jalankan 2 test case tambahan</button> <button class="secondary" id="download" disabled>Unduh CSV</button><p id="status">Belum diuji.</p>
<div class="cards"><div class="card"><span>Pass</span><strong id="pass">0</strong></div><div class="card"><span>Fail</span><strong id="fail">0</strong></div><div class="card"><span>Blocked</span><strong id="blocked">0</strong></div></div>
<div class="tablewrap"><table><thead><tr><th>ID</th><th>Skenario dan expected result</th><th>Respons aktual</th><th>Status</th></tr></thead><tbody id="results"></tbody></table></div></section></main>
<script>
const $=id=>document.getElementById(id);
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let results=[];
async function req(route,method='GET',body){let r=await fetch('api/v1/index.php?route='+encodeURIComponent(route),{method,headers:{'Content-Type':'application/json'},...(body!==undefined?{body:JSON.stringify(body)}:{})});return {http:r.status,...await r.json()}}
async function list(){let r=await req('bahan-baku');if(r.http!==200||!Array.isArray(r.data))throw Error('Gagal baca master bahan');return r.data}
function render(){for(let s of ['pass','fail','blocked'])$(s).textContent=results.filter(x=>x.status===s.toUpperCase()).length;$('results').innerHTML=results.map(x=>'<tr><td>'+esc(x.id)+'</td><td><strong>'+esc(x.title)+'</strong><p>'+esc(x.expected)+'</p></td><td><details open><summary>Hasil aktual</summary><pre>'+esc(JSON.stringify(x.actual,null,2))+'</pre></details></td><td><span class="badge '+(x.status==='PASS'?'ok':x.status==='FAIL'?'danger':'warning')+'">'+x.status+'</span></td></tr>').join('')}
async function test(id,title,expected,run){try{let [ok,actual]=await run();results.push({id,title,expected,status:ok?'PASS':'FAIL',actual})}catch(e){results.push({id,title,expected,status:'BLOCKED',actual:{error:e.message}})}render()}
$('run').onclick=async()=>{
 if(!confirm('Reset data DEMO dan jalankan dua pengujian tambahan?'))return;
 results=[];render();$('run').disabled=true;$('download').disabled=true;$('status').textContent='Menyiapkan fixture...';
 try{let r=await fetch('reset_demo.php',{method:'POST'});if(!r.ok||!(await r.json()).ok)throw Error('Reset fixture gagal')}catch(e){$('status').textContent=e.message;$('run').disabled=false;return}
 await test('UAT-14','Edit data lama setelah stok berubah','Setelah WO mengeluarkan 50 unit, perubahan nama dari form lama tidak boleh mengembalikan stok 130 menjadi 180.',async()=>{
   let old=(await list()).find(x=>x.id===7);if(!old||old.stok!==180)throw Error('Fixture BB-007 bukan 180');
   let outbound=await req('pengeluaran','POST',{no_wo:'UAT-WO-14',items:[{bahan_baku_id:7,qty:50}]});
   if(outbound.http!==201)throw Error('Transaksi pengeluaran awal gagal');
   let afterOutbound=(await list()).find(x=>x.id===7).stok;
   if(afterOutbound!==130)throw Error('Stok setelah pengeluaran tidak 130');
   let staleUpdate=await req('bahan-baku/7','PUT',{kode_bahan:old.kode_bahan,nama_bahan:old.nama_bahan+' (uji edit)',kategori_id:old.kategori_id,satuan_id:old.satuan_id,stok:old.stok,safety_stock:old.safety_stock,expected_stok:old.stok});
   let afterUpdate=(await list()).find(x=>x.id===7);
   return [afterUpdate.stok===130 && (staleUpdate.http===200||staleUpdate.http===409),{stokPadaFormLama:old.stok,responsPengeluaran:outbound,stokSetelahPengeluaran:afterOutbound,responsEdit:staleUpdate,stokSetelahEdit:afterUpdate.stok,namaSetelahEdit:afterUpdate.nama_bahan}];
 });
 await test('UAT-15','Kode bahan melebihi batas 30 karakter','Sistem menolak kode terlalu panjang dengan HTTP 422, tanpa menambahkan data bahan.',async()=>{
   let before=(await list()).length;let kode='BB-'+ 'X'.repeat(40);let r=await req('bahan-baku','POST',{kode_bahan:kode,nama_bahan:'Uji panjang kode',kategori_id:2,satuan_id:1,stok:1,safety_stock:0});
   let after=(await list()).length;
   return [r.http===422&&before===after,{panjangKode:kode.length,jumlahSebelum:before,respons:r,jumlahSesudah:after}];
 });
 $('status').textContent='Selesai — '+new Date().toLocaleString('id-ID')+'. Simpan screenshot dan CSV dengan label sebelum/sesudah perbaikan.';$('run').disabled=false;$('download').disabled=false;
};
$('download').onclick=()=>{let csv=[['ID','Skenario','Status','Hasil aktual'],...results.map(x=>[x.id,x.title,x.status,JSON.stringify(x.actual)])].map(r=>r.map(x=>'"'+String(x).replaceAll('"','""')+'"').join(',')).join('\r\n');let a=document.createElement('a');a.href=URL.createObjectURL(new Blob(['\uFEFF'+csv],{type:'text/csv;charset=utf-8'}));a.download='hasil_uji_tambahan_gudangku.csv';a.click();URL.revokeObjectURL(a.href)};
</script></body></html>
