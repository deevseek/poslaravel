<div class="grid lg:grid-cols-3 gap-4">
  <div class="lg:col-span-2 bg-white rounded-2xl border p-5 space-y-3">
    <h3 class="font-semibold">Mode Pembayaran</h3>
    <label class="block"><span>Environment</span><select name="midtrans_environment" class="mt-1 w-full rounded-xl border-slate-300"><option value="sandbox">Sandbox</option><option value="production" @selected(old('midtrans_environment',$settings['midtrans_environment']??'sandbox')==='production')>Production</option></select></label>
    <label class="block"><span>Midtrans Server Key</span><div class="flex gap-2"><input id="midtrans_server_key" type="password" name="midtrans_server_key" value="{{ old('midtrans_server_key',$settings['midtrans_server_key']??'') }}" class="mt-1 w-full rounded-xl border-slate-300"><button type="button" onclick="toggleSecret('midtrans_server_key',this)" class="px-3 rounded border">Tampilkan</button></div></label>
    <label class="block"><span>Midtrans Client Key</span><div class="flex gap-2"><input id="midtrans_client_key" type="password" name="midtrans_client_key" value="{{ old('midtrans_client_key',$settings['midtrans_client_key']??'') }}" class="mt-1 w-full rounded-xl border-slate-300"><button type="button" onclick="toggleSecret('midtrans_client_key',this)" class="px-3 rounded border">Tampilkan</button></div></label>
    <label class="block"><span>Merchant ID</span><input name="midtrans_merchant_id" value="{{ old('midtrans_merchant_id',$settings['midtrans_merchant_id']??'') }}" class="mt-1 w-full rounded-xl border-slate-300"></label>
    <button class="rounded-xl bg-blue-600 px-4 py-2 text-white">Simpan Pengaturan Midtrans</button>
  </div>
  <div class="bg-[#0b1020] text-slate-100 rounded-2xl border border-slate-700 p-5 space-y-3" id="midtrans-api-tester">
    <h4 class="font-semibold text-lg">Midtrans API Tester</h4>
    <p class="text-xs">Environment aktif: <span class="font-semibold">{{ strtoupper($settings['midtrans_environment'] ?? 'SANDBOX') }}</span></p>
    <div class="rounded bg-slate-900 p-2 text-xs break-all">{{ url('/api/midtrans/webhook') }}</div>
    <div class="flex gap-2 text-[10px]"><span class="px-2 py-1 rounded bg-blue-600">POST</span><span class="px-2 py-1 rounded bg-cyan-700">Public Webhook</span><span class="px-2 py-1 rounded bg-emerald-700">Signature Protected</span></div>
    <p class="text-xs text-slate-300">URL ini dipasang di Midtrans Dashboard pada Payment Notification URL. Endpoint ini menerima callback tenant subscription dan PhotoBook berdasarkan prefix order_id.</p>
    <button type="button" onclick="copyWebhook()" class="w-full rounded border border-slate-600 py-2">Copy Webhook URL</button>
    <div class="grid grid-cols-2 gap-2">
      <button data-api-action="health" class="rounded bg-indigo-600 py-2 text-sm">Test Webhook Health</button>
      <button data-api-action="connection" class="rounded bg-slate-700 py-2 text-sm">Test Koneksi Midtrans</button>
      <button data-api-action="create-payment" class="col-span-2 rounded bg-emerald-600 py-2 text-sm">Buat Transaksi Test PhotoBook</button>
    </div>
    <div class="space-y-2 text-xs">
      <h5 class="font-semibold">Simulasi Webhook PhotoBook</h5>
      <input id="sim-order" class="w-full rounded bg-slate-900 border border-slate-700 p-2" placeholder="Order number">
      <select id="sim-status" class="w-full rounded bg-slate-900 border border-slate-700 p-2"><option>pending</option><option>settlement</option><option>expire</option><option>cancel</option><option>deny</option><option>failure</option></select>
      <input id="sim-gross" class="w-full rounded bg-slate-900 border border-slate-700 p-2" value="150000">
      <select id="sim-payment" class="w-full rounded bg-slate-900 border border-slate-700 p-2"><option>qris</option><option>bank_transfer</option><option>gopay</option></select>
      <button data-api-action="simulate-webhook" class="w-full rounded bg-amber-600 py-2">Kirim Simulasi Webhook</button>
    </div>
    <div class="rounded bg-black/60 p-3 font-mono text-xs">
      <div>Method: <span id="preview-method">-</span></div><div>URL: <span id="preview-url">-</span></div>
      <pre id="request-preview" class="mt-2 whitespace-pre-wrap"></pre>
      <div id="response-status" class="mt-2"></div>
      <pre id="response-preview" class="mt-1 whitespace-pre-wrap"></pre>
      <div class="mt-2 flex gap-2"><button type="button" id="copy-response" class="px-2 py-1 rounded border">Copy Response</button><button type="button" id="clear-response" class="px-2 py-1 rounded border">Clear</button></div>
    </div>
    <div>
      <h5 class="font-semibold text-sm mb-2">Riwayat test terakhir</h5>
      <div class="overflow-auto max-h-56"><table class="w-full text-[11px]"><thead><tr><th>Waktu</th><th>Action</th><th>Status</th></tr></thead><tbody id="logs-body"></tbody></table></div>
    </div>
  </div>
</div>
<script>
const csrf='{{ csrf_token() }}';
const routes={health:'{{ url('/api/midtrans/webhook/health') }}',connection:'{{ route('photobook.settings.midtrans.test-connection') }}',createPayment:'{{ route('photobook.settings.midtrans.create-test-payment') }}',simulate:'{{ route('photobook.settings.midtrans.simulate-webhook') }}',logs:'{{ route('photobook.settings.midtrans.test-logs') }}'};
async function apiCall(action,payload={}){const map={health:[routes.health,'GET'],connection:[routes.connection,'POST'],"create-payment":[routes.createPayment,'POST'],"simulate-webhook":[routes.simulate,'POST']};const [url,method]=map[action];document.getElementById('preview-method').textContent=method;document.getElementById('preview-url').textContent=url;document.getElementById('request-preview').textContent=JSON.stringify({method,url,headers:{Accept:'application/json'},body:payload},null,2);const st=performance.now();const res=await fetch(url,{method,headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:method==='GET'?null:JSON.stringify(payload)});const json=await res.json();const ms=Math.round(performance.now()-st);document.getElementById('response-status').innerHTML=`Status: <span class="${res.status>=500?'text-red-400':(res.status>=400?'text-amber-400':'text-emerald-400')}">${res.status}</span> • ${ms}ms`;document.getElementById('response-preview').textContent=JSON.stringify(json,null,2);if(json?.data?.redirect_url){document.getElementById('response-preview').textContent += "\n\nOpen: "+json.data.redirect_url;}loadLogs();}
document.querySelectorAll('[data-api-action]').forEach(btn=>btn.addEventListener('click',async()=>{btn.disabled=true;btn.textContent='Loading...';try{if(btn.dataset.apiAction==='simulate-webhook'){await apiCall('simulate-webhook',{order_number:document.getElementById('sim-order').value,transaction_status:document.getElementById('sim-status').value,gross_amount:document.getElementById('sim-gross').value,payment_type:document.getElementById('sim-payment').value});}else{await apiCall(btn.dataset.apiAction);}}finally{btn.disabled=false;btn.textContent=btn.dataset.apiAction==='health'?'Test Webhook Health':btn.dataset.apiAction==='connection'?'Test Koneksi Midtrans':btn.dataset.apiAction==='create-payment'?'Buat Transaksi Test PhotoBook':'Kirim Simulasi Webhook';}}));
async function loadLogs(){const res=await fetch(routes.logs,{headers:{Accept:'application/json'}});const j=await res.json();document.getElementById('logs-body').innerHTML=(j.data||[]).map(r=>`<tr><td>${r.created_at||''}</td><td>${r.action}</td><td>${r.status_code}</td></tr>`).join('');}
function copyWebhook(){navigator.clipboard.writeText('{{ url('/api/midtrans/webhook') }}');}
document.getElementById('copy-response').onclick=()=>navigator.clipboard.writeText(document.getElementById('response-preview').textContent||'');
document.getElementById('clear-response').onclick=()=>{document.getElementById('response-preview').textContent='';document.getElementById('request-preview').textContent='';document.getElementById('response-status').textContent='';};
loadLogs();
</script>
